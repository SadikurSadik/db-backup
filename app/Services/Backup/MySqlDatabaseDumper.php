<?php

namespace App\Services\Backup;

use App\Enums\BackupFormat;
use App\Models\BackupPlan;
use Spatie\DbDumper\Compressors\GzipCompressor;
use Spatie\DbDumper\Databases\MySql;

class MySqlDatabaseDumper implements DatabaseDumper
{
    public function dump(BackupPlan $plan, string $path): void
    {
        $server = $plan->databaseServer;

        $dumper = MySql::create()
            ->setDumpBinaryPath((string) config('backup.dump_binary_path'))
            ->setHost($server->host)
            ->setPort($server->port)
            ->setUserName($server->username)
            ->setPassword((string) $server->password)
            ->setDbName($plan->database_name)
            ->setTimeout((int) config('backup.timeout'))
            ->addExtraOption('--no-tablespaces')
            ->addExtraOption('--triggers');

        if ($plan->single_transaction) {
            $dumper->useSingleTransaction()->skipLockTables();
        }

        if ($plan->include_routines) {
            $dumper->addExtraOption('--routines')->addExtraOption('--events');
        }

        if (! empty($plan->excluded_tables)) {
            $dumper->excludeTables($plan->excluded_tables);
        }

        if (! empty($plan->excluded_table_data)) {
            $dumper->excludeTablesData($plan->excluded_table_data);
        }

        match ($plan->format) {
            BackupFormat::SqlGz => $dumper->useCompressor(new GzipCompressor),
            BackupFormat::SqlZst => $dumper->useCompressor(new ZstdCompressor),
            BackupFormat::Sql => null,
        };

        $dumper->dumpToFile($path);
    }
}
