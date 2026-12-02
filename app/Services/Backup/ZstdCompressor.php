<?php

namespace App\Services\Backup;

use Spatie\DbDumper\Compressors\Compressor;

class ZstdCompressor implements Compressor
{
    public function useCommand(): string
    {
        return 'zstd -q -T0';
    }

    public function useExtension(): string
    {
        return 'zst';
    }
}
