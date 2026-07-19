<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $application_id
 * @property string $cloud_id
 * @property string $name
 * @property string|null $slug
 * @property string $status
 * @property string|null $vanity_domain
 * @property bool $is_default
 * @property string|null $php_version
 * @property string|null $current_deployment_cloud_id
 * @property \Illuminate\Support\Carbon|null $last_deployed_at
 * @property \Illuminate\Support\Carbon|null $deep_synced_at
 * @property-read Application $application
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Deployment> $deployments
 */
class Environment extends Model
{
    public const STATUS_DEPLOYING = 'deploying';

    public const STATUS_RUNNING = 'running';

    public const STATUS_HIBERNATING = 'hibernating';

    public const STATUS_STOPPED = 'stopped';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'last_deployed_at' => 'datetime',
            'deep_synced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /** @return HasMany<Deployment, $this> */
    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class)->latest('created_at');
    }

    public function currentDeployment(): ?Deployment
    {
        if ($this->current_deployment_cloud_id === null) {
            return $this->deployments->first();
        }

        return $this->deployments->firstWhere('cloud_id', $this->current_deployment_cloud_id)
            ?? $this->deployments->first();
    }

    public function activeDeployment(): ?Deployment
    {
        return $this->deployments->first(fn (Deployment $deployment) => $deployment->isActive());
    }

    public function isDeploying(): bool
    {
        return $this->status === self::STATUS_DEPLOYING || $this->activeDeployment() !== null;
    }

    public function url(): ?string
    {
        return $this->vanity_domain ? 'https://'.$this->vanity_domain : null;
    }

    public function domainLabel(): ?string
    {
        return $this->vanity_domain;
    }
}
