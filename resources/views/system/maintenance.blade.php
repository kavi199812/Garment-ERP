<x-app-layout title="DB & Maintenance">
    <x-slot name="header">Database &amp; System Maintenance</x-slot>
    <x-slot name="subheader">Super Admin tools to run migrations, sync permissions/seeders, load test data, and clear caches without terminal access.</x-slot>

    {{-- Command Output Console --}}
    @if (session('console_output'))
        <div class="card mb-6 overflow-hidden border-slate-800 bg-slate-900 text-slate-200">
            <div class="border-b border-slate-800 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                Artisan Output
            </div>
            <pre class="overflow-x-auto p-4 font-mono text-xs leading-relaxed text-emerald-300">{{ session('console_output') }}</pre>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        {{-- 1. Run Migrations --}}
        <div class="card flex flex-col justify-between p-6">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Database Migrations</h2>
                    @if ($pendingCount > 0)
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ $pendingCount }} Pending</span>
                    @else
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Up to Date</span>
                    @endif
                </div>
                <p class="mt-2 text-sm text-slate-500">
                    Safely applies any new database table or column changes after a Git deployment (<code class="font-mono text-xs">php artisan migrate --force</code>). Existing data is preserved.
                </p>
            </div>
            <form method="POST" action="{{ route('system.maintenance.migrate') }}" class="mt-5"
                  onsubmit="return confirm('Run pending database migrations now?')">
                @csrf
                <x-primary-button class="w-full justify-center">Run Database Migrations</x-primary-button>
            </form>
        </div>

        {{-- 2. Sync Permissions & Base Seeders --}}
        <div class="card flex flex-col justify-between p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Sync Permissions &amp; Base Seeders</h2>
                <p class="mt-2 text-sm text-slate-500">
                    Safely syncs all granular permissions, system expense categories, and default roles (<code class="font-mono text-xs">php artisan db:seed --force</code>). Idempotent — will not duplicate records.
                </p>
            </div>
            <form method="POST" action="{{ route('system.maintenance.seed') }}" class="mt-5"
                  onsubmit="return confirm('Sync base permissions, roles, and expense categories?')">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm hover:bg-slate-800">
                    Sync Permissions &amp; Base Data
                </button>
            </form>
        </div>

        {{-- 3. Load Test / Demo Data --}}
        <div class="card flex flex-col justify-between border-amber-200 p-6">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Load Sample / Test Data</h2>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">Testing</span>
                </div>
                <p class="mt-2 text-sm text-slate-500">
                    Populates sample Suppliers, Raw Materials, Finished Products, Purchases, Production, Customers, Sales, Employees, Attendance &amp; Expenses (<code class="font-mono text-xs">DemoDataSeeder</code>). Also enables test PINs (Admin: 1234, Manager: 5678).
                </p>
            </div>
            <form method="POST" action="{{ route('system.maintenance.seed-demo') }}" class="mt-5"
                  onsubmit="return confirm('Load sample test data into this database?')">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm hover:bg-amber-500">
                    Load Test / Demo Data
                </button>
            </form>
        </div>

        {{-- 4. Clear App Cache --}}
        <div class="card flex flex-col justify-between p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Clear System Caches</h2>
                <p class="mt-2 text-sm text-slate-500">
                    Clears compiled config, routes, Blade views, and Spatie permission cache (<code class="font-mono text-xs">php artisan optimize:clear</code>). Useful right after deploying updates.
                </p>
            </div>
            <form method="POST" action="{{ route('system.maintenance.clear-cache') }}" class="mt-5">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-slate-700 shadow-sm hover:bg-slate-50">
                    Clear All Caches
                </button>
            </form>
        </div>
    </div>

    {{-- Current Migration Status --}}
    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-3.5">
            <h3 class="text-sm font-semibold text-slate-900">Migration Status</h3>
        </div>
        <pre class="overflow-x-auto bg-slate-50 p-4 font-mono text-xs text-slate-700">{{ $migrationStatus }}</pre>
    </div>
</x-app-layout>
