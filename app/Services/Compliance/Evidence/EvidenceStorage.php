<?php

namespace App\Services\Compliance\Evidence;

use Illuminate\Support\Facades\DB;

class EvidenceStorage
{
    /** A stable database locator keeps databases sharing a private disk isolated. */
    public static function root(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $database = $connection->getDatabaseName();
        if ($driver === 'sqlite' && $database !== ':memory:') {
            $database = str_replace('\\', '/', realpath($database) ?: $database);
            if (PHP_OS_FAMILY === 'Windows') {
                $database = strtolower($database);
            }
        }
        $identity = [$driver, $database, $connection->getConfig('host'), $connection->getConfig('port'), $connection->getConfig('unix_socket')];

        return 'compliance-evidence/ns-'.hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
    }

    public static function owns(string $path): bool
    {
        return str_starts_with($path, self::root().'/');
    }
}
