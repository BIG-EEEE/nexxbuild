<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Str;

/**
 * The MySQL connector with patience: on shared hosting the server can
 * refuse new connections for a few seconds ("Too many connections",
 * error 1040) because of other accounts' traffic. Instead of failing the
 * request with a 500, wait and try again a few times (about 3 s in all).
 * Any other connection error is thrown straight away.
 */
class RetryingMySqlConnector extends MySqlConnector
{
    private const ATTEMPTS = 5;

    public function createConnection($dsn, array $config, array $options)
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (\Throwable $e) {
                if ($attempt >= self::ATTEMPTS || ! self::isBusy($e)) {
                    throw $e;
                }

                usleep(300_000 * $attempt);
            }
        }
    }

    public static function isBusy(\Throwable $e): bool
    {
        return Str::contains($e->getMessage(), ['Too many connections', '[1040]', 'Resource temporarily unavailable']);
    }
}
