<?php declare(strict_types=1);

namespace LogSentry\Mvc;

use Laminas\EventManager\AbstractListenerAggregate;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Http\PhpEnvironment\Request;
use Laminas\Http\PhpEnvironment\Response;
use Laminas\Mvc\MvcEvent;
use Sentry\SentrySdk;
use Sentry\Tracing\Transaction;
use Sentry\Tracing\TransactionSource;

/**
 * Measure each http request as a Sentry transaction (performance monitoring).
 */
class TracingListener extends AbstractListenerAggregate
{
    protected ?Transaction $transaction = null;

    public function attach(EventManagerInterface $events, $priority = 1): void
    {
        // After the router, so the matched route names the transaction.
        $this->listeners[] = $events->attach(MvcEvent::EVENT_ROUTE, [$this, 'start'], -10000);
        $this->listeners[] = $events->attach(MvcEvent::EVENT_FINISH, [$this, 'finish'], -10000);
    }

    public function start(MvcEvent $event): void
    {
        $request = $event->getRequest();
        if (!$request instanceof Request) {
            return;
        }

        $headers = $request->getHeaders();
        // Continue the trace started by the browser sdk, if any.
        $context = \Sentry\continueTrace(
            $headers->has('sentry-trace') ? $headers->get('sentry-trace')->getFieldValue() : '',
            $headers->has('baggage') ? $headers->get('baggage')->getFieldValue() : ''
        );
        $routeMatch = $event->getRouteMatch();
        $context
            ->setName($request->getMethod() . ' ' . ($routeMatch
                ? $routeMatch->getMatchedRouteName()
                : $request->getUri()->getPath()))
            ->setSource($routeMatch ? TransactionSource::route() : TransactionSource::url())
            ->setOp('http.server');

        $this->transaction = \Sentry\startTransaction($context);
        SentrySdk::getCurrentHub()->setSpan($this->transaction);
    }

    public function finish(MvcEvent $event): void
    {
        if (!$this->transaction) {
            return;
        }
        $response = $event->getResponse();
        if ($response instanceof Response) {
            $this->transaction->setHttpStatus($response->getStatusCode());
        }
        $this->transaction->finish();
        $this->transaction = null;
    }
}
