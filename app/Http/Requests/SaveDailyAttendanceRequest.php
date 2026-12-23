<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDailyAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('attendance.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'attendance_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'entries.*.status' => ['required', Rule::in(AttendanceStatus::values())],
            'entries.*.check_in' => ['nullable', 'string', 'max:10'],
            'entries.*.check_out' => ['nullable', 'string', 'max:10'],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }
}
