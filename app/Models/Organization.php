<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property string $cloud_id
 * @property string $name
 * @property string|null $slug
 * @property string $api_token
 * @property bool $token_invalid
 * @property string|null $sync_error
 * @property \Illuminate\Support\Carbon|null $last_synced_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Application> $applications
 */
class Organization extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'api_token' => 'encrypted',
            'token_invalid' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    /** @return HasMany<Application, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class)->orderBy('name');
    }

    /** @return HasManyThrough<Environment, Application, $this> */
    public function environments(): HasManyThrough
    {
        return $this->hasManyThrough(Environment::class, Application::class);
    }
}
