<?php

namespace App\Models;

use Database\Factories\BackupDestinationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $endpoint
 * @property string $region
 * @property string $bucket
 * @property string $access_key
 * @property string $secret_key
 * @property string|null $path_prefix
 * @property bool $use_path_style_endpoint
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'endpoint', 'region', 'bucket', 'access_key', 'secret_key', 'path_prefix', 'use_path_style_endpoint'])]
#[Hidden(['access_key', 'secret_key'])]
class BackupDestination extends Model
{
    /** @use HasFactory<BackupDestinationFactory> */
    use HasFactory;

    /**
     * @return HasMany<BackupPlan, $this>
     */
    public function backupPlans(): HasMany
    {
        return $this->hasMany(BackupPlan::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_key' => 'encrypted',
            'secret_key' => 'encrypted',
            'use_path_style_endpoint' => 'boolean',
        ];
    }
}
