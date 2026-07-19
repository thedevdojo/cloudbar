<?php

namespace App\Support;

use App\Models\Deployment;
use App\Models\Environment;
use Illuminate\Support\Facades\Cache;

/**
 * Computes and applies the aggregate menu bar icon state.
 *
 * Priority: failed (unacknowledged) > deploying > success flash > idle.
 */
class Tray
{
    public const STATE_IDLE = 'idle';

    public const STATE_DEPLOYING = 'deploying';

    public const STATE_FAILED = 'failed';

    public const STATE_SUCCESS = 'success';

    private const ATTENTION_KEY = 'tray.attention';

    private const FLASH_KEY = 'tray.flash_until';

    private const CURRENT_KEY = 'tray.current_state';

    /** Recompute the tray state and push icon + tooltip when it changed. */
    public static function sync(): void
    {
        [$state, $tooltip, $label] = static::compute();

        if (Cache::get(self::CURRENT_KEY) === $state.'|'.$tooltip.'|'.$label) {
            return;
        }

        Cache::forever(self::CURRENT_KEY, $state.'|'.$tooltip.'|'.$label);

        NativeBridge::setMenuBarIcon(TrayIconFactory::pathFor($state, $label));
        NativeBridge::setMenuBarTooltip($tooltip);
    }

    /**
     * The aggregate state, tooltip, and menu bar pill label.
     *
     * @return array{0: string, 1: string, 2: string|null}
     */
    public static function compute(): array
    {
        $deployingCount = Environment::query()
            ->where('status', Environment::STATUS_DEPLOYING)
            ->count();

        $deployingCount = max($deployingCount, Deployment::query()->where('watched', true)->count());

        if (Cache::get(self::ATTENTION_KEY)) {
            return [self::STATE_FAILED, 'Cloudbar — a deployment failed', 'Failed'];
        }

        if ($deployingCount > 0) {
            $summary = $deployingCount === 1 ? '1 deployment' : $deployingCount.' deployments';
            $label = $deployingCount === 1 ? 'Deploying' : $deployingCount.' deploying';

            return [self::STATE_DEPLOYING, 'Cloudbar — '.$summary.' in flight', $label];
        }

        $flashUntil = Cache::get(self::FLASH_KEY);

        if ($flashUntil !== null && now()->timestamp < (int) $flashUntil) {
            return [self::STATE_SUCCESS, 'Cloudbar — deployment succeeded', 'Deployed'];
        }

        return [self::STATE_IDLE, 'Cloudbar — Laravel Cloud', null];
    }

    public static function currentState(): string
    {
        [$state] = static::compute();

        return $state;
    }

    /** Show the success icon briefly after a deployment completes. */
    public static function flashSuccess(): void
    {
        Cache::forever(self::FLASH_KEY, now()->addSeconds(60)->timestamp);
        static::sync();
    }

    public static function requestAttention(): void
    {
        Cache::forever(self::ATTENTION_KEY, true);
        static::sync();
    }

    /** Clear the failure state once the user has seen the panel. */
    public static function acknowledge(): void
    {
        Cache::forget(self::ATTENTION_KEY);
        Cache::forget(self::FLASH_KEY);
        static::sync();
    }

    public static function iconPath(string $state): string
    {
        return match ($state) {
            self::STATE_DEPLOYING => public_path('icon-deploying.png'),
            self::STATE_FAILED => public_path('icon-failed.png'),
            self::STATE_SUCCESS => public_path('icon-success.png'),
            default => public_path('IconTemplate.png'),
        };
    }
}
