<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $cloud_id
 * @property string $name
 * @property string|null $slug
 * @property string|null $region
 * @property string|null $avatar_url
 * @property string|null $repository
 * @property string|null $default_branch
 * @property string|null $default_environment_cloud_id
 * @property Carbon|null $cloud_created_at
 * @property-read Organization $organization
 * @property-read Collection<int, Environment> $environments
 */
class Application extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'cloud_created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Environment, $this> */
    public function environments(): HasMany
    {
        return $this->hasMany(Environment::class)
            ->orderByDesc('is_default')
            ->orderBy('name');
    }

    public function defaultEnvironment(): ?Environment
    {
        return $this->environments->firstWhere('is_default', true)
            ?? $this->environments->first();
    }

    /** Aggregate status used for the row's status dot. */
    public function aggregateStatus(): string
    {
        if ($this->environments->contains(fn (Environment $environment) => $environment->isDeploying())) {
            return 'deploying';
        }

        $current = $this->defaultEnvironment()?->currentDeployment();

        if ($current?->isFailed() && $current->finished_at?->gt(now()->subHours(6))) {
            return 'failed';
        }

        return $this->defaultEnvironment()->status ?? Environment::STATUS_RUNNING;
    }

    /** The application's page on the Laravel Cloud dashboard. */
    public function dashboardUrl(): string
    {
        return rtrim(config('services.cloud.dashboard'), '/')
            .'/'.$this->organization->slug
            .'/'.($this->slug ?? $this->cloud_id);
    }

    /** Two-letter monogram used when the app has no avatar. */
    public function monogram(): string
    {
        $words = preg_split('/[\s\-_]+/', (string) $this->name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) >= 2) {
            return Str::upper(Str::substr($words[0], 0, 1).Str::substr($words[1], 0, 1));
        }

        return Str::upper(Str::substr($this->name, 0, 2));
    }
}
