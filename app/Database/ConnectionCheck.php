<?php

namespace App\Database;

use PDO;
use PDOException;

/**
 * Looks for the reason the host refuses database connections (php artisan db:connection-check).
 * It only connects and reads: nothing is changed, and the user name and password are never shown.
 */
final class ConnectionCheck
{
    /** The end of the log that is read, at most */
    private const LOG_BYTES = 30_000_000;

    /** @param  array<string, mixed>  $config  The database connection's settings */
    public function __construct(private readonly array $config) {}

    /** @return array<string, string> name => DSN: the address in use now, and the same server by its local socket */
    public function routes(): array
    {
        $name = 'dbname='.$this->config['database'].';charset='.($this->config['charset'] ?? 'utf8mb4');
        $current = filled($this->config['unix_socket'] ?? null)
            ? 'unix_socket='.$this->config['unix_socket']
            : 'host='.$this->config['host'].';port='.($this->config['port'] ?? 3306);

        return array_unique([
            'now ('.strtok($current, ';').')' => 'mysql:'.$current.';'.$name,
            'host=localhost (socket)' => 'mysql:host=localhost;'.$name,
        ]);
    }

    /** Opens one connection: "ok (12 ms)" or the reason it failed. (Not many: they count towards the host's limit) */
    public function try(string $dsn): string
    {
        $start = hrtime(true);
        try {
            $this->connect($dsn);

            return 'ok ('.round((hrtime(true) - $start) / 1e6).' ms)';
        } catch (PDOException $e) {
            return self::reason($e->getMessage());
        }
    }

    /**
     * Hostinger's own list of connections it refused because of its limit, in the account's .logs folder
     *
     * @param  list<string>  $folders  folders to look in, for example the home folder
     */
    public static function hostLog(array $folders): ?string
    {
        foreach ($folders as $folder) {
            for ($up = 0; $up < 6 && $folder !== '' && $folder !== dirname($folder); $up++, $folder = dirname($folder)) {
                $file = $folder.'/.logs/mysql_connection_limit.log';
                if (@is_readable($file)) {
                    return $file;
                }
            }
        }

        return null;
    }

    /** @return array<string, string> The server's limits and counters that concern connections */
    public function limits(string $dsn): array
    {
        $connection = $this->connect($dsn);
        $values = [];
        foreach ([
            "SHOW VARIABLES WHERE Variable_name IN ('version', 'max_connections', 'max_user_connections', 'wait_timeout', 'max_connect_errors')",
            "SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected', 'Max_used_connections', 'Aborted_connects', 'Connection_errors_max_connections')",
        ] as $sql) {
            try {
                foreach ($connection->query($sql) as $row) {
                    $values[$row[0]] = (string) $row[1];
                }
            } catch (PDOException) {
                // (not every host lets an account read these)
            }
        }
        try {
            $values['Our open connections now'] = (string) count($connection->query('SHOW PROCESSLIST')->fetchAll());
        } catch (PDOException) {
        }

        return $values;
    }

    /**
     * Counts the log's errors by kind and day, newest day last. Only the kind of error is kept: the
     * details can hold visitors' data.
     *
     * @return array{days: array<string, array<string, int>>, last: list<string>}
     */
    public static function log(string $file): array
    {
        $days = [];
        $last = [];
        $handle = is_file($file) ? fopen($file, 'rb') : false;
        if ($handle) {
            fseek($handle, max(0, filesize($file) - self::LOG_BYTES));
            while (($line = fgets($handle, 4096)) !== false) {
                if (! preg_match('/^\[(\d{4}-\d\d-\d\d)[ T](\d\d:\d\d:\d\d)[^\]]*\] \w+\.(ERROR|CRITICAL|EMERGENCY|ALERT|WARNING): (.*)/', $line, $m)) {
                    continue;
                }
                $kind = self::reason($m[4]);
                if ($m[3] === 'WARNING' && ! str_starts_with($kind, 'Refused, then')) {
                    continue;
                }
                $days[$m[1]][$kind] = ($days[$m[1]][$kind] ?? 0) + 1;
                if (str_contains($kind, 'efused')) {
                    $last[] = $m[1].' '.$m[2].'  '.$kind;
                }
            }
            fclose($handle);
        }
        ksort($days);

        return ['days' => array_slice($days, -7, null, true), 'last' => array_slice($last, -15)];
    }

    /** A short name for an error message, without anything from the site's data */
    public static function reason(string $message): string
    {
        return match (true) {
            (bool) preg_match('/connection refused, then accepted on attempt (\d)/', $message, $m) => "Refused, then accepted on attempt {$m[1]}",
            (bool) preg_match('/\[(2002|1040|1203|1226|2006|2013)\]? ?(Operation not permitted|Connection refused|Resource temporarily unavailable|No such file or directory)?/', $message, $m) => "Connection refused or lost [{$m[1]}]".(isset($m[2]) ? ' '.$m[2] : ''),
            (bool) preg_match('/SQLSTATE\[\w+\](?: \[(\d+)\])?/', $message, $m) => 'Database error '.$m[0],
            str_contains($message, 'Maximum execution time') => 'Took too long (maximum execution time)',
            str_contains($message, 'Allowed memory size') => 'Out of memory',
            default => 'Other error',
        };
    }

    private function connect(string $dsn): PDO
    {
        return new PDO($dsn, $this->config['username'] ?? null, $this->config['password'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }
}
