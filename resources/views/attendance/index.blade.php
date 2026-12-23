<x-app-layout title="Attendance & Biometric Sync">
    <x-slot name="header">Daily Attendance &amp; Biometric Sync</x-slot>
    <x-slot name="subheader">Mark or override daily attendance, import USB biometric CSV exports, or sync via API.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('leaves.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            Manage Leaves
        </a>
    </x-slot>

    {{-- Summary KPIs --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <x-stat-card label="Active Staff" :value="$summary['total']" icon="users" color="brand" />
        <x-stat-card label="Present" :value="$summary['present']" icon="users" color="emerald" :hint="'Half day: '.$summary['half_day']" />
        <x-stat-card label="Absent" :value="$summary['absent']" icon="exclamation" color="rose" />
        <x-stat-card label="On Leave" :value="$summary['leaves']" icon="clock" color="amber" />
    </div>

    {{-- CSV Import Summary Report (when just imported) --}}
    @if (session('import_report'))
        @php($report = session('import_report'))
        <div class="card mb-6 border-brand-200 bg-brand-50/40 p-5 text-sm">
            <h3 class="font-semibold text-slate-900">Biometric CSV Import Summary</h3>
            <p class="mt-1 text-slate-700">
                Imported: <strong class="text-emerald-700">{{ $report['imported'] }}</strong> ·
                Skipped: <strong class="text-rose-600">{{ $report['skipped'] }}</strong>
            </p>
            @if (! empty($report['unmatched_biometric_ids']))
                <p class="mt-2 text-xs text-rose-700">
                    Unmatched Biometric IDs: <span class="font-mono">{{ implode(', ', $report['unmatched_biometric_ids']) }}</span>
                </p>
            @endif
            @if (! empty($report['errors']))
                <ul class="mt-2 list-inside list-disc text-xs text-rose-700">
                    @foreach ($report['errors'] as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Left 2 cols: Manual Daily Attendance Sheet --}}
        <div class="space-y-4 xl:col-span-2">
            {{-- Date selector --}}
            <form method="GET" action="{{ route('attendance.index') }}" class="card flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="flex items-center gap-3">
                    <label for="date" class="text-sm font-medium text-slate-700">Attendance Date:</label>
                    <input id="date" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                           class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('attendance.index', ['date' => today()->toDateString()]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">Today</a>
                    <button type="button" onclick="document.querySelectorAll('.js-status-select').forEach(s => { s.value = 'present'; s.dispatchEvent(new Event('change', { bubbles: true })); })"
                            class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-100">
                        Mark All Present
                    </button>
                </div>
            </form>

            {{-- Attendance Sheet Form --}}
            <form method="POST" action="{{ route('attendance.store') }}" class="card overflow-hidden">
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $date }}">

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Employee</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Check In</th>
                                <th class="px-3 py-3">Check Out</th>
                                <th class="px-3 py-3">Source</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($employees as $i => $emp)
                                @php($rec = $records->get($emp->id))
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5">
                                        <input type="hidden" name="entries[{{ $i }}][employee_id]" value="{{ $emp->id }}">
                                        <p class="font-medium text-slate-900">{{ $emp->name }}</p>
                                        <p class="text-xs text-slate-400">{{ $emp->role->name }} · Bio #{{ $emp->biometric_id ?: '—' }}</p>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <select name="entries[{{ $i }}][status]" class="js-status-select rounded-md border-slate-300 py-1.5 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                            @foreach ($statuses as $val => $label)
                                                <option value="{{ $val }}" @selected(($rec?->status?->value ?? 'present') === $val)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="time" name="entries[{{ $i }}][check_in]"
                                               value="{{ $rec?->check_in ? substr($rec->check_in, 0, 5) : '' }}"
                                               class="rounded-md border-slate-300 py-1 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="time" name="entries[{{ $i }}][check_out]"
                                               value="{{ $rec?->check_out ? substr($rec->check_out, 0, 5) : '' }}"
                                               class="rounded-md border-slate-300 py-1 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    </td>
                                    <td class="px-3 py-2.5">
                                        @if ($rec)
                                            <span @class([
                                                'inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium',
                                                'bg-brand-50 text-brand-700' => $rec->source === \App\Enums\AttendanceSource::Biometric,
                                                'bg-slate-100 text-slate-600' => $rec->source === \App\Enums\AttendanceSource::Manual,
                                            ])>{{ $rec->source->label() }}</span>
                                        @else
                                            <span class="text-xs text-slate-400">Unsaved</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No active employees found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($employees->isNotEmpty())
                    <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50 px-5 py-3.5">
                        <x-primary-button>Save Attendance Sheet</x-primary-button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Right col: CSV Backup Import + Biometric Push API info --}}
        <div class="space-y-6">
            <form method="POST" action="{{ route('attendance.import') }}" enctype="multipart/form-data"
                  x-data="{ fileName: '' }" class="card p-5">
                @csrf
                <h2 class="text-base font-semibold text-slate-900">USB CSV Attendance Import</h2>
                <p class="mt-1 text-xs text-slate-500">Upload a CSV exported from your fingerprint device with columns: <code class="font-mono text-slate-700">biometric_id,date,check_in,check_out</code>.</p>

                <div class="mt-4">
                    <label class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 px-4 py-6 text-center hover:border-brand-400 hover:bg-slate-50">
                        <input type="file" name="csv_file" accept=".csv,.txt" required class="hidden"
                               @change="fileName = $event.target.files[0]?.name || ''">
                        <span class="text-sm font-medium text-brand-600" x-text="fileName || 'Choose CSV file...'"></span>
                        <span class="mt-1 text-xs text-slate-400">Max 5 MB (.csv or .txt)</span>
                    </label>
                    <x-input-error :messages="$errors->get('csv_file')" class="mt-1.5" />
                </div>

                <x-primary-button class="mt-4 w-full justify-center">Import CSV Logs</x-primary-button>
            </form>

            <div class="card p-5 text-xs text-slate-600">
                <h3 class="text-sm font-semibold text-slate-900">Biometric Push API (ZKTeco / Bridge)</h3>
                <p class="mt-1 text-slate-500">Configure your local bridge script or ADMS forwarder to POST punch logs to:</p>
                <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-3 font-mono text-[11px] text-slate-200">POST {{ url('/api/attendance/sync') }}
Authorization: Bearer &lt;BIOMETRIC_API_TOKEN&gt;

{
  "logs": [
    { "biometric_id": "1001", "timestamp": "{{ today()->toDateString() }} 08:02:00" },
    { "biometric_id": "1001", "timestamp": "{{ today()->toDateString() }} 17:35:00" }
  ]
}</pre>
            </div>
        </div>
    </div>
</x-app-layout>
