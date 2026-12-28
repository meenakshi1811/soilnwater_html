<?php

namespace Tests\Unit;

use App\Database\ConnectionCheck;
use PHPUnit\Framework\TestCase;

class ConnectionCheckTest extends TestCase
{
    public function test_it_compares_the_address_in_use_with_the_local_socket(): void
    {
        $config = ['host' => '127.0.0.1', 'port' => 3306, 'database' => 'site', 'charset' => 'utf8mb4', 'username' => 'u', 'password' => 'secret'];

        $this->assertSame([
            'now (host=127.0.0.1)' => 'mysql:host=127.0.0.1;port=3306;dbname=site;charset=utf8mb4',
            'host=localhost (socket)' => 'mysql:host=localhost;dbname=site;charset=utf8mb4',
        ], (new ConnectionCheck($config))->routes());
    }

    public function test_it_counts_the_errors_in_the_log_without_their_details(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'log');
        file_put_contents($file, implode("\n", [
            '[2026-12-27 10:00:00] production.ERROR: SQLSTATE[HY000] [2002] Operation not permitted (Connection: mysql, SQL: select * from users where phone = 9999999999) {"exception"',
            '#0 /vendor/x.php(1): SQLSTATE[HY000] [2002] Operation not permitted',
            '[2026-12-28 08:55:47] production.ERROR: SQLSTATE[HY000] [2002] Operation not permitted (Connection: mysql)',
            '[2026-12-28 08:55:48] production.WARNING: Database connection refused, then accepted on attempt 2.',
            '[2026-12-28 08:55:49] production.WARNING: Something else',
            '[2026-12-28 08:55:50] production.ERROR: Undefined variable $x for someone@example.test',
        ])."\n");

        $log = ConnectionCheck::log($file);
        unlink($file);

        $refused = 'Connection refused or lost [2002] Operation not permitted';
        $this->assertSame([
            '2026-12-27' => [$refused => 1],
            '2026-12-28' => [$refused => 1, 'Refused, then accepted on attempt 2' => 1, 'Other error' => 1],
        ], $log['days']);
        $this->assertCount(3, $log['last']);
        $this->assertStringNotContainsString('999', json_encode($log));
        $this->assertStringNotContainsString('example.test', json_encode($log));
    }

    public function test_it_finds_the_hosts_log_above_the_site(): void
    {
        $home = sys_get_temp_dir().'/home-'.uniqid();
        mkdir($home.'/.logs', 0777, true);
        mkdir($home.'/domains/site/public_html', 0777, true);
        $this->assertNull(ConnectionCheck::hostLog([$home.'/domains/site/public_html']));

        file_put_contents($home.'/.logs/mysql_connection_limit.log', "refused\n");
        $this->assertSame($home.'/.logs/mysql_connection_limit.log', ConnectionCheck::hostLog(['', $home.'/domains/site/public_html']));

        unlink($home.'/.logs/mysql_connection_limit.log');
        foreach (['/domains/site/public_html', '/domains/site', '/domains', '/.logs', ''] as $folder) {
            rmdir($home.$folder);
        }
    }
}
