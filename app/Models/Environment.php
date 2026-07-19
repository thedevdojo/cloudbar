<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $application_id
 * @property string $cloud_id
 * @property string $name
 * @property string|null $slug
 * @property string $status
 * @property string|null $vanity_domain
 * @property string|null $primary_domain
 * @property bool $is_default
 * @property string|null $php_version
 * @property string|null $current_deployment_cloud_id
 * @property Carbon|null $last_deployed_at
 * @property Carbon|null $deep_synced_at
 * @property Carbon|null $domains_synced_at
 * @property-read Application $application
 * @property-read Collection<int, Deployment> $deployments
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
            'domains_synced_at' => 'datetime',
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
        $domain = $this->domainLabel();

        return $domain !== null ? 'https://'.$domain : null;
    }

    /** The custom primary domain when one exists, else the vanity domain. */
    public function domainLabel(): ?string
    {
        return $this->primary_domain ?: $this->vanity_domain;
    }
}
