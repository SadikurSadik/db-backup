<?php

namespace App\Services\Backup;

use App\Models\BackupDestination;
use Illuminate\Support\Str;
use RuntimeException;

class DestinationTester
{
    public function __construct(protected DestinationDisk $destinationDisk) {}

    /**
     * Write, read back and delete a small file to prove the bucket and keys work.
     */
    public function test(BackupDestination $destination): void
    {
        $disk = $this->destinationDisk->for($destination);
        $path = trim(($destination->path_prefix ?? '').'/.db-backup-check-'.Str::random(12), '/');
        $contents = 'db-backup connection check '.now()->toIso8601String();

        try {
            $disk->put($path, $contents);

            if ($disk->get($path) !== $contents) {
                throw new RuntimeException('The test file could be written but not read back.');
            }
        } finally {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
