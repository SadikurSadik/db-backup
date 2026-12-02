<?php

namespace App\Jobs;

use App\Enums\BackupRunStatus;
use App\Models\BackupRun;
use App\Services\Backup\BackupRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunBackup implements ShouldQueue
{
    use Queueable;

    /**
     * A backup is never retried automatically: a half-finished dump is not safe to repeat blindly.
     */
    public int $tries = 1;

    public int $timeout;

    public function __construct(public BackupRun $run)
    {
        $this->timeout = (int) config('backup.timeout') + 60;
    }

    /**
     * Execute the job.
     */
    public function handle(BackupRunner $runner): void
    {
        if ($this->run->status !== BackupRunStatus::Queued) {
            return;
        }

        $runner->run($this->run);
    }

    /**
     * Mark the run as failed when the worker itself gives up, for example on timeout.
     */
    public function failed(?Throwable $exception): void
    {
        $run = $this->run->fresh();

        if ($run === null || $run->status->isFinished()) {
            return;
        }

        $run->update([
            'status' => BackupRunStatus::Failed,
            'finished_at' => now(),
            'error' => $exception?->getMessage() ?: 'The backup job stopped unexpectedly.',
        ]);
    }
}
