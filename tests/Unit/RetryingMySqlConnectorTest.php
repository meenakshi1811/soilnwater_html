<?php

namespace Tests\Unit;

use App\Database\RetryingMySqlConnector;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;
use Tests\TestCase;

class RetryingMySqlConnectorTest extends TestCase
{
    private const REFUSED = 'SQLSTATE[HY000] [2002] Operation not permitted';

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        Log::spy();
    }

    public function test_it_tries_again_when_the_server_refuses_the_connection(): void
    {
        $connector = $this->connectorThatFails([self::REFUSED, self::REFUSED]);

        $this->assertInstanceOf(PDO::class, $connector->createConnection('dsn', [], []));
        $this->assertSame(3, $connector->attempts);
        Sleep::assertSleptTimes(2);
    }

    public function test_it_gives_up_after_the_last_attempt(): void
    {
        $connector = $this->connectorThatFails(array_fill(0, 10, self::REFUSED));

        try {
            $connector->createConnection('dsn', [], []);
            $this->fail('The refusal should have been thrown.');
        } catch (PDOException $e) {
            $this->assertSame(self::REFUSED, $e->getMessage());
        }

        $this->assertSame(4, $connector->attempts);
    }

    public function test_it_does_not_retry_other_errors(): void
    {
        $connector = $this->connectorThatFails(['SQLSTATE[HY000] [1049] Unknown database']);

        try {
            $connector->createConnection('dsn', [], []);
            $this->fail('The error should have been thrown.');
        } catch (PDOException) {
            $this->assertSame(1, $connector->attempts);
        }

        Sleep::assertNeverSlept();
    }

    public function test_the_app_uses_it_for_mysql(): void
    {
        $this->assertInstanceOf(RetryingMySqlConnector::class, app('db.factory')->createConnector(['driver' => 'mysql']));
    }

    /** @param list<string> $errors  thrown by the first attempts, one each */
    private function connectorThatFails(array $errors): RetryingMySqlConnector
    {
        return new class($errors) extends RetryingMySqlConnector
        {
            public int $attempts = 0;

            public function __construct(private array $errors) {}

            protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
            {
                $error = $this->errors[$this->attempts++] ?? null;

                return $error === null ? new PDO('sqlite::memory:') : throw new PDOException($error);
            }
        };
    }
}
