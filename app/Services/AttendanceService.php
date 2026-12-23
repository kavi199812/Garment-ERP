<?php

namespace App\Services;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class AttendanceService
{
    /**
     * Save or update a batch of manual attendance rows for a single date.
     */
    public function saveDailySheet(string $date, array $entries): int
    {
        return DB::transaction(function () use ($date, $entries) {
            $saved = 0;
            $userId = Auth::id();

            foreach ($entries as $entry) {
                $checkIn = $this->normalizeTime($entry['check_in'] ?? null);
                $checkOut = $this->normalizeTime($entry['check_out'] ?? null);

                Attendance::updateOrCreate(
                    [
                        'employee_id' => (int) $entry['employee_id'],
                        'attendance_date' => $date,
                    ],
                    [
                        'status' => $entry['status'],
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'worked_minutes' => $this->computeWorkedMinutes($checkIn, $checkOut),
                        'source' => AttendanceSource::Manual,
                        'remarks' => $entry['remarks'] ?? null,
                        'recorded_by' => $userId,
                    ],
                );
                $saved++;
            }

            return $saved;
        });
    }

    /**
     * Mark paid_leave or unpaid_leave across one or more dates for an employee.
     */
    public function markLeave(int $employeeId, string $startDate, string $endDate, AttendanceStatus $status, ?string $remarks = null): int
    {
        return DB::transaction(function () use ($employeeId, $startDate, $endDate, $status, $remarks) {
            $count = 0;
            $userId = Auth::id();

            foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
                Attendance::updateOrCreate(
                    [
                        'employee_id' => $employeeId,
                        'attendance_date' => $day->toDateString(),
                    ],
                    [
                        'status' => $status,
                        'check_in' => null,
                        'check_out' => null,
                        'worked_minutes' => 0,
                        'source' => AttendanceSource::Manual,
                        'remarks' => $remarks,
                        'recorded_by' => $userId,
                    ],
                );
                $count++;
            }

            return $count;
        });
    }

    /**
     * Sync raw fingerprint punch logs from ZKTeco/ADMS or a local bridge script.
     * Each log item: ['biometric_id' => '1001', 'timestamp' => '2026-12-24 08:05:00'].
     *
     * @return array{synced: int, skipped: int, unmatched_biometric_ids: array<int, string>}
     */
    public function syncBiometricLogs(array $logs): array
    {
        $biometricIds = collect($logs)
            ->pluck('biometric_id')
            ->map(fn ($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->values();

        $employeesByBio = Employee::query()
            ->whereIn('biometric_id', $biometricIds)
            ->get(['id', 'biometric_id'])
            ->keyBy('biometric_id');

        // Group timestamps by employee_id + date so earliest = check_in, latest = check_out.
        $grouped = [];
        $skipped = 0;
        $unmatched = [];

        foreach ($logs as $log) {
            $bioId = trim((string) ($log['biometric_id'] ?? ''));
            if ($bioId === '' || ! $employeesByBio->has($bioId)) {
                $skipped++;
                if ($bioId !== '') {
                    $unmatched[$bioId] = true;
                }

                continue;
            }

            try {
                $dt = Carbon::parse($log['timestamp']);
            } catch (Throwable) {
                $skipped++;

                continue;
            }

            $empId = $employeesByBio->get($bioId)->id;
            $date = $dt->toDateString();
            $time = $dt->format('H:i:s');

            $grouped["{$empId}|{$date}"]['employee_id'] = $empId;
            $grouped["{$empId}|{$date}"]['date'] = $date;
            $grouped["{$empId}|{$date}"]['times'][] = $time;
        }

        $synced = 0;

        DB::transaction(function () use ($grouped, &$synced) {
            foreach ($grouped as $bucket) {
                sort($bucket['times']);
                $earliest = $bucket['times'][0];
                $latest = count($bucket['times']) > 1 ? end($bucket['times']) : null;

                $existing = Attendance::query()
                    ->where('employee_id', $bucket['employee_id'])
                    ->whereDate('attendance_date', $bucket['date'])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $allTimes = array_values(array_filter([
                        $existing->check_in,
                        $existing->check_out,
                        $earliest,
                        $latest,
                    ]));
                    sort($allTimes);

                    $checkIn = $allTimes[0] ?? null;
                    $checkOut = count($allTimes) > 1 && end($allTimes) !== $checkIn ? end($allTimes) : null;

                    $existing->update([
                        'status' => AttendanceStatus::Present,
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'worked_minutes' => $this->computeWorkedMinutes($checkIn, $checkOut),
                        'source' => AttendanceSource::Biometric,
                    ]);
                } else {
                    Attendance::create([
                        'employee_id' => $bucket['employee_id'],
                        'attendance_date' => $bucket['date'],
                        'status' => AttendanceStatus::Present,
                        'check_in' => $earliest,
                        'check_out' => ($latest && $latest !== $earliest) ? $latest : null,
                        'worked_minutes' => $this->computeWorkedMinutes($earliest, ($latest && $latest !== $earliest) ? $latest : null),
                        'source' => AttendanceSource::Biometric,
                    ]);
                }

                $synced++;
            }
        });

        return [
            'synced' => $synced,
            'skipped' => $skipped,
            'unmatched_biometric_ids' => array_map('strval', array_keys($unmatched)),
        ];
    }

    /**
     * Import attendance logs from a CSV file exported from a biometric device:
     * columns: biometric_id, date, check_in, check_out (optional header row).
     *
     * @return array{imported: int, skipped: int, unmatched_biometric_ids: array<int, string>, errors: array<int, string>}
     */
    public function importCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return ['imported' => 0, 'skipped' => 0, 'unmatched_biometric_ids' => [], 'errors' => ['Could not open uploaded file.']];
        }

        $rows = [];
        $lineNumber = 0;
        $errors = [];

        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if ($data === [null] || count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            // Skip header row if detected
            $firstCol = strtolower(trim((string) ($data[0] ?? '')));
            if ($lineNumber === 1 && in_array($firstCol, ['biometric_id', 'biometric id', 'enroll_id', 'user_id', 'id'], true)) {
                continue;
            }

            $rows[] = [
                'line' => $lineNumber,
                'biometric_id' => trim((string) ($data[0] ?? '')),
                'date' => trim((string) ($data[1] ?? '')),
                'check_in' => trim((string) ($data[2] ?? '')),
                'check_out' => trim((string) ($data[3] ?? '')),
            ];
        }
        fclose($handle);

        $bioIds = collect($rows)->pluck('biometric_id')->filter()->unique()->values();
        $employees = Employee::whereIn('biometric_id', $bioIds)->get(['id', 'biometric_id'])->keyBy('biometric_id');

        $imported = 0;
        $skipped = 0;
        $unmatched = [];
        $userId = Auth::id();

        DB::transaction(function () use ($rows, $employees, $userId, &$imported, &$skipped, &$unmatched, &$errors) {
            foreach ($rows as $row) {
                if ($row['biometric_id'] === '' || ! $employees->has($row['biometric_id'])) {
                    $skipped++;
                    if ($row['biometric_id'] !== '') {
                        $unmatched[$row['biometric_id']] = true;
                    } else {
                        $errors[] = "Line {$row['line']}: missing biometric_id.";
                    }

                    continue;
                }

                try {
                    $date = Carbon::parse($row['date'])->toDateString();
                } catch (Throwable) {
                    $skipped++;
                    $errors[] = "Line {$row['line']}: invalid date \"{$row['date']}\".";

                    continue;
                }

                $checkIn = $this->normalizeTime($row['check_in']);
                $checkOut = $this->normalizeTime($row['check_out']);

                Attendance::updateOrCreate(
                    [
                        'employee_id' => $employees->get($row['biometric_id'])->id,
                        'attendance_date' => $date,
                    ],
                    [
                        'status' => AttendanceStatus::Present,
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'worked_minutes' => $this->computeWorkedMinutes($checkIn, $checkOut),
                        'source' => AttendanceSource::Biometric,
                        'recorded_by' => $userId,
                    ],
                );
                $imported++;
            }
        });

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'unmatched_biometric_ids' => array_map('strval', array_keys($unmatched)),
            'errors' => array_slice($errors, 0, 10),
        ];
    }

    private function normalizeTime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    private function computeWorkedMinutes(?string $checkIn, ?string $checkOut): int
    {
        if (! $checkIn || ! $checkOut) {
            return 0;
        }

        try {
            $in = Carbon::createFromFormat('H:i:s', $checkIn);
            $out = Carbon::createFromFormat('H:i:s', $checkOut);
            if ($out->lte($in)) {
                return 0;
            }

            return (int) $in->diffInMinutes($out);
        } catch (Throwable) {
            return 0;
        }
    }
}
