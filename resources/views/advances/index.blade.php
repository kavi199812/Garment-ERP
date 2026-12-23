<x-app-layout title="Salary Advances">
    <x-slot name="header">Salary Advances</x-slot>
    <x-slot name="subheader">Record salary advances deducted automatically during monthly payroll generation.</x-slot>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Left: Record Advance Form --}}
        <form method="POST" action="{{ route('advances.store') }}" class="card h-fit p-5 space-y-4">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">Issue Salary Advance</h2>

            <div>
                <x-input-label for="employee_id" :value="__('Employee *')" />
                <select id="employee_id" name="employee_id" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                    <option value="">Select employee...</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('employee_id', $employeeId) == $emp->id)>{{ $emp->name }} ({{ $emp->employee_code }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('employee_id')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="advance_date" :value="__('Date *')" />
                <x-text-input id="advance_date" name="advance_date" type="date" class="mt-1 block w-full" :value="old('advance_date', today()->toDateString())" required />
                <x-input-error :messages="$errors->get('advance_date')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="amount" :value="__('Amount *')" />
                <x-text-input id="amount" name="amount" type="number" step="0.01" min="1" class="mt-1 block w-full text-right font-semibold" :value="old('amount')" required />
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="payment_method" :value="__('Payment Method')" />
                <select id="payment_method" name="payment_method" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                    @foreach ($paymentMethods as $val => $label)
                        <option value="{{ $val }}" @selected(old('payment_method', 'cash') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-input-label for="reason" :value="__('Notes / Reason')" />
                <x-text-input id="reason" name="reason" type="text" class="mt-1 block w-full" :value="old('reason')" placeholder="Optional reason" />
            </div>

            <x-primary-button class="w-full justify-center">Record Advance</x-primary-button>
        </form>

        {{-- Right: Filter + Total + Advances Table --}}
        <div class="space-y-4 xl:col-span-2">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-stat-card label="Total Advances ({{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M Y') }})"
                             :value="number_format($totalIssued, 2)" icon="banknotes" color="rose"
                             :hint="$advances->total().' record(s)'" />

                <form method="GET" action="{{ route('advances.index') }}" class="card flex flex-col justify-between gap-2 p-4">
                    <div class="grid grid-cols-2 gap-2">
                        <select name="employee_id" class="rounded-lg border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">All Employees</option>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}" @selected($employeeId == $emp->id)>{{ $emp->name }}</option>
                            @endforeach
                        </select>
                        <input type="month" name="month" value="{{ $month }}" class="rounded-lg border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">Filter Advances</button>
                </form>
            </div>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Employee</th>
                                <th class="px-5 py-3">Reason</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Amount</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($advances as $adv)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-slate-700">{{ $adv->advance_date->format('d M Y') }}</td>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $adv->employee->name }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $adv->reason ?: '—' }}</td>
                                    <td class="px-5 py-3">
                                        <span @class([
                                            'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $adv->status === \App\Enums\SalaryAdvanceStatus::Recovered,
                                            'bg-amber-50 text-amber-700' => $adv->status !== \App\Enums\SalaryAdvanceStatus::Recovered,
                                        ])>{{ $adv->status->label() }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-right font-semibold text-rose-600">{{ number_format((float) $adv->amount, 2) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($adv->status !== \App\Enums\SalaryAdvanceStatus::Recovered)
                                            <form method="POST" action="{{ route('advances.destroy', $adv) }}" onsubmit="return confirm('Delete this salary advance?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500">Delete</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">Locked</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">No salary advances issued for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($advances->hasPages())
                    <div class="border-t border-slate-200 px-5 py-3">{{ $advances->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
