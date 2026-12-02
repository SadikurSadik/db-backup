<?php

namespace App\Services\Backup;

use App\Enums\BackupRunStatus;
use App\Enums\BackupTrigger;
use App\Jobs\RunBackup;
use App\Models\BackupPlan;
use App\Models\BackupRun;

class BackupStarter
{
    /**
     * Queue a backup for the plan, unless one is already queued or running.
     */
    public function start(BackupPlan $plan, BackupTrigger $trigger): ?BackupRun
    {
        if ($plan->hasUnfinishedRun()) {
            return null;
        }

        $run = $plan->runs()->create([
            'status' => BackupRunStatus::Queued,
            'trigger' => $trigger,
        ]);

        RunBackup::dispatch($run)->onQueue((string) config('backup.queue'));

        return $run;
    }
}
