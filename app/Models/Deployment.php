<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $environment_id
 * @property string $cloud_id
 * @property string $status
 * @property string|null $branch_name
 * @property string|null $commit_hash
 * @property string|null $commit_message
 * @property string|null $commit_author
 * @property string|null $failure_reason
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $finished_at
 * @property bool $initiated_by_app
 * @property bool $watched
 * @property \Illuminate\Support\Carbon|null $notified_at
 * @property-read Environment $environment
 */
class Deployment extends Model
{
    public const STATUS_SUCCEEDED = 'deployment.succeeded';

    public const FAILED_STATUSES = ['build.failed', 'deployment.failed', 'failed', 'cancelled'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'initiated_by_app' => 'boolean',
            'watched' => 'boolean',
            'notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Environment, $this> */
    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
    }

    public function isSucceeded(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    public function isFailed(): bool
    {
        return in_array($this->status, self::FAILED_STATUSES, true);
    }

    public function isTerminal(): bool
    {
        return $this->isSucceeded() || $this->isFailed();
    }

    public function isActive(): bool
    {
        return ! $this->isTerminal();
    }

    /** Human label for the current deployment phase. */
    public function statusLabel(): string
    {
        return match (true) {
            $this->isSucceeded() => 'Deployed',
            $this->status === 'cancelled' => 'Cancelled',
            $this->isFailed() => 'Failed',
            str_starts_with($this->status, 'build.') => 'Building',
            str_starts_with($this->status, 'deployment.') => 'Releasing',
            default => 'Queued',
        };
    }

    public function shortCommit(): ?string
    {
        return $this->commit_hash ? substr($this->commit_hash, 0, 7) : null;
    }
}
