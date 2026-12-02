<?php

namespace App\Enums;

enum DatabaseDriver: string
{
    case MySql = 'mysql';
    case MariaDb = 'mariadb';

    public function label(): string
    {
        return match ($this) {
            self::MySql => 'MySQL',
            self::MariaDb => 'MariaDB',
        };
    }

    public function defaultPort(): int
    {
        return 3306;
    }
}
