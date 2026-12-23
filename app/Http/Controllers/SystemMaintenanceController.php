<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

/**
 * Super Admin only database & cache maintenance tools for shared hosting (no SSH needed).
 */
class SystemMaintenanceController extends Controller
{
    public function index(): View
    {
        Artisan::call('migrate:status');
        $migrationStatus = trim(Artisan::output());
        $pendingCount = substr_count($migrationStatus, 'Pending');

        return view('system.maintenance', compact('migrationStatus', 'pendingCount'));
    }

    public function migrate(Request $request): RedirectResponse
    {
        Artisan::call('migrate', ['--force' => true]);
        $output = trim(Artisan::output());

        activity('users')
            ->event('maintenance')
            ->withProperties(['command' => 'migrate --force', 'ip_address' => $request->ip()])
            ->log('Ran database migrations from System Maintenance panel');

        return back()
            ->with('console_output', $output ?: 'Nothing to migrate.')
            ->with('success', 'Database migrations executed successfully.');
    }

    public function seed(Request $request): RedirectResponse
    {
        Artisan::call('db:seed', ['--force' => true]);
        $output = trim(Artisan::output());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        activity('users')
            ->event('maintenance')
            ->withProperties(['command' => 'db:seed --force', 'ip_address' => $request->ip()])
            ->log('Ran base DatabaseSeeder (Permissions, Roles & Reference Data)');

        return back()
            ->with('console_output', $output ?: 'Base seeders completed.')
            ->with('success', 'Base permissions, roles, and reference data synced successfully.');
    }

    public function seedDemo(Request $request): RedirectResponse
    {
        Artisan::call('db:seed', ['--class' => 'DemoDataSeeder', '--force' => true]);
        $output = trim(Artisan::output());

        activity('users')
            ->event('maintenance')
            ->withProperties(['command' => 'db:seed --class=DemoDataSeeder --force', 'ip_address' => $request->ip()])
            ->log('Loaded demo test data via DemoDataSeeder');

        return back()
            ->with('console_output', $output ?: 'DemoDataSeeder completed.')
            ->with('success', 'Sample demo data loaded successfully.');
    }

    public function clearCache(Request $request): RedirectResponse
    {
        Artisan::call('optimize:clear');
        $output = trim(Artisan::output());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        activity('users')
            ->event('maintenance')
            ->withProperties(['command' => 'optimize:clear', 'ip_address' => $request->ip()])
            ->log('Cleared application, route, view, and permission caches');

        return back()
            ->with('console_output', $output ?: 'Caches cleared.')
            ->with('success', 'All application caches cleared.');
    }
}
