<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 lg:px-8 print:hidden">
    <button type="button" @click="toggleSidebar()"
            class="-ml-1 rounded-md p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700"
            aria-label="Toggle sidebar">
        <x-icon name="bars" class="h-6 w-6" />
    </button>

    <div class="hidden text-sm text-slate-500 md:block">
        {{ now()->format('l, d M Y') }}
    </div>

    <div class="ml-auto flex items-center gap-2 sm:gap-4">
        @if (auth()->user()->can('ai_assistant.use') && \App\Models\Setting::aiEnabled())
            <a href="{{ route('ai-assistant.index') }}"
               @class([
                   'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition-all shadow-sm ring-1 ring-inset',
                   'bg-gradient-to-r from-brand-600 to-indigo-600 text-white ring-brand-600/20 shadow-brand-500/20' => request()->routeIs('ai-assistant.*'),
                   'bg-gradient-to-r from-brand-50 to-indigo-50 text-brand-700 ring-brand-200 hover:from-brand-100 hover:to-indigo-100 hover:text-brand-800' => ! request()->routeIs('ai-assistant.*'),
               ])
               title="Open AI Assistant">
                <x-icon name="sparkles" class="h-4 w-4 shrink-0" />
                <span class="hidden sm:inline">AI Assistant</span>
            </a>
        @endif

        <button type="button" class="relative rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Notifications">
            <x-icon name="bell" class="h-5 w-5" />
        </button>

        <div class="h-6 w-px bg-slate-200" aria-hidden="true"></div>

        {{-- User menu --}}
        <x-dropdown align="right" width="w-56">
            <x-slot name="trigger">
                <button type="button" class="flex items-center gap-3 rounded-full p-1 pr-2 text-left hover:bg-slate-100">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">
                        {{ auth()->user()->initials() }}
                    </span>
                    <span class="hidden sm:block">
                        <span class="block text-sm font-medium leading-4 text-slate-700">{{ auth()->user()->name }}</span>
                        <span class="block text-xs text-slate-400">{{ auth()->user()->getRoleNames()->first() ?? 'User' }}</span>
                    </span>
                    <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="border-b border-slate-100 px-4 py-3">
                    <p class="text-xs text-slate-400">Signed in as</p>
                    <p class="truncate text-sm font-medium text-slate-700">{{ auth()->user()->email }}</p>
                </div>
                <x-dropdown-link :href="route('profile.edit')">
                    {{ __('My Profile') }}
                </x-dropdown-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</header>
