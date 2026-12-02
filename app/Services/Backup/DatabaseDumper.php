<?php

namespace App\Services\Backup;

use App\Models\BackupPlan;

interface DatabaseDumper
{
    /**
     * Dump the plan's database into the given file, compressed in the plan's format.
     */
    public function dump(BackupPlan $plan, string $path): void;
}
