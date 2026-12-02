<?php

namespace App\Console\Commands;

use App\Enums\BackupTrigger;
use App\Models\BackupPlan;
use App\Services\Backup\BackupStarter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('backups:dispatch-due')]
#[Description('Queue a backup for every active plan whose schedule is due this minute')]
class DispatchDueBackups extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BackupStarter $starter): int
    {
        $now = now();
        $queued = 0;

        BackupPlan::query()->active()->each(function (BackupPlan $plan) use ($starter, $now, &$queued): void {
            if (! $plan->isDue($now)) {
                return;
            }

            if ($starter->start($plan, BackupTrigger::Scheduled) === null) {
                $this->components->warn("Skipped {$plan->name}: a backup is already queued or running.");

                return;
            }

            $queued++;
            $this->components->info("Queued a backup for {$plan->name}.");
        });

        if ($queued === 0) {
            $this->components->info('No backups are due.');
        }

        return self::SUCCESS;
    }
}
