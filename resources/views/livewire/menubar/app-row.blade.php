@php
    use App\Models\Environment;

    $status = $application->aggregateStatus();
    $default = $application->defaultEnvironment();
    $active = $application->environments
        ->map(fn ($environment) => $environment->activeDeployment())
        ->filter()
        ->first();
    $isExpanded = $expanded === $application->id;
    $hue = crc32($application->name) % 360;

    $dotClass = match ($status) {
        'deploying' => 'bg-violet-500 text-violet-500 dot-pulse',
        'failed' => 'bg-red-500 text-red-500',
        Environment::STATUS_HIBERNATING => 'bg-sky-400 text-sky-400',
        Environment::STATUS_STOPPED => 'bg-zinc-400 text-zinc-400',
        default => 'bg-emerald-500 text-emerald-500',
    };
@endphp

<div wire:key="app-{{ $application->id }}" class="rounded-[11px] transition-colors duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] {{ $isExpanded ? 'bg-black/[0.03] ring-1 ring-black/[0.05] dark:bg-white/[0.035] dark:ring-white/[0.06]' : '' }}">
    {{-- Main row --}}
    <div
        wire:click="toggleExpand({{ $application->id }})"
        class="group flex cursor-default items-center gap-2.5 rounded-[11px] px-2.5 py-2 transition-colors duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] {{ $isExpanded ? '' : 'hover:bg-black/[0.035] dark:hover:bg-white/[0.045]' }}"
    >
        {{-- Avatar --}}
        @if ($application->avatar_url)
            <img src="{{ $application->avatar_url }}" alt="" class="size-[30px] shrink-0 rounded-[9px] object-cover ring-1 ring-black/[0.06] dark:ring-white/10" />
        @else
            <div
                class="flex size-[30px] shrink-0 items-center justify-center rounded-[9px] text-[11px] font-semibold text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.2)]"
                style="background: linear-gradient(135deg, hsl({{ $hue }} 60% 52%), hsl({{ ($hue + 45) % 360 }} 65% 42%))"
            >
                {{ $application->monogram() }}
            </div>
        @endif

        {{-- Name + domain --}}
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <span class="truncate text-[13px] font-medium tracking-[-0.01em] text-zinc-900 dark:text-zinc-100">{{ $application->name }}</span>
                <span class="size-[5px] shrink-0 rounded-full {{ $dotClass }}"></span>
            </div>
            <div class="truncate text-[11px] text-zinc-400 dark:text-zinc-500">
                @if ($status === 'deploying' && $active)
                    <span class="font-medium text-violet-500 dark:text-violet-400">{{ $active->statusLabel() }}…</span>
                    @if ($active->shortCommit()) <span class="font-mono">{{ $active->shortCommit() }}</span> @endif
                @elseif ($default?->domainLabel())
                    <button
                        type="button"
                        wire:click.stop="open('{{ $default->url() }}')"
                        title="Visit {{ $default->domainLabel() }}"
                        class="max-w-full truncate transition-colors duration-200 hover:text-violet-500 hover:underline hover:underline-offset-2 dark:hover:text-violet-400"
                    >{{ $default->domainLabel() }}</button>
                @else
                    No environments
                @endif
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex shrink-0 items-center gap-1" @click.stop>
            <button
                type="button"
                wire:click="open('{{ $application->dashboardUrl() }}')"
                title="Open in Laravel Cloud"
                class="flex h-[26px] items-center rounded-[7px] px-2.5 text-[11.5px] font-medium text-zinc-600 ring-1 ring-black/[0.08] transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:bg-black/[0.05] hover:text-zinc-800 active:scale-[0.96] dark:text-zinc-300 dark:ring-white/[0.1] dark:hover:bg-white/[0.07] dark:hover:text-zinc-100"
            >
                Open
            </button>

            @if ($default)
                @if ($default->isDeploying())
                    <div class="flex h-[26px] items-center gap-1.5 rounded-[7px] bg-violet-500/10 px-2.5 text-[11.5px] font-medium text-violet-500 ring-1 ring-violet-500/20 dark:text-violet-400">
                        <x-icon.spinner class="size-3" />
                        {{ $active?->statusLabel() ?? 'Deploying' }}
                    </div>
                @else
                    <div x-data="{ confirm: false, timer: null }">
                        <button
                            type="button"
                            @click="
                                if (confirm) {
                                    clearTimeout(timer); confirm = false;
                                    $wire.deploy({{ $default->id }});
                                } else {
                                    confirm = true;
                                    timer = setTimeout(() => confirm = false, 2600);
                                }
                            "
                            class="flex h-[26px] items-center rounded-[7px] px-2.5 text-[11.5px] font-medium transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] active:scale-[0.96]"
                            :class="confirm
                                ? 'bg-gradient-to-b from-[#7C5CFC] to-[#6644EE] text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.2)]'
                                : 'bg-violet-500/10 text-violet-600 ring-1 ring-violet-500/20 hover:bg-violet-500/20 dark:text-violet-400'"
                        >
                            <span x-text="confirm ? 'Deploy?' : 'Deploy'"></span>
                        </button>
                    </div>
                @endif
            @endif

            <button
                type="button"
                wire:click="toggleExpand({{ $application->id }})"
                class="flex size-6 items-center justify-center rounded-md text-zinc-300 transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:text-zinc-500 dark:text-zinc-600 dark:hover:text-zinc-400 {{ $isExpanded ? 'rotate-180 text-zinc-500 dark:text-zinc-400' : '' }}"
            >
                <x-icon.chevron-down class="size-3.5" />
            </button>
        </div>
    </div>

    {{-- Environments --}}
    @if ($isExpanded)
        <div class="space-y-px px-2 pb-2">
            @foreach ($application->environments as $environment)
                @php
                    $envActive = $environment->activeDeployment();
                    $envCurrent = $environment->currentDeployment();
                    $envFailed = $envCurrent?->isFailed() && $envCurrent->finished_at?->gt(now()->subHours(6));

                    $envDot = match (true) {
                        $environment->isDeploying() => 'bg-violet-500 text-violet-500 dot-pulse',
                        (bool) $envFailed => 'bg-red-500 text-red-500',
                        $environment->status === Environment::STATUS_HIBERNATING => 'bg-sky-400 text-sky-400',
                        $environment->status === Environment::STATUS_STOPPED => 'bg-zinc-400 text-zinc-400',
                        default => 'bg-emerald-500 text-emerald-500',
                    };
                @endphp

                <div wire:key="env-{{ $environment->id }}" class="rise-in flex items-center gap-2.5 rounded-lg py-1.5 pl-[38px] pr-1.5 transition-colors duration-200 hover:bg-black/[0.03] dark:hover:bg-white/[0.04]">
                    <span class="size-[5px] shrink-0 rounded-full {{ $envDot }}"></span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline gap-1.5">
                            <span class="truncate text-[12px] font-medium text-zinc-800 dark:text-zinc-200">{{ $environment->name }}</span>
                            @if ($environment->is_default)
                                <span class="rounded-full bg-black/[0.05] px-1.5 py-px text-[9px] font-semibold uppercase tracking-[0.08em] text-zinc-400 dark:bg-white/[0.07] dark:text-zinc-500">default</span>
                            @endif
                        </div>
                        <div class="truncate text-[10.5px] text-zinc-400 dark:text-zinc-500">
                            @if ($environment->isDeploying() && $envActive)
                                <span class="font-medium text-violet-500 dark:text-violet-400">{{ $envActive->statusLabel() }}…</span>
                                @if ($envActive->commit_message)
                                    {{ str($envActive->commit_message)->before("\n")->limit(40) }}
                                @endif
                            @elseif ($envFailed)
                                <span class="font-medium text-red-500 dark:text-red-400" title="{{ $envCurrent->failure_reason }}">
                                    Failed {{ $envCurrent->finished_at?->diffForHumans(short: true, parts: 1) }}
                                    @if ($envCurrent->failure_reason) — {{ str($envCurrent->failure_reason)->limit(38) }} @endif
                                </span>
                            @elseif ($envCurrent?->isSucceeded() || $environment->last_deployed_at)
                                Deployed {{ ($envCurrent?->finished_at ?? $environment->last_deployed_at)?->diffForHumans(short: true, parts: 1) }}
                                @if ($envCurrent?->shortCommit())
                                    · <span class="font-mono">{{ $envCurrent->shortCommit() }}</span>
                                @endif
                            @else
                                {{ $environment->domainLabel() ?? ucfirst($environment->status) }}
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
                        @if ($environment->url())
                            <button
                                type="button"
                                wire:click="open('{{ $environment->url() }}')"
                                title="Open {{ $environment->domainLabel() }}"
                                class="flex size-6 items-center justify-center rounded-md text-zinc-400 transition-all duration-200 hover:bg-black/[0.05] hover:text-zinc-600 active:scale-95 dark:text-zinc-500 dark:hover:bg-white/[0.07] dark:hover:text-zinc-300"
                            >
                                <x-icon.external class="size-3" />
                            </button>
                        @endif

                        @if ($environment->isDeploying())
                            <div class="flex size-6 items-center justify-center text-violet-500 dark:text-violet-400">
                                <x-icon.spinner class="size-3" />
                            </div>
                        @else
                            <div x-data="{ confirm: false, timer: null }">
                                <button
                                    type="button"
                                    @click="
                                        if (confirm) {
                                            clearTimeout(timer); confirm = false;
                                            $wire.deploy({{ $environment->id }});
                                        } else {
                                            confirm = true;
                                            timer = setTimeout(() => confirm = false, 2600);
                                        }
                                    "
                                    :title="confirm ? 'Click again to deploy' : 'Deploy {{ $environment->name }}'"
                                    class="flex size-6 items-center justify-center rounded-md transition-all duration-200 active:scale-95"
                                    :class="confirm
                                        ? 'bg-violet-500 text-white'
                                        : 'text-zinc-400 hover:bg-black/[0.05] hover:text-violet-500 dark:text-zinc-500 dark:hover:bg-white/[0.07] dark:hover:text-violet-400'"
                                >
                                    <x-icon.deploy class="size-3" />
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            {{-- Meta row --}}
            <div class="flex items-center gap-3 px-[38px] pb-1 pt-1.5 text-[10px] text-zinc-400 dark:text-zinc-500">
                @if ($application->repository)
                    <span class="flex items-center gap-1">
                        <x-icon.branch class="size-2.5" />
                        {{ $application->repository }}
                    </span>
                @endif
                @if ($application->region)
                    <span>{{ $application->region }}</span>
                @endif
                <button type="button" wire:click="open('{{ $application->dashboardUrl() }}')" class="group ml-auto flex items-center gap-0.5 font-medium text-zinc-400 transition-colors hover:text-violet-500 dark:text-zinc-500 dark:hover:text-violet-400">
                    Dashboard
                    <x-icon.external class="size-2.5 transition-transform duration-300 group-hover:-translate-y-px group-hover:translate-x-px" />
                </button>
            </div>
        </div>
    @endif
</div>
