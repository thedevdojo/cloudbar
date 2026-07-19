<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Services\Cloud\SyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Background sync used by the scheduler — keeps the tray icon truthful
 * even when the panel has never been opened.
 */
class SyncCloud extends Command
{
    protected $signature = 'app:sync-cloud';

    protected $description = 'Sync applications and deployment statuses from Laravel Cloud';

    public function handle(SyncService $sync): int
    {
        if (Organization::query()->count() === 0) {
            return self::SUCCESS;
        }

        $lock = Cache::lock('cloud-sync', 50);

        if (! $lock->get()) {
            return self::SUCCESS;
        }

        try {
            $sync->syncAll();
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }
}
