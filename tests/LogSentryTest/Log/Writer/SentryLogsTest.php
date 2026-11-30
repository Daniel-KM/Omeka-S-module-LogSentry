<?php declare(strict_types=1);

namespace LogSentryTest\Log\Writer;

use Laminas\Log\Logger;
use LogSentry\Log\Writer\SentryLogs;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sentry\ClientBuilder;
use Sentry\Logs\Log;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\HubInterface;

/**
 * The logs are caught by the hook "before_send_log" of a client without dsn,
 * so nothing is sent.
 */
class SentryLogsTest extends TestCase
{
    /**
     * @var Log[]
     */
    protected array $logs = [];

    protected ?HubInterface $previousHub = null;

    protected function setUp(): void
    {
        $this->logs = [];
        $this->previousHub = SentrySdk::getCurrentHub();
        SentrySdk::setCurrentHub(new Hub(ClientBuilder::create([
            'enable_logs' => true,
            'before_send_log' => function (Log $log): ?Log {
                $this->logs[] = $log;
                return null;
            },
        ])->getClient()));
    }

    protected function tearDown(): void
    {
        SentrySdk::setCurrentHub($this->previousHub);
    }

    protected function write(string $message, array $extra, int $priority): void
    {
        (new SentryLogs())->write([
            'timestamp' => new \DateTime(),
            'priority' => $priority,
            'priorityName' => 'WARN',
            'message' => $message,
            'extra' => $extra,
        ]);
        \Sentry\logger()->flush();
    }

    public function testMessageIsInterpolatedWithItsLevel(): void
    {
        $this->write('Item #{item_id}: 100% of {exception}', [
            'item_id' => 42,
            'exception' => new RuntimeException('a failure'),
        ], Logger::WARN);
        $this->assertCount(1, $this->logs);
        $this->assertSame('Item #42: 100% of a failure', $this->logs[0]->getBody());
        $this->assertSame('warn', (string) $this->logs[0]->getLevel());
        $this->assertSame(42, $this->logs[0]->attributes()->get('omeka.item_id')->getValue());
    }

    public function testNoticeIsSentAsInfo(): void
    {
        $this->write('Done.', [], Logger::NOTICE);
        $this->assertSame('info', (string) $this->logs[0]->getLevel());
    }
}
