<?php

namespace App\Services\Backup;

use App\Models\BackupDestination;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class DestinationDisk
{
    /**
     * Build an S3-compatible disk for the destination's bucket.
     */
    public function for(BackupDestination $destination): Filesystem
    {
        return Storage::build([
            'driver' => 's3',
            'key' => $destination->access_key,
            'secret' => $destination->secret_key,
            'region' => $destination->region,
            'bucket' => $destination->bucket,
            'endpoint' => $destination->endpoint,
            'use_path_style_endpoint' => $destination->use_path_style_endpoint,
            'visibility' => 'private',
            'throw' => true,
        ]);
    }
}
