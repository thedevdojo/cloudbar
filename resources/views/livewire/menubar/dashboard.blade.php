{{-- ============================== Header ============================== --}}
<header class="flex h-12 shrink-0 items-center gap-2.5 border-b border-black/[0.06] px-3.5 dark:border-white/[0.07]">
    {{-- Organization switcher --}}
    <div x-data="{ orgOpen: false }" class="relative min-w-0 flex-1">
        <button
            type="button"
            @click="orgOpen = !orgOpen"
            @click.outside="orgOpen = false"
            class="-ml-1.5 flex max-w-full items-center gap-2.5 rounded-[9px] py-1 pl-1.5 pr-2 transition-colors duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-black/[0.04] dark:hover:bg-white/[0.05]"
            :class="orgOpen && 'bg-black/[0.04] dark:bg-white/[0.05]'"
        >
            <div class="flex size-[22px] shrink-0 items-center justify-center rounded-[7px] bg-gradient-to-br from-[#6D54F6] to-[#3B82F6] shadow-[inset_0_1px_0_rgba(255,255,255,0.25)]">
                <x-icon.cloud class="size-3 text-white" />
            </div>
            <span class="truncate text-[13px] font-semibold tracking-[-0.01em] text-zinc-900 dark:text-zinc-100">
                {{ $headerTitle }}
            </span>
            <x-icon.chevron-down
                class="size-3 shrink-0 text-zinc-400 transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] dark:text-zinc-500"
                ::class="orgOpen && 'rotate-180'"
            />
        </button>

        <div
            x-show="orgOpen"
            x-transition:enter="transition duration-200 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition duration-150 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute left-0 top-10 z-50 w-60 origin-top-left rounded-xl border border-black/[0.08] bg-white p-1 shadow-[0_12px_32px_-8px_rgba(0,0,0,0.25)] dark:border-white/10 dark:bg-[#17171f] dark:shadow-[0_12px_32px_-8px_rgba(0,0,0,0.7)]"
            style="display: none;"
        >
            @if ($organizations->count() > 1)
                <button type="button" wire:click="selectOrg(null)" @click="orgOpen = false" class="flex h-8 w-full items-center gap-2.5 rounded-lg px-2.5 text-[12.5px] font-medium text-zinc-700 transition-colors duration-200 hover:bg-black/[0.05] dark:text-zinc-300 dark:hover:bg-white/[0.06]">
                    <span class="flex-1 truncate text-left">All organizations</span>
                    @if ($selectedOrganization === null)
                        <x-icon.check class="size-3.5 shrink-0 text-violet-500" />
                    @endif
                </button>
                <div class="mx-2 my-1 border-t border-black/[0.06] dark:border-white/[0.07]"></div>
            @endif

            @foreach ($organizations as $organization)
                <button type="button" wire:click="selectOrg({{ $organization->id }})" @click="orgOpen = false" class="flex h-9 w-full items-center gap-2.5 rounded-lg px-2.5 transition-colors duration-200 hover:bg-black/[0.05] dark:hover:bg-white/[0.06]">
                    <div class="min-w-0 flex-1 text-left">
                        <div class="truncate text-[12.5px] font-medium text-zinc-700 dark:text-zinc-300">{{ $organization->name }}</div>
                        <div class="text-[10px] leading-tight text-zinc-400 dark:text-zinc-500">
                            {{ $organization->applications->count() }} {{ str('app')->plural($organization->applications->count()) }}
                            @if ($organization->token_invalid) · <span class="text-red-500 dark:text-red-400">token expired</span> @endif
                        </div>
                    </div>
                    @if ($selectedOrganization?->id === $organization->id || ($organizations->count() === 1 && $selectedOrganization === null))
                        <x-icon.check class="size-3.5 shrink-0 text-violet-500" />
                    @endif
                </button>
            @endforeach

            <div class="mx-2 my-1 border-t border-black/[0.06] dark:border-white/[0.07]"></div>

            <button type="button" wire:click="setView('add-org')" @click="orgOpen = false" class="flex h-8 w-full items-center gap-2.5 rounded-lg px-2.5 text-[12.5px] font-medium text-zinc-700 transition-colors duration-200 hover:bg-black/[0.05] dark:text-zinc-300 dark:hover:bg-white/[0.06]">
                <x-icon.plus class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                Add organization
            </button>
        </div>
    </div>

    <div wire:loading.flex wire:target="tick, refresh, deploy" class="items-center">
        <x-icon.spinner class="size-3 text-zinc-400 dark:text-zinc-500" />
    </div>

    <button
        type="button"
        wire:click="refresh"
        title="Refresh"
        class="flex size-7 items-center justify-center rounded-lg text-zinc-400 transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-black/[0.05] hover:text-zinc-600 active:scale-95 dark:text-zinc-500 dark:hover:bg-white/[0.06] dark:hover:text-zinc-300"
    >
        <x-icon.refresh class="size-[15px]" />
    </button>

    <div x-data="{ open: false }" class="relative">
        <button
            type="button"
            @click="open = !open"
            @click.outside="open = false"
            title="More"
            class="flex size-7 items-center justify-center rounded-lg text-zinc-400 transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-black/[0.05] hover:text-zinc-600 active:scale-95 dark:text-zinc-500 dark:hover:bg-white/[0.06] dark:hover:text-zinc-300"
            :class="open && 'bg-black/[0.05] text-zinc-600 dark:bg-white/[0.06] dark:text-zinc-300'"
        >
            <x-icon.dots class="size-[15px]" />
        </button>

        <div
            x-show="open"
            x-transition:enter="transition duration-200 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition duration-150 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute right-0 top-9 z-50 w-48 origin-top-right rounded-xl border border-black/[0.08] bg-white p-1 shadow-[0_12px_32px_-8px_rgba(0,0,0,0.25)] dark:border-white/10 dark:bg-[#17171f] dark:shadow-[0_12px_32px_-8px_rgba(0,0,0,0.7)]"
            style="display: none;"
        >
            <button type="button" wire:click="open('https://cloud.laravel.com')" @click="open = false" class="flex h-8 w-full items-center gap-2.5 rounded-lg px-2.5 text-[12.5px] font-medium text-zinc-700 transition-colors duration-200 hover:bg-black/[0.05] dark:text-zinc-300 dark:hover:bg-white/[0.06]">
                <x-icon.external class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                Open Laravel Cloud
            </button>
            <button type="button" wire:click="setView('settings')" @click="open = false" class="flex h-8 w-full items-center gap-2.5 rounded-lg px-2.5 text-[12.5px] font-medium text-zinc-700 transition-colors duration-200 hover:bg-black/[0.05] dark:text-zinc-300 dark:hover:bg-white/[0.06]">
                <x-icon.dots class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                Settings
            </button>
            @if ($isNative)
                <div class="mx-2 my-1 border-t border-black/[0.06] dark:border-white/[0.07]"></div>
                <button type="button" wire:click="quit" class="flex h-8 w-full items-center gap-2.5 rounded-lg px-2.5 text-[12.5px] font-medium text-zinc-700 transition-colors duration-200 hover:bg-black/[0.05] dark:text-zinc-300 dark:hover:bg-white/[0.06]">
                    <x-icon.power class="size-3.5 text-zinc-400 dark:text-zinc-500" />
                    Quit Cloudbar
                </button>
            @endif
        </div>
    </div>
</header>

{{-- ============================== Banners ============================== --}}
@if ($offline)
    <div class="flex shrink-0 items-center gap-2 border-b border-amber-500/15 bg-amber-500/[0.08] px-4 py-2 text-[11.5px] font-medium text-amber-600 dark:text-amber-400">
        <span class="dot-pulse size-1.5 rounded-full bg-current"></span>
        Offline — reconnecting…
    </div>
@elseif ($invalidTokens->isNotEmpty())
    <button type="button" wire:click="setView('settings')" class="flex w-full shrink-0 items-center gap-2 border-b border-red-500/15 bg-red-500/[0.08] px-4 py-2 text-left text-[11.5px] font-medium text-red-500 transition-colors duration-200 hover:bg-red-500/[0.12] dark:text-red-400">
        <x-icon.warning class="size-3.5" />
        {{ $invalidTokens->first()->name }}’s token expired — tap to reconnect
    </button>
@endif

{{-- ============================== Search ============================== --}}
<div class="shrink-0 px-3 pb-1 pt-2.5">
    <div class="group flex h-8 items-center gap-2 rounded-[9px] bg-black/[0.04] px-2.5 ring-1 ring-transparent transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] focus-within:bg-white focus-within:ring-black/[0.08] dark:bg-white/[0.05] dark:focus-within:bg-[#16161d] dark:focus-within:ring-white/10">
        <x-icon.search class="size-3.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
        <input
            type="text"
            wire:model.live.debounce.150ms="search"
            x-ref="search"
            @panel-shown.window="$refs.search.focus()"
            placeholder="Search apps…"
            autocomplete="off"
            spellcheck="false"
            class="w-full border-0 bg-transparent p-0 text-[12.5px] text-zinc-800 placeholder:text-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-200 dark:placeholder:text-zinc-500"
        />
        @if ($search !== '')
            <button type="button" wire:click="$set('search', '')" class="text-zinc-400 transition-colors hover:text-zinc-600 dark:hover:text-zinc-300">
                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        @endif
    </div>
</div>

{{-- ============================== App list ============================== --}}
<main class="panel-scroll flex-1 overflow-y-auto px-2 pb-2 pt-1">
    @if ($applications->isEmpty() && $search !== '')
        <div class="flex h-full flex-col items-center justify-center gap-1 pb-8">
            <p class="text-[12.5px] text-zinc-500 dark:text-zinc-400">No apps match “{{ $search }}”</p>
            <button type="button" wire:click="$set('search', '')" class="text-[11.5px] font-medium text-violet-500 transition-colors hover:text-violet-400">Clear search</button>
        </div>
    @elseif ($applications->isEmpty())
        <div class="flex h-full flex-col items-center justify-center gap-2 pb-8">
            <div class="mb-1 flex size-11 items-center justify-center rounded-2xl bg-black/[0.04] ring-1 ring-black/[0.05] dark:bg-white/[0.05] dark:ring-white/[0.08]">
                <x-icon.cloud class="size-5 text-zinc-400 dark:text-zinc-500" />
            </div>
            <p class="text-[13px] font-medium text-zinc-700 dark:text-zinc-300">No applications yet</p>
            <button type="button" wire:click="open('https://cloud.laravel.com')" class="group flex items-center gap-1 text-[11.5px] font-medium text-violet-500 transition-colors hover:text-violet-400">
                Create your first app on Laravel Cloud
                <x-icon.external class="size-3 transition-transform duration-300 group-hover:-translate-y-px group-hover:translate-x-px" />
            </button>
        </div>
    @else
        @php $grouped = $organizations->count() > 1 && $selectedOrganization === null; @endphp

        @foreach ($organizations as $organization)
            @php
                $orgApps = $applications->where('organization_id', $organization->id);
            @endphp

            @if ($grouped && $orgApps->isNotEmpty())
                <div class="px-2 pb-1 pt-2.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-zinc-400 dark:text-zinc-500">
                    {{ $organization->name }}
                </div>
            @endif

            @foreach ($orgApps as $application)
                @include('livewire.menubar.app-row', ['application' => $application])
            @endforeach
        @endforeach
    @endif
</main>

{{-- ============================== Footer ============================== --}}
<footer class="flex h-9 shrink-0 items-center justify-between border-t border-black/[0.06] px-4 text-[11px] dark:border-white/[0.07]">
    @if ($deployingCount > 0)
        <div class="flex items-center gap-1.5 font-medium text-violet-500 dark:text-violet-400">
            <span class="dot-pulse size-1.5 rounded-full bg-current"></span>
            {{ $deployingCount === 1 ? '1 deployment' : $deployingCount.' deployments' }} in flight
        </div>
    @elseif ($recentFailure)
        <div class="flex items-center gap-1.5 font-medium text-red-500 dark:text-red-400">
            <span class="size-1.5 rounded-full bg-current"></span>
            Deployment failed
        </div>
    @else
        <div class="flex items-center gap-1.5 font-medium text-zinc-500 dark:text-zinc-400">
            <span class="size-1.5 rounded-full bg-emerald-500"></span>
            All systems operational
        </div>
    @endif

    <div class="text-zinc-400 dark:text-zinc-500">
        @if ($lastSyncedAt)
            Synced {{ \Illuminate\Support\Carbon::parse($lastSyncedAt)->diffForHumans(short: true, parts: 1) }}
        @endif
    </div>
</footer>
