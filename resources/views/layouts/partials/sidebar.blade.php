@php($menu = \App\Support\Navigation::for(auth()->user()))

<aside class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 text-slate-300 shadow-xl transition-all duration-300 ease-in-out lg:translate-x-0 print:hidden"
       :class="{
           '-translate-x-full': !mobileOpen,
           'translate-x-0': mobileOpen,
           'lg:w-20': collapsed,
           'lg:w-64': !collapsed,
       }"
       aria-label="Sidebar">

    {{-- Brand --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/5 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 overflow-hidden">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white shadow-lg shadow-brand-600/30">
                <x-icon name="scissors" class="h-5 w-5" />
            </span>
            <span class="whitespace-nowrap transition-opacity duration-200" :class="collapsed && 'lg:opacity-0 lg:pointer-events-none'">
                <span class="block text-sm font-semibold text-white">{{ config('app.name') }}</span>
                <span class="block text-[11px] uppercase tracking-wider text-slate-500">Factory Management</span>
            </span>
        </a>

        <button type="button" class="ml-auto rounded-md p-1.5 text-slate-400 hover:bg-white/5 hover:text-white lg:hidden"
                @click="mobileOpen = false" aria-label="Close sidebar">
            <x-icon name="x" />
        </button>
    </div>

    {{-- Menu --}}
    <nav class="sidebar-scroll flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 py-4">
        @foreach ($menu as $item)
            @if (isset($item['children']))
                <div x-data="navGroup('{{ $item['key'] }}', {{ $item['isActive'] ? 'true' : 'false' }})">
                    <button type="button" @click="toggle()"
                            title="{{ $item['label'] }}"
                            class="group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors
                                   {{ $item['isActive'] ? 'text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}"
                            :aria-expanded="open">
                        <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $item['isActive'] ? 'text-brand-400' : 'text-slate-500 group-hover:text-slate-300' }}" />
                        <span class="flex-1 truncate text-left" :class="collapsed && 'lg:hidden'">{{ $item['label'] }}</span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform duration-200"
                                x-bind:class="{ 'rotate-180': open, 'lg:hidden': collapsed }" />
                    </button>

                    <ul x-show="open && !collapsed" x-collapse x-cloak class="mt-1 space-y-0.5 border-l border-white/10 pl-3 ml-5">
                        @foreach ($item['children'] as $child)
                            <li>
                                <a href="{{ $child['url'] }}"
                                   @class([
                                       'relative flex items-center rounded-md px-3 py-2 text-sm transition-colors',
                                       'bg-brand-600/15 font-medium text-white before:absolute before:-left-[13px] before:top-1/2 before:h-5 before:w-0.5 before:-translate-y-1/2 before:rounded-full before:bg-brand-400' => $child['isActive'],
                                       'text-slate-400 hover:bg-white/5 hover:text-white' => ! $child['isActive'],
                                   ])
                                   @if ($child['isActive']) aria-current="page" @endif>
                                    {{ $child['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <a href="{{ $item['url'] }}" title="{{ $item['label'] }}"
                   @class([
                       'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                       'bg-brand-600 text-white shadow-md shadow-brand-900/40' => $item['isActive'],
                       'text-slate-400 hover:bg-white/5 hover:text-white' => ! $item['isActive'],
                   ])
                   @if ($item['isActive']) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $item['isActive'] ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" />
                    <span class="truncate" :class="collapsed && 'lg:hidden'">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    {{-- Collapse toggle (desktop) --}}
    <div class="hidden shrink-0 border-t border-white/5 p-3 lg:block">
        <button type="button" @click="collapsed = !collapsed"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-500 transition-colors hover:bg-white/5 hover:text-white"
                :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'">
            <x-icon name="chevron-double-left" class="h-5 w-5 shrink-0 transition-transform duration-300" x-bind:class="collapsed && 'rotate-180'" />
            <span :class="collapsed && 'lg:hidden'">Collapse</span>
        </button>
    </div>
</aside>
