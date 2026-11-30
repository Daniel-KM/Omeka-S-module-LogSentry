<?php declare(strict_types=1);

namespace LogSentryTest\Service;

use CommonTest\AbstractHttpControllerTestCase;
use Laminas\ServiceManager\ServiceManager;
use LogSentry\Service\SentryClientFactory;
use Sentry\ClientInterface;

/**
 * The config is built here, so the file config/local.config.php of the
 * installation, that may set a real dsn, is not used.
 */
class SentryClientFactoryTest extends AbstractHttpControllerTestCase
{
    protected bool $requiresLogin = false;

    protected function createClient(array $settings, array $config = []): ClientInterface
    {
        $settingsService = new class($settings) {
            private array $values;

            public function __construct(array $values)
            {
                $this->values = $values;
            }

            public function get(string $name, $default = null)
            {
                return $this->values[$name] ?? $default;
            }
        };

        $services = new ServiceManager([
            'services' => [
                'Config' => $config,
                'Omeka\Settings' => $settingsService,
                'Omeka\Cipher' => $this->getApplicationServiceLocator()->get('Omeka\Cipher'),
            ],
        ]);

        return (new SentryClientFactory())($services, ClientInterface::class);
    }

    protected function encrypt(string $value): string
    {
        return $this->getApplicationServiceLocator()->get('Omeka\Cipher')->encrypt($value);
    }

    public function testDsnFromSettingsIsDecrypted(): void
    {
        $client = $this->createClient(['logsentry_dsn' => $this->encrypt('https://public@sentry.example.org/1')]);
        $this->assertSame('https://public@sentry.example.org/1', (string) $client->getOptions()->getDsn());
    }

    public function testDsnFromSettingsOverridesConfig(): void
    {
        $client = $this->createClient(
            ['logsentry_dsn' => $this->encrypt('https://public@sentry.example.org/1')],
            ['sentry' => ['options' => ['dsn' => 'https://public@sentry.example.org/2']]]
        );
        $this->assertSame('https://public@sentry.example.org/1', (string) $client->getOptions()->getDsn());
    }

    public function testDsnFromConfigIsFallback(): void
    {
        $client = $this->createClient([], ['sentry' => ['options' => ['dsn' => 'https://public@sentry.example.org/2']]]);
        $this->assertSame('https://public@sentry.example.org/2', (string) $client->getOptions()->getDsn());
    }

    public function testNoDsn(): void
    {
        $this->assertNull($this->createClient([])->getOptions()->getDsn());
    }

    public function testDisabledBySettingsRemovesDsn(): void
    {
        $client = $this->createClient(
            [
                'logsentry_dsn' => $this->encrypt('https://public@sentry.example.org/1'),
                'logsentry_disable_module' => true,
            ],
            ['sentry' => ['options' => ['dsn' => 'https://public@sentry.example.org/2']]]
        );
        $this->assertNull($client->getOptions()->getDsn());
    }

    public function testDisabledByConfigRemovesDsn(): void
    {
        $client = $this->createClient(
            ['logsentry_dsn' => $this->encrypt('https://public@sentry.example.org/1')],
            ['sentry' => ['disable_module' => true]]
        );
        $this->assertNull($client->getOptions()->getDsn());
    }

    public function testEnvironmentFromSettingsOverridesConfig(): void
    {
        $client = $this->createClient(
            ['logsentry_environment' => ' staging '],
            ['sentry' => ['options' => ['environment' => 'production']]]
        );
        $this->assertSame('staging', $client->getOptions()->getEnvironment());
    }

    public function testEnvironmentFromConfigIsFallback(): void
    {
        $client = $this->createClient(
            ['logsentry_environment' => ''],
            ['sentry' => ['options' => ['environment' => 'production', 'release' => null]]]
        );
        $this->assertSame('production', $client->getOptions()->getEnvironment());
    }

    public function testIgnoredExceptionsFromConfigDefault(): void
    {
        $client = $this->createClient([], [
            'logsentry' => ['config' => ['logsentry_ignore_exceptions' => [\Omeka\Api\Exception\NotFoundException::class]]],
        ]);
        $this->assertSame([\Omeka\Api\Exception\NotFoundException::class], $client->getOptions()->getIgnoreExceptions());
    }

    public function testIgnoredExceptionsFromSettingsAreMergedWithConfig(): void
    {
        $client = $this->createClient(
            ['logsentry_ignore_exceptions' => [' Omeka\Mvc\Exception\NotFoundException ', '']],
            ['sentry' => ['options' => ['ignore_exceptions' => [\RuntimeException::class]]]]
        );
        $this->assertSame(
            [\RuntimeException::class, \Omeka\Mvc\Exception\NotFoundException::class],
            $client->getOptions()->getIgnoreExceptions()
        );
    }

    public function testIgnoredExceptionsMayBeEmptied(): void
    {
        $client = $this->createClient(['logsentry_ignore_exceptions' => []], [
            'logsentry' => ['config' => ['logsentry_ignore_exceptions' => [\Omeka\Api\Exception\NotFoundException::class]]],
        ]);
        $this->assertSame([], $client->getOptions()->getIgnoreExceptions());
    }

    public function testTracesAreDisabledByDefault(): void
    {
        $this->assertNull($this->createClient([])->getOptions()->getTracesSampleRate());
    }

    public function testTracesSampleRateFromSettingsIsBounded(): void
    {
        $client = $this->createClient(['logsentry_traces_sample_rate' => '0.25']);
        $this->assertSame(0.25, $client->getOptions()->getTracesSampleRate());
        $client = $this->createClient(['logsentry_traces_sample_rate' => '3']);
        $this->assertSame(1.0, $client->getOptions()->getTracesSampleRate());
    }

    public function testRequestIntegrationUsesForwardedHeaders(): void
    {
        $integrations = $this->createClient([])->getOptions()->getIntegrations();
        $this->assertCount(1, $integrations);
        $this->assertInstanceOf(\Sentry\Integration\RequestIntegration::class, $integrations[0]);
    }

    public function testRequestIntegrationFromConfigIsKept(): void
    {
        $integration = new \Sentry\Integration\RequestIntegration();
        $client = $this->createClient([], ['sentry' => ['options' => ['integrations' => [$integration]]]]);
        $this->assertSame([$integration], $client->getOptions()->getIntegrations());
    }

    public function testReleaseIsOmekaVersionByDefault(): void
    {
        $this->assertSame('omeka-s@' . \Omeka\Module::VERSION, $this->createClient([])->getOptions()->getRelease());
    }

    public function testReleaseFromSettingsOverridesConfig(): void
    {
        $client = $this->createClient(['logsentry_release' => 'site@2'], ['sentry' => ['options' => ['release' => 'site@1']]]);
        $this->assertSame('site@2', $client->getOptions()->getRelease());
        $client = $this->createClient([], ['sentry' => ['options' => ['release' => 'site@1']]]);
        $this->assertSame('site@1', $client->getOptions()->getRelease());
    }

    public function testSampleRateFromSettings(): void
    {
        $this->assertSame(1.0, $this->createClient([])->getOptions()->getSampleRate());
        $this->assertSame(0.5, $this->createClient(['logsentry_sample_rate' => '0.5'])->getOptions()->getSampleRate());
    }

    public function testProfilesSampleRateFromSettings(): void
    {
        $this->assertNull($this->createClient([])->getOptions()->getProfilesSampleRate());
        $client = $this->createClient(['logsentry_traces_sample_rate' => '0.1', 'logsentry_profiles_sample_rate' => '0.5']);
        $this->assertSame(0.5, $client->getOptions()->getProfilesSampleRate());
    }

    public function testPersonalDataAreNotSentByDefault(): void
    {
        $this->assertFalse($this->createClient([])->getOptions()->shouldSendDefaultPii());
        $this->assertTrue($this->createClient(['logsentry_send_default_pii' => true])->getOptions()->shouldSendDefaultPii());
    }

    public function testLogsAreDisabledByDefault(): void
    {
        $this->assertFalse($this->createClient([])->getOptions()->getEnableLogs());
        $this->assertTrue($this->createClient(['logsentry_enable_logs' => true])->getOptions()->getEnableLogs());
    }

    public function testDeprecationsAreNotCapturedByDefault(): void
    {
        $errorTypes = $this->createClient([])->getOptions()->getErrorTypes();
        $this->assertSame(0, $errorTypes & (E_DEPRECATED | E_USER_DEPRECATED));
        $this->assertSame(E_WARNING, $errorTypes & E_WARNING);
    }

    public function testDeprecationsMayBeCaptured(): void
    {
        $client = $this->createClient(['logsentry_capture_deprecations' => true]);
        $this->assertSame(error_reporting(), $client->getOptions()->getErrorTypes());
        $client = $this->createClient([], ['sentry' => ['options' => ['error_types' => E_ERROR]]]);
        $this->assertSame(E_ERROR, $client->getOptions()->getErrorTypes());
    }
}
