<header class="flex h-12 shrink-0 items-center gap-2 border-b border-black/[0.06] px-2.5 dark:border-white/[0.07]">
    <button
        type="button"
        wire:click="setView('dashboard')"
        class="flex size-7 items-center justify-center rounded-lg text-zinc-400 transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-black/[0.05] hover:text-zinc-600 active:scale-95 dark:text-zinc-500 dark:hover:bg-white/[0.06] dark:hover:text-zinc-300"
    >
        <x-icon.chevron-left class="size-4" />
    </button>
    <div class="text-[13px] font-semibold tracking-[-0.01em] text-zinc-900 dark:text-zinc-100">Settings</div>
</header>

<main class="panel-scroll flex-1 space-y-6 overflow-y-auto px-4 py-4">
    {{-- Organizations --}}
    <section class="rise-in">
        <h2 class="mb-2 px-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-zinc-400 dark:text-zinc-500">
            Organizations
        </h2>

        <div class="overflow-hidden rounded-xl bg-black/[0.03] ring-1 ring-black/[0.05] dark:bg-white/[0.035] dark:ring-white/[0.07]">
            @foreach ($organizations as $organization)
                <div wire:key="org-{{ $organization->id }}" class="flex items-center gap-2.5 px-3 py-2.5 {{ ! $loop->last ? 'border-b border-black/[0.05] dark:border-white/[0.06]' : '' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="truncate text-[12.5px] font-medium text-zinc-800 dark:text-zinc-200">{{ $organization->name }}</span>
                            @if ($organization->token_invalid)
                                <span class="rounded-full bg-red-500/10 px-1.5 py-px text-[9px] font-semibold uppercase tracking-[0.08em] text-red-500 dark:text-red-400">token expired</span>
                            @endif
                        </div>
                        <div class="text-[10.5px] text-zinc-400 dark:text-zinc-500">
                            {{ $organization->applications->count() }} {{ str('app')->plural($organization->applications->count()) }}
                            @if ($organization->slug) · {{ $organization->slug }} @endif
                        </div>
                    </div>

                    <div x-data="{ confirm: false, timer: null }">
                        <button
                            type="button"
                            @click="
                                if (confirm) {
                                    clearTimeout(timer); confirm = false;
                                    $wire.disconnect({{ $organization->id }});
                                } else {
                                    confirm = true;
                                    timer = setTimeout(() => confirm = false, 2600);
                                }
                            "
                            class="flex h-6 items-center justify-center rounded-md px-1.5 text-[11px] font-medium transition-all duration-200 active:scale-95"
                            :class="confirm
                                ? 'bg-red-500 px-2 text-white'
                                : 'text-zinc-400 hover:bg-black/[0.05] hover:text-red-500 dark:text-zinc-500 dark:hover:bg-white/[0.07]'"
                        >
                            <span x-show="!confirm"><x-icon.trash class="size-3.5" /></span>
                            <span x-show="confirm" style="display: none;">Remove?</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Add organization --}}
        <form wire:submit="connect" class="mt-2 @if($connectError) shake @endif" wire:key="settings-connect-{{ $connectError }}">
            <div class="flex gap-1.5">
                <div class="flex-1 rounded-[10px] bg-black/[0.04] p-0.5 ring-1 ring-black/[0.06] transition-all duration-300 focus-within:ring-violet-500/40 dark:bg-white/[0.05] dark:ring-white/10">
                    <input
                        type="password"
                        wire:model="token"
                        placeholder="Add another org — paste its token…"
                        autocomplete="off"
                        spellcheck="false"
                        class="h-7 w-full rounded-lg border-0 bg-transparent px-2.5 font-mono text-[11px] text-zinc-800 placeholder:font-sans placeholder:text-[11.5px] placeholder:text-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-200 dark:placeholder:text-zinc-500"
                    />
                </div>
                <button
                    type="submit"
                    class="flex size-8 shrink-0 items-center justify-center rounded-[10px] bg-violet-500/10 text-violet-600 ring-1 ring-violet-500/20 transition-all duration-300 hover:bg-violet-500/20 active:scale-95 dark:text-violet-400"
                >
                    <span wire:loading.remove wire:target="connect"><x-icon.plus class="size-3.5" /></span>
                    <span wire:loading.flex wire:target="connect"><x-icon.spinner class="size-3.5" /></span>
                </button>
            </div>
            @if ($connectError)
                <div class="mt-1.5 flex items-start gap-1.5 px-1 text-[11px] leading-snug text-red-500 dark:text-red-400">
                    <x-icon.warning class="mt-px size-3 shrink-0" />
                    <span>{{ $connectError }}</span>
                </div>
            @endif
        </form>
    </section>

    {{-- Preferences --}}
    <section class="rise-in rise-in-1">
        <h2 class="mb-2 px-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-zinc-400 dark:text-zinc-500">
            Preferences
        </h2>

        <div class="overflow-hidden rounded-xl bg-black/[0.03] ring-1 ring-black/[0.05] dark:bg-white/[0.035] dark:ring-white/[0.07]">
            <button type="button" wire:click="toggleNotifications" class="flex w-full items-center gap-2.5 px-3 py-2.5 text-left">
                <div class="min-w-0 flex-1">
                    <div class="text-[12.5px] font-medium text-zinc-800 dark:text-zinc-200">Deployment notifications</div>
                    <div class="text-[10.5px] text-zinc-400 dark:text-zinc-500">Notify when a deployment succeeds or fails</div>
                </div>
                <div class="relative h-[18px] w-[30px] shrink-0 rounded-full transition-colors duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] {{ $notificationsEnabled ? 'bg-violet-500' : 'bg-black/[0.12] dark:bg-white/[0.15]' }}">
                    <div class="absolute top-[2px] size-[14px] rounded-full bg-white shadow-sm transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] {{ $notificationsEnabled ? 'left-[14px]' : 'left-[2px]' }}"></div>
                </div>
            </button>
        </div>
    </section>

    {{-- About --}}
    <section class="rise-in rise-in-2">
        <h2 class="mb-2 px-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-zinc-400 dark:text-zinc-500">
            About
        </h2>

        <div class="overflow-hidden rounded-xl bg-black/[0.03] ring-1 ring-black/[0.05] dark:bg-white/[0.035] dark:ring-white/[0.07]">
            <div class="flex items-center gap-2.5 border-b border-black/[0.05] px-3 py-2.5 dark:border-white/[0.06]">
                <div class="flex size-7 items-center justify-center rounded-lg bg-gradient-to-br from-[#6D54F6] to-[#3B82F6]">
                    <x-icon.cloud class="size-3.5 text-white" />
                </div>
                <div class="flex-1">
                    <div class="text-[12.5px] font-medium text-zinc-800 dark:text-zinc-200">Cloudbar</div>
                    <div class="text-[10.5px] text-zinc-400 dark:text-zinc-500">Version {{ config('nativephp.version', '1.0.0') }}</div>
                </div>
            </div>

            <button type="button" wire:click="open('https://cloud.laravel.com/docs')" class="group flex w-full items-center gap-2.5 px-3 py-2.5 text-left transition-colors duration-200 hover:bg-black/[0.03] dark:hover:bg-white/[0.04]">
                <span class="flex-1 text-[12.5px] font-medium text-zinc-700 dark:text-zinc-300">Laravel Cloud docs</span>
                <x-icon.external class="size-3 text-zinc-400 transition-transform duration-300 group-hover:-translate-y-px group-hover:translate-x-px dark:text-zinc-500" />
            </button>
        </div>

        @if ($isNative)
            <button
                type="button"
                wire:click="quit"
                class="mt-2 flex h-9 w-full items-center justify-center gap-2 rounded-xl text-[12.5px] font-medium text-zinc-500 ring-1 ring-black/[0.07] transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-red-500/[0.06] hover:text-red-500 hover:ring-red-500/20 active:scale-[0.98] dark:text-zinc-400 dark:ring-white/[0.09]"
            >
                <x-icon.power class="size-3.5" />
                Quit Cloudbar
            </button>
        @endif
    </section>
</main>
