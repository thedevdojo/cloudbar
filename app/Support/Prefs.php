<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class Prefs
{
    public static function notificationsEnabled(): bool
    {
        return (bool) Cache::get('pref.notifications', true);
    }

    public static function toggleNotifications(): void
    {
        Cache::forever('pref.notifications', ! static::notificationsEnabled());
    }
}
