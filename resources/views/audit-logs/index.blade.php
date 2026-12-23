<x-app-layout title="Audit Logs">
    <x-slot name="header">Audit &amp; Activity Logs</x-slot>
    <x-slot name="subheader">Tamper-evident, read-only trail of all ERP actions, model changes, and authentication events.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('audit-logs.index', array_merge($filters, ['export' => 'csv'])) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            Export CSV
        </a>
    </x-slot>

    <div x-data="{
        modalOpen: false,
        detail: null,
        openDetail(payload) {
            this.detail = payload;
            this.modalOpen = true;
        },
        diffKeys() {
            if (!this.detail) return [];
            const oldObj = this.detail.old || {};
            const newObj = this.detail.attributes || {};
            return Array.from(new Set([...Object.keys(oldObj), ...Object.keys(newObj)]));
        },
        formatVal(v) {
            if (v === null || v === undefined) return '—';
            if (typeof v === 'object') return JSON.stringify(v);
            return String(v);
        }
    }" @keydown.escape.window="modalOpen = false">

        {{-- Filters --}}
        <form method="GET" action="{{ route('audit-logs.index') }}" class="card mb-6 p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search description..."
                           class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <select name="causer_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                        <option value="">All Users</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(($filters['causer_id'] ?? '') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select name="log_name" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                        <option value="">All Modules</option>
                        @foreach ($modules as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['log_name'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select name="event" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                        <option value="">All Events</option>
                        @foreach ($events as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['event'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <a href="{{ route('audit-logs.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-3">
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" title="From date" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                    <span class="text-xs text-slate-400">to</span>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" title="To date" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                </div>
            </div>
        </form>

        {{-- Read-only Audit Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Timestamp</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Module</th>
                            <th class="px-4 py-3">Event</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">IP Address</th>
                            <th class="px-4 py-3 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($logs as $log)
                            @php
                                $props = $log->properties ?? collect();
                                $changes = $log->attribute_changes ?? collect();
                                $ev = $log->event ?? 'info';
                                $eventBadge = match (true) {
                                    in_array($ev, ['created', 'login_password', 'login_pin', 'paid', 'generated']) => 'bg-emerald-50 text-emerald-700',
                                    in_array($ev, ['updated', 'security_updated', 'biometric_sync', 'csv_import']) => 'bg-sky-50 text-sky-700',
                                    in_array($ev, ['deleted', 'reversed', 'login_failed']) => 'bg-rose-100 text-rose-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                                $payload = [
                                    'id' => $log->id,
                                    'timestamp' => $log->created_at?->format('d M Y, H:i:s'),
                                    'user' => $log->causer?->name ?? 'System / Guest',
                                    'role' => $log->causer?->roles?->first()?->name ?? null,
                                    'module' => $modules[$log->log_name] ?? ucfirst((string) $log->log_name),
                                    'event' => $events[$ev] ?? ucfirst((string) $ev),
                                    'description' => $log->description,
                                    'ip' => $props->get('ip_address'),
                                    'ua' => $props->get('user_agent'),
                                    'old' => $changes->get('old', $props->get('old', [])),
                                    'attributes' => $changes->get('attributes', $props->get('attributes', [])),
                                    'extra' => $props->except(['old', 'attributes', 'ip_address', 'user_agent'])->toArray(),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ $log->created_at?->format('d M Y') }}
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $log->created_at?->format('H:i:s') }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $log->causer?->name ?? 'System / Guest' }}</p>
                                    @if ($log->causer?->roles?->first())
                                        <span class="inline-flex rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600">
                                            {{ $log->causer->roles->first()->name }}
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">
                                        {{ $modules[$log->log_name] ?? ucfirst((string) $log->log_name) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $eventBadge }}">
                                        {{ $events[$ev] ?? ucfirst((string) $ev) }}
                                    </span>
                                </td>
                                <td class="max-w-md px-4 py-3 text-slate-700">{{ $log->description }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-500">{{ $props->get('ip_address', '—') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <button type="button" @click="openDetail(@js($payload))"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-brand-600">
                                        View Details
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-slate-400">No audit log entries match the current filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">{{ $logs->links() }}</div>
            @endif
        </div>

        {{-- Changes Diff & Metadata Modal --}}
        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modalOpen" x-transition.opacity @click="modalOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

            <div x-show="modalOpen" x-transition class="relative z-10 flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900" x-text="detail ? `Audit Entry #${detail.id} — ${detail.event}` : ''"></h3>
                        <p class="mt-0.5 text-xs text-slate-500" x-text="detail ? `${detail.timestamp} · ${detail.user} · ${detail.module}` : ''"></p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto p-6 text-sm" x-show="detail">
                    <div class="rounded-lg bg-slate-50 p-3.5">
                        <p class="font-medium text-slate-900" x-text="detail?.description"></p>
                        <p class="mt-1 font-mono text-xs text-slate-500">
                            IP: <span x-text="detail?.ip || '—'"></span>
                            <span class="mx-2">|</span>
                            Agent: <span x-text="detail?.ua || '—'"></span>
                        </p>
                    </div>

                    {{-- Old vs New Values Diff Table --}}
                    <template x-if="diffKeys().length > 0">
                        <div>
                            <h4 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Attribute Changes (Before vs. After)</h4>
                            <div class="overflow-x-auto rounded-lg border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-xs">
                                    <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                                        <tr>
                                            <th class="px-3 py-2">Field</th>
                                            <th class="px-3 py-2 text-rose-700">Old Value</th>
                                            <th class="px-3 py-2 text-emerald-700">New Value</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <template x-for="key in diffKeys()" :key="key">
                                            <tr>
                                                <td class="px-3 py-2 font-mono font-medium text-slate-700" x-text="key"></td>
                                                <td class="px-3 py-2 font-mono text-rose-700" x-text="formatVal(detail.old?.[key])"></td>
                                                <td class="px-3 py-2 font-mono text-emerald-700" x-text="formatVal(detail.attributes?.[key])"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    {{-- Additional Event Metadata --}}
                    <template x-if="detail && Object.keys(detail.extra || {}).length > 0">
                        <div>
                            <h4 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Event Metadata</h4>
                            <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 font-mono text-xs text-slate-200" x-text="JSON.stringify(detail.extra, null, 2)"></pre>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-6 py-3">
                    <button type="button" @click="modalOpen = false" class="rounded-lg border border-slate-300 bg-white px-4 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
