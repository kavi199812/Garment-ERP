@php($money = fn ($v) => number_format((float) $v, 2))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay Slip — {{ $payroll->employee->name }} ({{ $payroll->period_start->format('M Y') }})</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 12mm; }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased print:bg-white">

    {{-- Screen controls --}}
    <div class="mx-auto flex max-w-[180mm] items-center justify-between px-4 py-4 print:hidden">
        <a href="{{ route('payrolls.index', ['month' => $payroll->period_start->format('Y-m')]) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Back to Payroll</a>
        <button type="button" onclick="window.print()"
                class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow hover:bg-slate-800">
            Print Pay Slip
        </button>
    </div>

    {{-- Half-A4 / A4 Pay Slip Card --}}
    <div class="mx-auto mb-10 max-w-[180mm] rounded-lg border border-slate-200 bg-white p-8 shadow-lg print:m-0 print:max-w-none print:rounded-none print:border-slate-400 print:p-6 print:shadow-none">
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ config('app.name', 'Garment ERP') }}</h1>
                <p class="text-xs uppercase tracking-widest text-slate-500">Employee Salary Pay Slip</p>
            </div>
            <div class="text-right text-sm">
                <p class="font-bold text-slate-900">{{ $payroll->period_start->format('F Y') }}</p>
                <p class="text-xs text-slate-500">Status: <strong class="uppercase">{{ $payroll->status->label() }}</strong></p>
                @if ($payroll->payment_date)
                    <p class="text-xs text-slate-500">Paid on: {{ $payroll->payment_date->format('d M Y') }}</p>
                @endif
            </div>
        </div>

        {{-- Employee details --}}
        <div class="mt-5 grid grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-xs uppercase text-slate-400">Employee</p>
                <p class="font-semibold text-slate-900">{{ $payroll->employee->name }}</p>
                <p class="text-xs text-slate-600">Code: {{ $payroll->employee->employee_code }} · Bio ID: {{ $payroll->employee->biometric_id ?: '—' }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase text-slate-400">Role / Designation</p>
                <p class="font-semibold text-slate-900">{{ $payroll->employee->role->name }}</p>
                <p class="text-xs text-slate-600">Daily Rate: {{ $money($payroll->basic_salary) }} / day</p>
            </div>
        </div>

        {{-- Breakdown table --}}
        <table class="mt-6 w-full border-collapse text-sm">
            <thead>
                <tr class="border-y border-slate-300 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <th class="px-3 py-2">Description</th>
                    <th class="px-3 py-2 text-right">Details</th>
                    <th class="px-3 py-2 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <tr>
                    <td class="px-3 py-2.5 text-slate-700">Days Worked (Present + Half Days)</td>
                    <td class="px-3 py-2.5 text-right text-slate-600">
                        {{ number_format($payroll->total_days_worked, 1) }} days &times; {{ $money($payroll->basic_salary) }}
                    </td>
                    <td class="px-3 py-2.5 text-right font-medium text-slate-900">
                        {{ $money($payroll->total_days_worked * (float) $payroll->basic_salary) }}
                    </td>
                </tr>
                <tr>
                    <td class="px-3 py-2.5 text-slate-700">Paid Leaves</td>
                    <td class="px-3 py-2.5 text-right text-slate-600">
                        {{ number_format((float) $payroll->paid_leave_days, 1) }} days &times; {{ $money($payroll->basic_salary) }}
                    </td>
                    <td class="px-3 py-2.5 text-right font-medium text-slate-900">
                        {{ $money((float) $payroll->paid_leave_days * (float) $payroll->basic_salary) }}
                    </td>
                </tr>
                <tr class="bg-slate-50/70 font-semibold">
                    <td class="px-3 py-2.5 text-slate-900" colspan="2">Gross Salary</td>
                    <td class="px-3 py-2.5 text-right text-slate-900">{{ $money($payroll->gross_salary) }}</td>
                </tr>
                <tr>
                    <td class="px-3 py-2.5 text-rose-700" colspan="2">Less: Salary Advances Deducted</td>
                    <td class="px-3 py-2.5 text-right font-medium text-rose-700">-{{ $money($payroll->advance_deduction) }}</td>
                </tr>
                <tr class="border-t-2 border-slate-900 bg-slate-50 text-base font-bold">
                    <td class="px-3 py-3 text-slate-900" colspan="2">Net Payable Salary</td>
                    <td class="px-3 py-3 text-right text-slate-900">{{ $money($payroll->net_salary) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Signatures --}}
        <div class="mt-14 grid grid-cols-2 gap-12 pt-4 text-center text-xs text-slate-500">
            <div><div class="border-t border-slate-400 pt-2">Employee Signature</div></div>
            <div><div class="border-t border-slate-400 pt-2">Authorised Signatory</div></div>
        </div>
    </div>
</body>
</html>
