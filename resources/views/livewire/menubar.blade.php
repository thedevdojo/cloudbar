<div
    class="h-full p-2"
    wire:init="initialSync"
    wire:poll.{{ $pollSeconds }}s.keep-alive="tick"
    x-data="{ toast: null, toastTimer: null }"
    @deploy-failed.window="
        toast = $event.detail.message ?? 'Deployment could not be started.';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast = null, 4000);
    "
    @keydown.escape.window="$wire.hidePanel()"
    @keydown.cmd.r.window.prevent="$wire.refresh()"
>
    <div
        class="relative flex h-full flex-col overflow-hidden rounded-[14px] border border-black/10 bg-[#fbfbfc] shadow-[0_18px_50px_-12px_rgba(0,0,0,0.35)] dark:border-white/10 dark:bg-[#0d0d12] dark:shadow-[0_18px_50px_-12px_rgba(0,0,0,0.8)]"
    >
        @if (! $connected)
            @include('livewire.menubar.onboarding')
        @elseif ($view === 'settings')
            @include('livewire.menubar.settings')
        @elseif ($view === 'add-org')
            @include('livewire.menubar.add-org')
        @else
            @include('livewire.menubar.dashboard')
        @endif

        {{-- Deploy error toast --}}
        <div
            x-show="toast !== null"
            x-transition:enter="transition duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition duration-200 ease-[cubic-bezier(0.32,0.72,0,1)]"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="absolute inset-x-3 bottom-11 z-40 flex items-start gap-2 rounded-xl border border-red-500/20 bg-red-500/[0.08] px-3 py-2.5 shadow-lg backdrop-blur-xl dark:bg-red-500/[0.12]"
            style="display: none;"
        >
            <x-icon.warning class="mt-px size-3.5 shrink-0 text-red-500 dark:text-red-400" />
            <span class="text-[11.5px] font-medium leading-snug text-red-600 dark:text-red-300" x-text="toast"></span>
        </div>
    </div>
</div>
