<?php

namespace App\Models;

use App\Enums\BackupFormat;
use App\Enums\BackupRunStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Cron\CronExpression;
use Database\Factories\BackupPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property int $database_server_id
 * @property int $backup_destination_id
 * @property string $database_name
 * @property string|null $folder
 * @property BackupFormat $format
 * @property string $schedule
 * @property int $keep_last
 * @property bool $single_transaction
 * @property bool $include_routines
 * @property list<string>|null $excluded_tables
 * @property list<string>|null $excluded_table_data
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DatabaseServer $databaseServer
 * @property-read BackupDestination $backupDestination
 */
#[Fillable([
    'name', 'database_server_id', 'backup_destination_id', 'database_name', 'folder', 'format',
    'schedule', 'keep_last', 'single_transaction', 'include_routines', 'excluded_tables', 'excluded_table_data', 'is_active',
])]
class BackupPlan extends Model
{
    /** @use HasFactory<BackupPlanFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<DatabaseServer, $this>
     */
    public function databaseServer(): BelongsTo
    {
        return $this->belongsTo(DatabaseServer::class);
    }

    /**
     * @return BelongsTo<BackupDestination, $this>
     */
    public function backupDestination(): BelongsTo
    {
        return $this->belongsTo(BackupDestination::class);
    }

    /**
     * @return HasMany<BackupRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(BackupRun::class);
    }

    /**
     * @return HasOne<BackupRun, $this>
     */
    public function latestRun(): HasOne
    {
        return $this->hasOne(BackupRun::class)->latestOfMany();
    }

    /**
     * Successful backups whose files are still kept in storage, newest first.
     *
     * @return HasMany<BackupRun, $this>
     */
    public function storedBackups(): HasMany
    {
        return $this->runs()
            ->where('status', BackupRunStatus::Succeeded)
            ->whereNull('pruned_at')
            ->latest('finished_at')
            ->latest('id');
    }

    /**
     * @param  Builder<BackupPlan>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function hasUnfinishedRun(): bool
    {
        return $this->runs()
            ->whereIn('status', [BackupRunStatus::Queued, BackupRunStatus::Running])
            ->exists();
    }

    public function isDue(?CarbonInterface $at = null): bool
    {
        return (new CronExpression($this->schedule))
            ->isDue(($at ?? now())->copy()->setTimezone(config('app.timezone')));
    }

    public function nextRunAt(?CarbonInterface $from = null): ?CarbonImmutable
    {
        if (! $this->is_active || ! CronExpression::isValidExpression($this->schedule)) {
            return null;
        }

        return CarbonImmutable::instance(
            (new CronExpression($this->schedule))->getNextRunDate(
                ($from ?? now())->copy()->setTimezone(config('app.timezone')),
            ),
        );
    }

    /**
     * The folder inside the destination bucket that holds this plan's backups.
     */
    public function storageDirectory(): string
    {
        return collect([
            $this->backupDestination->path_prefix,
            $this->folder ?: $this->database_name,
        ])
            ->filter()
            ->map(fn (string $segment): string => trim($segment, '/'))
            ->implode('/');
    }

    public function fileNameFor(CarbonInterface $at): string
    {
        return sprintf(
            '%s_%s.%s',
            Str::slug($this->database_name, '_'),
            $at->copy()->setTimezone(config('app.timezone'))->format('Y-m-d_His'),
            $this->format->extension(),
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'format' => BackupFormat::class,
            'keep_last' => 'integer',
            'single_transaction' => 'boolean',
            'include_routines' => 'boolean',
            'excluded_tables' => 'array',
            'excluded_table_data' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
