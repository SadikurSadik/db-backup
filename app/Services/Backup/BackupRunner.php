<?php

namespace App\Services\Backup;

use App\Enums\BackupRunStatus;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class BackupRunner
{
    public function __construct(
        protected DatabaseDumper $dumper,
        protected DestinationDisk $destinationDisk,
        protected BackupPruner $pruner,
    ) {}

    /**
     * Dump, check, upload and verify one backup, then apply the plan's retention.
     */
    public function run(BackupRun $run): void
    {
        $run->loadMissing('backupPlan.databaseServer', 'backupPlan.backupDestination');
        $plan = $run->backupPlan;

        $run->update([
            'status' => BackupRunStatus::Running,
            'started_at' => now(),
            'error' => null,
        ]);

        $fileName = $plan->fileNameFor($run->started_at);
        $localPath = $this->temporaryPath($run, $fileName);

        try {
            $this->ensureEnoughFreeSpace($plan);

            $this->dumper->dump($plan, $localPath);
            $this->verifyLocalFile($plan, $localPath);

            $remotePath = trim($plan->storageDirectory().'/'.$fileName, '/');
            $size = (int) filesize($localPath);
            $checksum = (string) hash_file('sha256', $localPath);

            $this->upload($plan, $localPath, $remotePath, $size);

            $run->update([
                'status' => BackupRunStatus::Succeeded,
                'file_path' => $remotePath,
                'file_size' => $size,
                'checksum' => $checksum,
                'finished_at' => now(),
            ]);

            $this->pruner->prune($plan);
        } catch (Throwable $exception) {
            $run->update([
                'status' => BackupRunStatus::Failed,
                'finished_at' => now(),
                'error' => $this->cleanErrorMessage($plan, $exception),
            ]);

            report($exception);
        } finally {
            File::delete($localPath);
        }
    }

    protected function temporaryPath(BackupRun $run, string $fileName): string
    {
        $directory = (string) config('backup.temporary_directory');

        File::ensureDirectoryExists($directory, 0700);

        return $directory.DIRECTORY_SEPARATOR.$run->id.'_'.$fileName;
    }

    protected function ensureEnoughFreeSpace(BackupPlan $plan): void
    {
        $previousSize = $plan->storedBackups()->value('file_size');
        $freeSpace = disk_free_space((string) config('backup.temporary_directory'));

        if ($previousSize === null || $freeSpace === false) {
            return;
        }

        $needed = (int) ceil($previousSize * (float) config('backup.free_space_margin'));

        if ($freeSpace < $needed) {
            throw new RuntimeException(sprintf(
                'Not enough free disk space for the dump: %s free, about %s needed.',
                $this->humanSize((int) $freeSpace),
                $this->humanSize($needed),
            ));
        }
    }

    protected function verifyLocalFile(BackupPlan $plan, string $path): void
    {
        if (! is_file($path) || filesize($path) === 0) {
            throw new RuntimeException('The dump produced an empty file.');
        }

        $command = $plan->format->integrityCommand($path);

        if ($command === null) {
            return;
        }

        $result = Process::timeout((int) config('backup.timeout'))->run($command);

        if ($result->failed()) {
            throw new RuntimeException('The compressed file failed its integrity check: '.trim($result->errorOutput()));
        }
    }

    protected function upload(BackupPlan $plan, string $localPath, string $remotePath, int $expectedSize): void
    {
        $disk = $this->destinationDisk->for($plan->backupDestination);

        $stream = fopen($localPath, 'rb');

        if ($stream === false) {
            throw new RuntimeException('Could not open the dump file for upload.');
        }

        try {
            $disk->writeStream($remotePath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $uploadedSize = $disk->size($remotePath);

        if ($uploadedSize !== $expectedSize) {
            throw new RuntimeException(sprintf(
                'Upload check failed: storage has %d bytes, expected %d.',
                $uploadedSize,
                $expectedSize,
            ));
        }
    }

    protected function cleanErrorMessage(BackupPlan $plan, Throwable $exception): string
    {
        $message = trim($exception->getMessage()) ?: $exception::class;
        $secrets = array_filter([
            $plan->databaseServer->password,
            $plan->backupDestination->secret_key,
        ]);

        foreach ($secrets as $secret) {
            $message = str_replace($secret, '********', $message);
        }

        return mb_substr($message, 0, 5000);
    }

    protected function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

        return round($bytes / (1024 ** $power), 1).' '.$units[$power];
    }
}
