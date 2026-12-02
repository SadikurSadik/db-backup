<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Process;

class DumpTool
{
    /**
     * Whether the installed mysqldump can keep a table's structure while skipping its rows.
     * MariaDB's dump tool has --ignore-table-data; Oracle's mysqldump does not.
     */
    public function supportsIgnoreTableData(): bool
    {
        return once(function (): bool {
            $result = Process::timeout(10)->run([config('backup.dump_binary_path').'mysqldump', '--help']);

            return $result->successful() && str_contains($result->output(), '--ignore-table-data');
        });
    }
}
