<?php declare(strict_types=1);

namespace LogSentry\Log\Writer;

use Common\Stdlib\PsrInterpolateTrait;
use Laminas\Log\Exception\InvalidArgumentException;
use Laminas\Log\Logger;
use Laminas\Log\Writer\AbstractWriter;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\SentrySdk;
use Sentry\Severity;
use Sentry\State\HubInterface;
use Sentry\State\Scope;
use Throwable;
use Traversable;

/**
 * Send the logs to Sentry, with the PSR-3 placeholders of the message.
 *
 * Adapted from the writer of facile-it/sentry-module, that sends the message as
 * is and ignores any formatter, so the placeholders of the logs of Omeka were
 * displayed in Sentry without their values. Here, the message is sent as a
 * template with its parameters and its interpolated value, so Sentry displays
 * the message with the values and still groups the events by template.
 */
class Sentry extends AbstractWriter
{
    use PsrInterpolateTrait;

    /**
     * @var HubInterface|null
     */
    protected $hub;

    /**
     * @param array|Traversable|null $options The option "hub" may be set,
     *   else the current hub of the Sentry sdk is used.
     */
    public function __construct($options = null)
    {
        parent::__construct($options);

        if ($options instanceof Traversable) {
            $options = iterator_to_array($options);
        }

        $hub = $options['hub'] ?? null;
        if ($hub !== null && !$hub instanceof HubInterface) {
            throw new InvalidArgumentException('Invalid Sentry Hub'); // @translate
        }
        $this->hub = $hub;
    }

    protected function doWrite(array $event): void
    {
        $hub = $this->hub ?: SentrySdk::getCurrentHub();

        $context = $event['extra'] ?? [];
        if ($context instanceof Traversable) {
            $context = iterator_to_array($context);
        } elseif (!is_array($context)) {
            $context = [];
        }

        $hints = [];
        $exception = $context['exception'] ?? null;
        if ($exception instanceof Throwable) {
            $hints['exception'] = $exception;
            unset($context['exception']);
        }
        $hints['extra'] = $context;

        $message = (string) $event['message'];
        if ($this->isIgnoredException($hub, $message, $exception instanceof Throwable ? $exception : null)) {
            return;
        }

        $level = $this->getSeverityFromLevel((int) $event['priority']);

        $hub->withScope(function (Scope $scope) use ($hub, $event, $context, $hints, $message, $level, $exception): void {
            $scope->setExtra('laminas.priority', $event['priority']);
            foreach ($context as $key => $value) {
                $scope->setExtra((string) $key, $value);
            }

            // The exception is not a value to display in the message, but its
            // own message may be used as a placeholder.
            $values = $context;
            if ($exception instanceof Throwable) {
                $values['exception'] = $exception->getMessage();
            }

            $sentryEvent = Event::createEvent();
            $params = $this->messageParams($message, $values);
            if ($params) {
                $sentryEvent->setMessage($message, $params, $this->interpolate($message, $values));
            } else {
                $sentryEvent->setMessage($message);
            }
            $sentryEvent->setLevel($level);

            $hub->captureEvent($sentryEvent, EventHint::fromArray($hints));
        });
    }

    /**
     * Get the values of the placeholders of the message, in their order.
     *
     * @return string[]
     */
    protected function messageParams(string $message, array $values): array
    {
        if (strpos($message, '{') === false
            || !preg_match_all('~\{([A-Za-z0-9_.]+)\}~', $message, $matches)
        ) {
            return [];
        }
        $params = [];
        foreach ($matches[1] as $key) {
            if (array_key_exists($key, $values)) {
                $params[] = $this->interpolate('{' . $key . '}', [$key => $values[$key]]);
            }
        }
        return $params;
    }

    /**
     * Check if the exception, or the exception logged as a string, is ignored.
     *
     * Omeka logs most exceptions as a string ("Class: message in file:line"),
     * so the client option "ignore_exceptions" cannot skip them.
     */
    protected function isIgnoredException(HubInterface $hub, string $message, ?Throwable $exception): bool
    {
        $client = $hub->getClient();
        $ignored = $client ? $client->getOptions()->getIgnoreExceptions() : [];
        if (!$ignored) {
            return false;
        }

        if ($exception) {
            $class = get_class($exception);
        } elseif (preg_match('~^\\\\?([A-Za-z_]\\w*(?:\\\\[A-Za-z_]\\w*)*): ~', $message, $matches)) {
            $class = $matches[1];
        } else {
            return false;
        }

        foreach ($ignored as $ignoredClass) {
            if (is_a($class, $ignoredClass, true)) {
                return true;
            }
        }
        return false;
    }

    protected function getSeverityFromLevel(int $level): Severity
    {
        switch ($level) {
            case Logger::DEBUG:
                return Severity::debug();
            case Logger::WARN:
                return Severity::warning();
            case Logger::ERR:
                return Severity::error();
            case Logger::CRIT:
            case Logger::ALERT:
            case Logger::EMERG:
                return Severity::fatal();
            default:
                return Severity::info();
        }
    }
}
