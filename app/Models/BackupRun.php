<?php

namespace App\Models;

use App\Enums\BackupRunStatus;
use App\Enums\BackupTrigger;
use Database\Factories\BackupRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $backup_plan_id
 * @property BackupRunStatus $status
 * @property BackupTrigger $trigger
 * @property string|null $file_path
 * @property int|null $file_size
 * @property string|null $checksum
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property string|null $error
 * @property Carbon|null $pruned_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read BackupPlan $backupPlan
 */
#[Fillable([
    'backup_plan_id', 'status', 'trigger', 'file_path', 'file_size', 'checksum',
    'started_at', 'finished_at', 'error', 'pruned_at',
])]
class BackupRun extends Model
{
    /** @use HasFactory<BackupRunFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<BackupPlan, $this>
     */
    public function backupPlan(): BelongsTo
    {
        return $this->belongsTo(BackupPlan::class);
    }

    public function isDownloadable(): bool
    {
        return $this->status === BackupRunStatus::Succeeded
            && $this->pruned_at === null
            && $this->file_path !== null;
    }

    public function durationInSeconds(): ?int
    {
        if ($this->started_at === null || $this->finished_at === null) {
            return null;
        }

        return (int) $this->started_at->diffInSeconds($this->finished_at);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BackupRunStatus::class,
            'trigger' => BackupTrigger::class,
            'file_size' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'pruned_at' => 'datetime',
        ];
    }
}
