<?php

namespace App\Services\Backup;

use App\Models\BackupPlan;
use App\Models\BackupRun;
use Illuminate\Support\Collection;

class BackupPruner
{
    public function __construct(protected DestinationDisk $destinationDisk) {}

    /**
     * Delete the plan's stored backups beyond the newest `keep_last`, and return how many were removed.
     */
    public function prune(BackupPlan $plan): int
    {
        $expired = $this->expiredBackups($plan, $plan->keep_last);

        if ($expired->isEmpty()) {
            return 0;
        }

        $disk = $this->destinationDisk->for($plan->backupDestination);

        $expired->each(function (BackupRun $run) use ($disk): void {
            if ($run->file_path !== null && $disk->exists($run->file_path)) {
                $disk->delete($run->file_path);
            }

            $run->update(['pruned_at' => now()]);
        });

        return $expired->count();
    }

    /**
     * The stored backups that would be removed if the plan kept only the newest `$keepLast`.
     *
     * @return Collection<int, BackupRun>
     */
    public function expiredBackups(BackupPlan $plan, int $keepLast): Collection
    {
        return $plan->storedBackups()->get()->slice(max($keepLast, 1))->values();
    }
}
