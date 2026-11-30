<?php declare(strict_types=1);

namespace LogSentryTest\Mvc;

use Laminas\EventManager\EventManager;
use Laminas\Http\PhpEnvironment\Request;
use Laminas\Http\PhpEnvironment\Response;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\RouteMatch;
use LogSentry\Mvc\TracingListener;
use PHPUnit\Framework\TestCase;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\HubInterface;

/**
 * The transactions are caught by the hook "before_send_transaction" of a
 * client without dsn, so nothing is sent.
 */
class TracingListenerTest extends TestCase
{
    /**
     * @var Event[]
     */
    protected array $transactions = [];

    protected ?HubInterface $previousHub = null;

    protected function setUp(): void
    {
        $this->transactions = [];
        $this->previousHub = SentrySdk::getCurrentHub();
        SentrySdk::setCurrentHub(new Hub(ClientBuilder::create([
            'traces_sample_rate' => 1.0,
            'before_send_transaction' => function (Event $event): ?Event {
                $this->transactions[] = $event;
                return null;
            },
        ])->getClient()));
    }

    protected function tearDown(): void
    {
        SentrySdk::setCurrentHub($this->previousHub);
    }

    public function testRequestIsMeasuredAsTransaction(): void
    {
        $events = new EventManager();
        (new TracingListener())->attach($events);

        $request = new Request();
        $request->setMethod('GET');
        $response = new Response();
        $response->setStatusCode(404);
        $routeMatch = new RouteMatch([]);
        $routeMatch->setMatchedRouteName('site/resource-id');
        $event = new MvcEvent();
        $event->setRequest($request);
        $event->setResponse($response);
        $event->setRouteMatch($routeMatch);

        $event->setName(MvcEvent::EVENT_ROUTE);
        $events->triggerEvent($event);
        $event->setName(MvcEvent::EVENT_FINISH);
        $events->triggerEvent($event);

        $this->assertCount(1, $this->transactions);
        $this->assertSame('GET site/resource-id', $this->transactions[0]->getTransaction());
        $this->assertSame('http.server', $this->transactions[0]->getContexts()['trace']['op']);
    }

    public function testNothingIsSentWithoutStart(): void
    {
        $events = new EventManager();
        (new TracingListener())->attach($events);
        $events->triggerEvent(new MvcEvent(MvcEvent::EVENT_FINISH));
        $this->assertCount(0, $this->transactions);
    }
}
