<x-app-layout title="Reports Center">
    <x-slot name="header">Reports Center</x-slot>
    <x-slot name="subheader">Printable and CSV-exportable operational &amp; financial reports across all ERP modules.</x-slot>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @can('reports.profit_loss')
            <a href="{{ route('reports.profit-loss') }}" class="card group p-6 transition hover:border-brand-400 hover:shadow-md">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="chart" /></span>
                <h2 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-brand-600">Profit &amp; Loss (P&amp;L)</h2>
                <p class="mt-1 text-sm text-slate-500">Total sales revenue vs. categorized expenses (Raw Materials, Salaries, Overhead) and Net Profit.</p>
                <span class="mt-3 inline-block text-xs font-medium text-brand-600">Admin Only &rarr;</span>
            </a>
        @endcan

        <a href="{{ route('reports.stock-valuation') }}" class="card group p-6 transition hover:border-brand-400 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="cube" /></span>
            <h2 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-brand-600">Stock Valuation &amp; Current Stock</h2>
            <p class="mt-1 text-sm text-slate-500">Raw Materials and Finished Goods balances, low-stock highlights, and inventory value.</p>
            <span class="mt-3 inline-block text-xs font-medium text-brand-600">Open Report &rarr;</span>
        </a>

        <a href="{{ route('productions.summary') }}" class="card group p-6 transition hover:border-brand-400 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-sky-600"><x-icon name="cog" /></span>
            <h2 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-brand-600">Production &amp; Material Usage</h2>
            <p class="mt-1 text-sm text-slate-500">Daily or monthly finished garments produced side-by-side with raw materials consumed.</p>
            <span class="mt-3 inline-block text-xs font-medium text-brand-600">Open Report &rarr;</span>
        </a>

        <a href="{{ route('reports.sales-dues') }}" class="card group p-6 transition hover:border-brand-400 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><x-icon name="cart" /></span>
            <h2 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-brand-600">Sales &amp; Customer Dues</h2>
            <p class="mt-1 text-sm text-slate-500">Sales revenue, collections, and outstanding customer credit balances by date range.</p>
            <span class="mt-3 inline-block text-xs font-medium text-brand-600">Open Report &rarr;</span>
        </a>

        <a href="{{ route('reports.supplier-dues') }}" class="card group p-6 transition hover:border-brand-400 hover:shadow-md">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-rose-50 text-rose-600"><x-icon name="banknotes" /></span>
            <h2 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-brand-600">Supplier Due Report</h2>
            <p class="mt-1 text-sm text-slate-500">All unpaid and partially paid supplier purchase invoices with overdue tracking.</p>
            <span class="mt-3 inline-block text-xs font-medium text-brand-600">Open Report &rarr;</span>
        </a>

        @can('reports.attendance_payroll')
            <a href="{{ route('reports.attendance-payroll') }}" class="card group p-6 transition hover:border-brand-400 hover:shadow-md">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-700"><x-icon name="users" /></span>
                <h2 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-brand-600">Attendance &amp; Payroll Summary</h2>
                <p class="mt-1 text-sm text-slate-500">Monthly employee attendance breakdown, salary advances, and net salaries paid.</p>
                <span class="mt-3 inline-block text-xs font-medium text-brand-600">Admin Only &rarr;</span>
            </a>
        @endcan
    </div>
</x-app-layout>
