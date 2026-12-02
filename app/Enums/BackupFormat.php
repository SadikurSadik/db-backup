<?php

namespace App\Enums;

enum BackupFormat: string
{
    case Sql = 'sql';
    case SqlGz = 'sql.gz';
    case SqlZst = 'sql.zst';

    public function label(): string
    {
        return match ($this) {
            self::Sql => 'Plain SQL (.sql)',
            self::SqlGz => 'Gzip compressed (.sql.gz)',
            self::SqlZst => 'Zstandard compressed (.sql.zst)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Sql => 'Largest file, opens in any text editor.',
            self::SqlGz => 'Around 5–10× smaller. Works everywhere. Recommended.',
            self::SqlZst => 'Smallest and fastest. Needs zstd to restore.',
        };
    }

    public function extension(): string
    {
        return $this->value;
    }

    /**
     * The command that checks a finished file is not corrupted, or null when none applies.
     *
     * @return list<string>|null
     */
    public function integrityCommand(string $path): ?array
    {
        return match ($this) {
            self::Sql => null,
            self::SqlGz => ['gzip', '-t', $path],
            self::SqlZst => ['zstd', '-t', '-q', $path],
        };
    }
}
