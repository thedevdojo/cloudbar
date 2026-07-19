<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Guarded access to NativePHP facades so the app also runs safely in a
 * plain browser (development) and inside the test suite, where the
 * Electron IPC endpoints are unavailable.
 */
class NativeBridge
{
    public static function available(): bool
    {
        if (! class_exists(\Native\Desktop\Facades\MenuBar::class)) {
            return false;
        }

        return (bool) config('nativephp-internal.running', false);
    }

    public static function setMenuBarIcon(string $path): void
    {
        static::call(fn () => \Native\Desktop\Facades\MenuBar::icon($path));
    }

    public static function setMenuBarTooltip(string $tooltip): void
    {
        static::call(fn () => \Native\Desktop\Facades\MenuBar::tooltip($tooltip));
    }

    public static function hideMenuBar(): void
    {
        static::call(fn () => \Native\Desktop\Facades\MenuBar::hide());
    }

    public static function openExternal(string $url): void
    {
        static::call(fn () => \Native\Desktop\Facades\Shell::openExternal($url));
    }

    public static function notify(string $title, string $message): void
    {
        static::call(
            fn () => \Native\Desktop\Facades\Notification::title($title)
                ->message($message)
                ->show()
        );
    }

    public static function quit(): void
    {
        static::call(fn () => \Native\Desktop\Facades\App::quit());
    }

    protected static function call(callable $callback): void
    {
        if (! static::available()) {
            return;
        }

        try {
            $callback();
        } catch (Throwable $exception) {
            Log::warning('Native call failed: '.$exception->getMessage());
        }
    }
}
