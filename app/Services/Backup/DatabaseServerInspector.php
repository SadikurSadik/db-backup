<?php

namespace App\Services\Backup;

use App\Models\DatabaseServer;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

class DatabaseServerInspector
{
    /**
     * Schemas that belong to the database server itself and are never offered for backup.
     *
     * @var list<string>
     */
    protected const SYSTEM_SCHEMAS = ['information_schema', 'mysql', 'performance_schema', 'sys'];

    /**
     * List the databases the server's user can see, excluding system schemas.
     *
     * @return list<string>
     */
    public function databases(DatabaseServer $server): array
    {
        $rows = $this->connect($server)->select('SHOW DATABASES');

        return collect($rows)
            ->map(fn (object $row): string => (string) array_values((array) $row)[0])
            ->reject(fn (string $name): bool => in_array(strtolower($name), self::SYSTEM_SCHEMAS, true))
            ->sort()
            ->values()
            ->all();
    }

    protected function connect(DatabaseServer $server): Connection
    {
        return DB::build([
            'driver' => $server->driver->value,
            'host' => $server->host,
            'port' => $server->port,
            'username' => $server->username,
            'password' => (string) $server->password,
            'database' => null,
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'options' => [\PDO::ATTR_TIMEOUT => 5],
        ]);
    }
}
