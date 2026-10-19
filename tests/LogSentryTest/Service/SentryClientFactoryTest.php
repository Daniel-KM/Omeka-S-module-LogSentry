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
}
