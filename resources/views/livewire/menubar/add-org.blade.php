<header class="flex h-12 shrink-0 items-center gap-2 border-b border-black/[0.06] px-2.5 dark:border-white/[0.07]">
    <button
        type="button"
        wire:click="setView('dashboard')"
        class="flex size-7 items-center justify-center rounded-lg text-zinc-400 transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-black/[0.05] hover:text-zinc-600 active:scale-95 dark:text-zinc-500 dark:hover:bg-white/[0.06] dark:hover:text-zinc-300"
    >
        <x-icon.chevron-left class="size-4" />
    </button>
    <div class="text-[13px] font-semibold tracking-[-0.01em] text-zinc-900 dark:text-zinc-100">Add organization</div>
</header>

<div class="flex flex-1 flex-col items-center justify-center px-7 pb-14">
    <div class="rise-in relative mb-5">
        <div class="absolute -inset-6 rounded-full bg-violet-500/25 blur-2xl dark:bg-violet-500/20"></div>
        <div class="relative rounded-[1.35rem] bg-black/[0.04] p-1.5 ring-1 ring-black/[0.06] dark:bg-white/[0.05] dark:ring-white/10">
            <div class="flex size-12 items-center justify-center rounded-[calc(1.35rem-0.375rem)] bg-gradient-to-br from-[#6D54F6] to-[#3B82F6] shadow-[inset_0_1px_1px_rgba(255,255,255,0.35)]">
                <x-icon.plus class="size-6 text-white" />
            </div>
        </div>
    </div>

    <h1 class="rise-in rise-in-1 text-[17px] font-semibold tracking-[-0.02em] text-zinc-900 dark:text-zinc-50">
        Connect another organization
    </h1>
    <p class="rise-in rise-in-1 mt-1.5 max-w-[250px] text-center text-[12px] leading-relaxed text-zinc-500 dark:text-zinc-400">
        API tokens are scoped to one organization — paste a token from the org you want to add.
    </p>

    <form wire:submit="connect" class="rise-in rise-in-2 mt-6 w-full @if($connectError) shake @endif" wire:key="add-org-{{ $connectError }}">
        <div class="rounded-2xl bg-black/[0.04] p-1 ring-1 ring-black/[0.06] transition-all duration-500 ease-[cubic-bezier(0.32,0.72,0,1)] focus-within:ring-violet-500/40 dark:bg-white/[0.05] dark:ring-white/10 dark:focus-within:ring-violet-400/40">
            <input
                type="password"
                wire:model="token"
                placeholder="Paste the organization’s API token…"
                autocomplete="off"
                spellcheck="false"
                autofocus
                class="h-10 w-full rounded-[calc(1rem-0.25rem)] border-0 bg-white px-3.5 font-mono text-[12px] text-zinc-800 placeholder:font-sans placeholder:text-[12.5px] placeholder:text-zinc-400 focus:outline-none focus:ring-0 dark:bg-[#16161d] dark:text-zinc-200 dark:placeholder:text-zinc-500"
            />
        </div>

        @if ($connectError)
            <div class="mt-2.5 flex items-start gap-1.5 px-1 text-[11.5px] leading-snug text-red-500 dark:text-red-400">
                <x-icon.warning class="mt-px size-3.5 shrink-0" />
                <span>{{ $connectError }}</span>
            </div>
        @endif

        <button
            type="submit"
            class="group mt-3 flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-b from-[#7C5CFC] to-[#6644EE] text-[13px] font-semibold text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.2),0_2px_8px_-2px_rgba(108,68,240,0.5)] transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:brightness-110 active:scale-[0.98]"
        >
            <span wire:loading.remove wire:target="connect">Connect organization</span>
            <span wire:loading.flex wire:target="connect" class="items-center gap-2">
                <x-icon.spinner class="size-3.5" />
                Connecting…
            </span>
        </button>
    </form>

    <button
        type="button"
        wire:click="open('https://cloud.laravel.com')"
        class="rise-in rise-in-3 group mt-5 flex items-center gap-1 text-[11.5px] text-zinc-400 transition-colors duration-300 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300"
    >
        Create a token in Organization&nbsp;Settings
        <x-icon.external class="size-3 transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] group-hover:-translate-y-px group-hover:translate-x-px" />
    </button>
</div>
