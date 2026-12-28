<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Opens the MySQL connection, trying again for about a second when the server refuses it.
 *
 * The live site's hosting plan may open 20 new connections a second and refuses the rest ("[2002]
 * Operation not permitted"). Pages normally reuse a connection (PDO::ATTR_PERSISTENT in
 * config/database.php), so this is only for a burst that starts many PHP processes at once. Laravel
 * does not retry that error, so each one was an HTTP 500 for a visitor or Googlebot. Any other error,
 * such as an unknown database, is handled by Laravel as before.
 */
class RetryingMySqlConnector extends MySqlConnector
{
    /** Pause before each new attempt, in milliseconds */
    private const RETRY_DELAYS = [100, 300, 600];

    private const REFUSALS = [
        '[2002] Operation not permitted',
        '[2002] Connection refused',
        '[2002] Resource temporarily unavailable',
        '[1040]', // too many connections
        '[1203]', // the user has more than max_user_connections
    ];

    /** @return \PDO */
    public function createConnection($dsn, array $config, array $options)
    {
        foreach (self::RETRY_DELAYS as $attempt => $delay) {
            try {
                $connection = parent::createConnection($dsn, $config, $options);

                if ($attempt > 0) {
                    Log::warning('Database connection refused, then accepted on attempt '.($attempt + 1).'.');
                }

                return $connection;
            } catch (Throwable $e) {
                if (! $this->wasRefused($e)) {
                    throw $e;
                }

                Sleep::for($delay)->milliseconds();
            }
        }

        return parent::createConnection($dsn, $config, $options);
    }

    private function wasRefused(Throwable $e): bool
    {
        foreach (self::REFUSALS as $refusal) {
            if (str_contains($e->getMessage(), $refusal)) {
                return true;
            }
        }

        return false;
    }
}
