<?php declare(strict_types=1);

namespace LogSentryTest;

use CommonTest\AbstractHttpControllerTestCase;
use Composer\Autoload\ClassLoader;
use Laminas\ServiceManager\ServiceManager;
use LogSentry\Log\Writer\Sentry as SentryWriter;
use LogSentry\Module;
use LogSentry\Service\SentryClientFactory;
use ReflectionMethod;

class ModuleTest extends AbstractHttpControllerTestCase
{
    public function testModuleConfig(): void
    {
        $config = require dirname(__DIR__, 2) . '/config/module.config.php';
        $this->assertSame(
            SentryClientFactory::class,
            $config['service_manager']['factories'][\Sentry\ClientInterface::class]
        );
        $this->assertSame(SentryWriter::class, $config['logger']['options']['writers']['sentry']['name']);
        $this->assertSame('', $config['logsentry']['config']['logsentry_dsn']);
        $this->assertFalse($config['sentry']['disable_module']);
    }

    /**
     * The vendor of the module embeds other versions of the libraries of Omeka,
     * that must not replace them, even for the classes not loaded yet.
     */
    public function testLibrariesOfOmekaAreNotReplaced(): void
    {
        $this->getApplication();
        $moduleVendor = dirname(__DIR__, 2) . '/vendor/';
        foreach ([
            \Laminas\ServiceManager\ServiceManager::class,
            \Laminas\Stdlib\ArrayUtils::class,
            \Psr\Container\ContainerInterface::class,
        ] as $class) {
            $this->assertStringStartsNotWith($moduleVendor, $this->findClassFile($class), $class);
        }
        $this->assertTrue(class_exists(\Sentry\SentrySdk::class));
        $this->assertTrue(class_exists(\Facile\SentryModule\Module::class));
    }

    /**
     * Get the file that the first autoloader would load for a class.
     */
    protected function findClassFile(string $class): string
    {
        foreach (spl_autoload_functions() as $autoloader) {
            if (is_array($autoloader) && $autoloader[0] instanceof ClassLoader) {
                $file = $autoloader[0]->findFile($class);
                if ($file) {
                    return realpath($file);
                }
            }
        }
        return '';
    }

    public function testSentryClientIsAvailable(): void
    {
        $this->assertInstanceOf(
            \Sentry\ClientInterface::class,
            $this->getApplicationServiceLocator()->get(\Sentry\ClientInterface::class)
        );
    }

    protected function injectJavascript(array $settings, array $config = []): string
    {
        $appServices = $this->getApplicationServiceLocator();
        $cipher = $appServices->get('Omeka\Cipher');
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
        $headScript = new \Laminas\View\Helper\HeadScript();
        $headScript->setView($appServices->get('ViewRenderer'));
        $services = new ServiceManager([
            'services' => [
                'Config' => $config,
                'Omeka\Cipher' => $cipher,
                'ViewHelperManager' => new class($headScript) {
                    private $headScript;

                    public function __construct($headScript)
                    {
                        $this->headScript = $headScript;
                    }

                    public function get(string $name)
                    {
                        return $this->headScript;
                    }
                },
            ],
        ]);

        $method = new ReflectionMethod(Module::class, 'injectJavascript');
        $method->setAccessible(true);
        $method->invoke(new Module(), $services, $settingsService);

        return $headScript->toString();
    }

    public function testInjectJavascriptWithDsnFromSettings(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript(
            [
                'logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1'),
                'logsentry_environment' => 'staging',
            ],
            ['sentry' => ['javascript' => ['script' => ['src' => 'https://example.org/sentry.min.js']]]]
        );
        $this->assertStringContainsString('src="https&#x3A;&#x2F;&#x2F;example.org&#x2F;sentry.min.js"', $html);
        $this->assertStringContainsString('Sentry.init(', $html);
        $this->assertStringContainsString('"dsn":"https:\/\/public@sentry.example.org\/1"', $html);
        $this->assertStringContainsString('"environment":"staging"', $html);
    }

    public function testInjectJavascriptDsnForJavascriptOverridesMainDsn(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript([
            'logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1'),
            'logsentry_js_dsn' => $cipher->encrypt('https://public@sentry.example.org/3'),
        ]);
        $this->assertStringContainsString('sentry.example.org\/3', $html);
        $this->assertStringNotContainsString('sentry.example.org\/1', $html);
    }

    public function testInjectJavascriptWithLoaderScriptFromSettings(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript(
            [
                'logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1'),
                'logsentry_js_script_src' => 'https://js-de.sentry-cdn.com/0123456789abcdef0123456789abcdef.min.js',
            ],
            ['sentry' => ['javascript' => ['script' => ['src' => 'https://example.org/sentry.min.js']]]]
        );
        $this->assertStringContainsString('0123456789abcdef0123456789abcdef.min.js', $html);
        $this->assertStringNotContainsString('example.org&#x2F;sentry.min.js', $html);
        $this->assertStringContainsString('crossorigin="anonymous"', $html);
        $onLoad = strpos($html, 'window.sentryOnLoad = function () { Sentry.init(');
        $this->assertNotFalse($onLoad);
        $this->assertLessThan(strpos($html, 'sentry-cdn.com'), $onLoad);
    }

    public function testInjectJavascriptWithoutDsn(): void
    {
        $this->assertSame('', $this->injectJavascript([]));
    }

    public function testConfigFormDoesNotDisplayDsn(): void
    {
        $services = $this->getApplicationServiceLocator();
        $settings = $services->get('Omeka\Settings');
        $settings->set('logsentry_dsn', $services->get('Omeka\Cipher')->encrypt('https://secret@sentry.example.org/1'));
        try {
            $this->dispatch('/admin/module/configure?id=LogSentry');
            $this->assertResponseStatusCode(200);
            $this->assertQuery('#logsentry_dsn');
            $this->assertQuery('#logsentry_js_inject_script');
            $this->assertStringNotContainsString('secret@sentry', $this->getResponse()->getBody());
        } finally {
            $this->getApplicationServiceLocator()->get('Omeka\Settings')->delete('logsentry_dsn');
        }
    }

    public function testInjectJavascriptDisablesPerformanceAndReplayByDefault(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript(['logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1')]);
        $this->assertStringContainsString('"tracesSampleRate":0', $html);
        $this->assertStringContainsString('"replaysSessionSampleRate":0', $html);
        $this->assertStringContainsString('"replaysOnErrorSampleRate":0', $html);
    }

    public function testInjectJavascriptWithSampleRatesFromSettings(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript([
            'logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1'),
            'logsentry_js_traces_sample_rate' => '0.2',
            'logsentry_js_replays_on_error_sample_rate' => '1',
        ]);
        $this->assertStringContainsString('"tracesSampleRate":0.2', $html);
        $this->assertStringContainsString('"replaysSessionSampleRate":0', $html);
        $this->assertStringContainsString('"replaysOnErrorSampleRate":1', $html);
    }

    public function testInjectJavascriptWithRelease(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript(['logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1')]);
        $this->assertStringContainsString('"release":"omeka-s@' . \Omeka\Module::VERSION . '"', $html);
    }

    public function testInjectJavascriptWithSampleRate(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript([
            'logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1'),
            'logsentry_sample_rate' => '0.5',
        ]);
        $this->assertStringContainsString('"sampleRate":0.5', $html);
    }

    public function testInjectJavascriptWithFiltersFromConfigDefaults(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript(
            ['logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1')],
            ['logsentry' => ['config' => [
                'logsentry_js_ignore_errors' => ['ResizeObserver loop limit exceeded'],
                'logsentry_js_deny_urls' => ['chrome-extension://'],
            ]]]
        );
        $this->assertStringContainsString('"ignoreErrors":["ResizeObserver loop limit exceeded"]', $html);
        $this->assertStringContainsString('"denyUrls":["chrome-extension:\/\/"]', $html);
    }

    public function testInjectJavascriptFiltersMayBeEmptied(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $html = $this->injectJavascript(
            [
                'logsentry_dsn' => $cipher->encrypt('https://public@sentry.example.org/1'),
                'logsentry_js_ignore_errors' => [],
                'logsentry_js_deny_urls' => [' my-widget.js '],
            ],
            ['logsentry' => ['config' => ['logsentry_js_ignore_errors' => ['ResizeObserver loop limit exceeded']]]]
        );
        $this->assertStringNotContainsString('ignoreErrors', $html);
        $this->assertStringContainsString('"denyUrls":["my-widget.js"]', $html);
    }

    public function testInjectJavascriptWithPersonalData(): void
    {
        $cipher = $this->getApplicationServiceLocator()->get('Omeka\Cipher');
        $dsn = $cipher->encrypt('https://public@sentry.example.org/1');
        $this->assertStringNotContainsString('sendDefaultPii', $this->injectJavascript(['logsentry_dsn' => $dsn]));
        $html = $this->injectJavascript(['logsentry_dsn' => $dsn, 'logsentry_send_default_pii' => true]);
        $this->assertStringContainsString('"sendDefaultPii":true', $html);
    }
}
