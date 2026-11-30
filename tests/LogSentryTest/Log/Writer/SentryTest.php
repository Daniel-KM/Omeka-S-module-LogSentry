<?php declare(strict_types=1);

namespace LogSentryTest\Log\Writer;

use ArrayIterator;
use Laminas\Log\Exception\InvalidArgumentException;
use Laminas\Log\Logger;
use LogSentry\Log\Writer\Sentry as SentryWriter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\Severity;
use Sentry\State\Hub;

/**
 * The events are caught by the hook "before_send" of a client without dsn, so
 * nothing is sent.
 */
class SentryTest extends TestCase
{
    /**
     * @var Event[]
     */
    protected array $events = [];

    /**
     * @var EventHint[]
     */
    protected array $hints = [];

    protected function createWriter(): SentryWriter
    {
        $this->events = [];
        $this->hints = [];
        $client = ClientBuilder::create([
            'before_send' => function (Event $event, ?EventHint $hint): ?Event {
                $this->events[] = $event;
                $this->hints[] = $hint;
                return null;
            },
        ])->getClient();
        return new SentryWriter(['hub' => new Hub($client)]);
    }

    protected function write(SentryWriter $writer, string $message, iterable $extra = [], int $priority = Logger::ERR): Event
    {
        $writer->write([
            'timestamp' => new \DateTime(),
            'priority' => $priority,
            'priorityName' => 'ERR',
            'message' => $message,
            'extra' => $extra,
        ]);
        $this->assertCount(1, $this->events);
        return $this->events[0];
    }

    public function testMessageWithPlaceholdersIsInterpolated(): void
    {
        $event = $this->write($this->createWriter(), 'Item #{item_id} of {job} not indexed.', [
            'item_id' => 42,
            'job' => 'reindex',
        ]);
        $this->assertSame('Item #{item_id} of {job} not indexed.', $event->getMessage());
        $this->assertSame(['42', 'reindex'], $event->getMessageParams());
        $this->assertSame('Item #42 of reindex not indexed.', $event->getMessageFormatted());
    }

    public function testMessageWithoutPlaceholderIsSentAsIs(): void
    {
        $event = $this->write($this->createWriter(), 'Plain message.', ['key' => 'value']);
        $this->assertSame('Plain message.', $event->getMessage());
        $this->assertSame([], $event->getMessageParams());
        $this->assertNull($event->getMessageFormatted());
    }

    public function testMissingPlaceholderIsKept(): void
    {
        $event = $this->write($this->createWriter(), 'Value {known} and {unknown}.', ['known' => 'a']);
        $this->assertSame(['a'], $event->getMessageParams());
        $this->assertSame('Value a and {unknown}.', $event->getMessageFormatted());
    }

    public function testContextIsSetAsExtra(): void
    {
        $event = $this->write($this->createWriter(), 'Message {key}.', ['key' => 'value'], Logger::CRIT);
        $extra = $event->getExtra();
        $this->assertSame('value', $extra['key']);
        $this->assertSame(Logger::CRIT, $extra['laminas.priority']);
    }

    public function testTraversableContext(): void
    {
        $event = $this->write($this->createWriter(), 'Message {key}.', new ArrayIterator(['key' => 'value']));
        $this->assertSame('Message value.', $event->getMessageFormatted());
    }

    public function testExceptionIsSentAsHintAndPlaceholder(): void
    {
        $exception = new RuntimeException('timeout');
        $event = $this->write($this->createWriter(), 'Indexing failed: {exception}', ['exception' => $exception]);
        $this->assertSame('Indexing failed: timeout', $event->getMessageFormatted());
        $this->assertSame($exception, $this->hints[0]->exception);
        $this->assertArrayNotHasKey('exception', $event->getExtra());
        $this->assertNotEmpty($event->getExceptions());
    }

    /**
     * @dataProvider severityProvider
     */
    public function testSeverity(int $priority, string $severity): void
    {
        $event = $this->write($this->createWriter(), 'Message.', [], $priority);
        $this->assertEquals(new Severity($severity), $event->getLevel());
    }

    public function severityProvider(): array
    {
        return [
            [Logger::EMERG, Severity::FATAL],
            [Logger::ALERT, Severity::FATAL],
            [Logger::CRIT, Severity::FATAL],
            [Logger::ERR, Severity::ERROR],
            [Logger::WARN, Severity::WARNING],
            [Logger::NOTICE, Severity::INFO],
            [Logger::INFO, Severity::INFO],
            [Logger::DEBUG, Severity::DEBUG],
        ];
    }

    public function testInvalidHubThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SentryWriter(['hub' => new \stdClass()]);
    }

    protected function createWriterIgnoring(array $ignored): SentryWriter
    {
        $this->events = [];
        $client = ClientBuilder::create([
            'ignore_exceptions' => $ignored,
            'before_send' => function (Event $event): ?Event {
                $this->events[] = $event;
                return null;
            },
        ])->getClient();
        return new SentryWriter(['hub' => new Hub($client)]);
    }

    protected function writeError(SentryWriter $writer, string $message, iterable $extra = []): void
    {
        $writer->write([
            'timestamp' => new \DateTime(),
            'priority' => Logger::ERR,
            'priorityName' => 'ERR',
            'message' => $message,
            'extra' => $extra,
        ]);
    }

    public function testExceptionLoggedAsStringIsIgnored(): void
    {
        $writer = $this->createWriterIgnoring([\Omeka\Api\Exception\BadRequestException::class]);
        $this->writeError($writer, (string) new \Omeka\Api\Exception\NotFoundException('Not found.'));
        $this->assertCount(0, $this->events);
    }

    public function testExceptionInContextIsIgnored(): void
    {
        $writer = $this->createWriterIgnoring([RuntimeException::class]);
        $this->writeError($writer, 'Failure: {exception}', ['exception' => new RuntimeException('Oops.')]);
        $this->assertCount(0, $this->events);
    }

    public function testOtherExceptionIsNotIgnored(): void
    {
        $writer = $this->createWriterIgnoring([\Omeka\Api\Exception\NotFoundException::class]);
        $this->writeError($writer, (string) new RuntimeException('Oops.'));
        $this->writeError($writer, 'Note: a plain message with a colon.');
        $this->assertCount(2, $this->events);
    }
}
