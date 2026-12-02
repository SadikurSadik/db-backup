<?php

namespace App\Models;

use App\Enums\DatabaseDriver;
use Database\Factories\DatabaseServerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property DatabaseDriver $driver
 * @property string $host
 * @property int $port
 * @property string $username
 * @property string|null $password
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'driver', 'host', 'port', 'username', 'password'])]
#[Hidden(['password'])]
class DatabaseServer extends Model
{
    /** @use HasFactory<DatabaseServerFactory> */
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
            'driver' => DatabaseDriver::class,
            'port' => 'integer',
            'password' => 'encrypted',
        ];
    }
}
