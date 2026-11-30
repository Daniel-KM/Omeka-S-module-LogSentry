<?php declare(strict_types=1);

namespace LogSentry\Log\Writer;

use Common\Stdlib\PsrInterpolateTrait;
use Laminas\Log\Logger;
use Laminas\Log\Writer\AbstractWriter;
use Throwable;
use Traversable;

/**
 * Send the logs to the product "Logs" of Sentry, not as issues.
 */
class SentryLogs extends AbstractWriter
{
    use PsrInterpolateTrait;

    protected function doWrite(array $event): void
    {
        $context = $event['extra'] ?? [];
        if ($context instanceof Traversable) {
            $context = iterator_to_array($context);
        } elseif (!is_array($context)) {
            $context = [];
        }

        $exception = $context['exception'] ?? null;
        if ($exception instanceof Throwable) {
            $context['exception'] = $exception->getMessage();
        }

        $attributes = ['laminas.priority' => (int) $event['priority']];
        foreach ($context as $key => $value) {
            if (is_scalar($value)) {
                $attributes['omeka.' . $key] = $value;
            }
        }

        // Without values, the sdk does not format the message with sprintf.
        $message = $this->interpolate((string) $event['message'], $context);

        $logs = \Sentry\logger();
        switch ((int) $event['priority']) {
            case Logger::DEBUG:
                $logs->debug($message, [], $attributes);
                break;
            case Logger::INFO:
            case Logger::NOTICE:
                $logs->info($message, [], $attributes);
                break;
            case Logger::WARN:
                $logs->warn($message, [], $attributes);
                break;
            case Logger::ERR:
                $logs->error($message, [], $attributes);
                break;
            default:
                $logs->fatal($message, [], $attributes);
                break;
        }
    }
}
