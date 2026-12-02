<?php

use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Services\Backup\DatabaseDumper;
use App\Services\Backup\DestinationDisk;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature/Backup');

/**
 * Replace every backup destination with one local fake disk and return it.
 */
function fakeBackupStorage(): Filesystem
{
    $disk = Storage::fake('backups');

    app()->instance(DestinationDisk::class, new class($disk) extends DestinationDisk
    {
        public function __construct(protected Filesystem $disk) {}

        public function for(BackupDestination $destination): Filesystem
        {
            return $this->disk;
        }
    });

    return $disk;
}

/**
 * Replace the real mysqldump with a callback that writes the dump file.
 *
 * @param  Closure(BackupPlan, string): void  $writer
 */
function fakeDumper(Closure $writer): void
{
    app()->instance(DatabaseDumper::class, new class($writer) implements DatabaseDumper
    {
        public function __construct(protected Closure $writer) {}

        public function dump(BackupPlan $plan, string $path): void
        {
            ($this->writer)($plan, $path);
        }
    });
}

/**
 * A dumper that writes valid content in the plan's format.
 */
function fakeWorkingDumper(string $sql = "CREATE TABLE users (id int);\nINSERT INTO users VALUES (1);\n"): void
{
    fakeDumper(function (BackupPlan $plan, string $path) use ($sql): void {
        file_put_contents($path, match ($plan->format->value) {
            'sql.gz' => gzencode($sql),
            'sql.zst' => (string) shell_exec('printf %s '.escapeshellarg($sql).' | zstd -q -c'),
            default => $sql,
        });
    });
}
