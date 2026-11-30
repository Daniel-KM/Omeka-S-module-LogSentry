<?php declare(strict_types=1);

namespace LogSentry\Service;

use Laminas\ServiceManager\Factory\FactoryInterface;
use LogSentry\Sentry\ForwardedRequestFetcher;
use Psr\Container\ContainerInterface;
use Sentry\ClientBuilder;
use Sentry\ClientInterface;
use Sentry\Integration\RequestIntegration;

/**
 * Build the Sentry client from the module settings instead of the static file
 * config/local.config.php.
 *
 * The dsn is stored encrypted at rest (Common Secret element), so it is
 * decrypted here. The other options still come from the "sentry" config, so
 * advanced options (proxy, tracing, filters, hooks) remain available in
 * config/local.config.php.
 *
 * Replaces Facile\SentryModule\Service\ClientConfigFactory.
 */
class SentryClientFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null): ClientInterface
    {
        $config = $services->get('Config');
        $settings = $services->get('Omeka\Settings');
        $cipher = $services->get('Omeka\Cipher');

        // The config options (including the dsn set in config/local.config.php)
        // are the fallback: the settings only override them when filled, so
        // both the config page and the file config keep working.
        $clientOptions = array_filter(
            $config['sentry']['options'] ?? [],
            static fn ($value): bool => $value !== null
        );

        $disabled = $settings->get('logsentry_disable_module')
            || !empty($config['sentry']['disable_module']);
        $dsn = $cipher->decrypt((string) $settings->get('logsentry_dsn'));

        if ($disabled) {
            // Build a client that sends nothing.
            unset($clientOptions['dsn']);
        } elseif ($dsn !== '') {
            // The settings dsn overrides the file one.
            $clientOptions['dsn'] = $dsn;
        }
        // Else keep the dsn from config/local.config.php, if any.

        $environment = trim((string) $settings->get('logsentry_environment'));
        if ($environment !== '') {
            $clientOptions['environment'] = $environment;
        }

        $release = trim((string) $settings->get('logsentry_release'));
        $clientOptions['release'] = $release ?: ($clientOptions['release'] ?? 'omeka-s@' . \Omeka\Module::VERSION);

        // Else the deprecations of php are sent when error_reporting includes
        // them, like E_ALL.
        if (!isset($clientOptions['error_types']) && !$settings->get('logsentry_capture_deprecations')) {
            $clientOptions['error_types'] = error_reporting() & ~E_DEPRECATED & ~E_USER_DEPRECATED;
        }

        if ($settings->get('logsentry_send_default_pii')) {
            $clientOptions['send_default_pii'] = true;
        }

        if ($settings->get('logsentry_enable_logs')) {
            $clientOptions['enable_logs'] = true;
        }

        $sampleRate = $settings->get('logsentry_sample_rate');
        if (is_numeric($sampleRate)) {
            $clientOptions['sample_rate'] = max(0.0, min(1.0, (float) $sampleRate));
        }

        $tracesSampleRate = max(0.0, min(1.0, (float) $settings->get('logsentry_traces_sample_rate')));
        if ($tracesSampleRate > 0) {
            $clientOptions['traces_sample_rate'] = $tracesSampleRate;
        }

        // Without the extension Excimer, the sdk skips the profiling.
        $profilesSampleRate = max(0.0, min(1.0, (float) $settings->get('logsentry_profiles_sample_rate')));
        if ($profilesSampleRate > 0) {
            $clientOptions['profiles_sample_rate'] = $profilesSampleRate;
        }

        $ignored = $settings->get(
            'logsentry_ignore_exceptions',
            $config['logsentry']['config']['logsentry_ignore_exceptions'] ?? []
        );
        $ignored = array_filter(array_map('trim', (array) $ignored), 'strlen');
        if ($ignored) {
            $clientOptions['ignore_exceptions'] = array_values(array_unique(array_merge(
                $clientOptions['ignore_exceptions'] ?? [],
                $ignored
            )));
        }

        // Keep the integrations set as a callable in the file config as is.
        $integrations = $clientOptions['integrations'] ?? [];
        if (is_array($integrations)) {
            $hasRequestIntegration = false;
            foreach ($integrations as $integration) {
                $hasRequestIntegration = $hasRequestIntegration || $integration instanceof RequestIntegration;
            }
            if (!$hasRequestIntegration) {
                $integrations[] = new RequestIntegration(new ForwardedRequestFetcher());
            }
            $clientOptions['integrations'] = $integrations;
        }

        return ClientBuilder::create($clientOptions)->getClient();
    }
}
