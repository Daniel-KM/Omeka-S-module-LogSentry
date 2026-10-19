<?php declare(strict_types=1);

/*
 * Copyright Daniel Berthereau, 2017-2023
 *
 * This software is governed by the CeCILL license under French law and abiding
 * by the rules of distribution of free software.  You can use, modify and/ or
 * redistribute the software under the terms of the CeCILL license as circulated
 * by CEA, CNRS and INRIA at the following URL "http://www.cecill.info".
 *
 * As a counterpart to the access to the source code and rights to copy, modify
 * and redistribute granted by the license, users are provided only with a
 * limited warranty and the software's author, the holder of the economic
 * rights, and the successive licensors have only limited liability.
 *
 * In this respect, the user's attention is drawn to the risks associated with
 * loading, using, modifying and/or developing or reproducing the software by
 * the user in light of its specific status of free software, that may mean that
 * it is complicated to manipulate, and that also therefore means that it is
 * reserved for developers and experienced professionals having in-depth
 * computer knowledge. Users are therefore encouraged to load and test the
 * software's suitability as regards their requirements in conditions enabling
 * the security of their systems and/or data to be ensured and, more generally,
 * to use and operate it in the same conditions as regards security.
 *
 * The fact that you are presently reading this means that you have had
 * knowledge of the CeCILL license and that you accept its terms.
 */

namespace LogSentry;

// Common may be installed but not registered in autoloader, in particular
// during upgrade. So dynamically register all classes of the module.
if (!defined('COMMON_PSR4_FALLBACK')) {
    foreach ([
        OMEKA_PATH . '/modules/Common/src',
        OMEKA_PATH . '/composer-addons/modules/Common/src',
        dirname(__DIR__) . '/Common/src',
    ] as $commonSrc) {
        if (file_exists($commonSrc . '/TraitModule.php')) {
            define('COMMON_PSR4_FALLBACK', $commonSrc);
            spl_autoload_register(static function ($class): void {
                if (str_starts_with($class, 'Common\\')) {
                    $file = COMMON_PSR4_FALLBACK . '/' . strtr(substr($class, 7), '\\', '/') . '.php';
                    if (file_exists($file)) {
                        require_once $file;
                    }
                }
            });
            break;
        }
    }
}

use Common\TraitModule;
use Laminas\ModuleManager\ModuleManager;
use Laminas\Mvc\MvcEvent;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Omeka\Module\AbstractModule;

class Module extends AbstractModule
{
    use TraitModule;

    const NAMESPACE = __NAMESPACE__;

    public function init(ModuleManager $moduleManager): void
    {
        // Dependencies of Sentry require at least php 8.0.
        if (PHP_VERSION_ID < 80000) {
            error_log('To use module Log with Sentry, php should be version 8.0 or more.');
            return;
        }

        require_once __DIR__ . '/vendor/autoload.php';

        // To store the module name is useless to make Sentry working, but it
        // allows to list it with ModuleManager->getModules() later.
        $modules = $moduleManager->getModules();
        $modules[] = 'Facile\SentryModule';
        $moduleManager->setModules($modules);

        // Omeka has already loaded modules from application.config.php, so load
        // it here.
        $moduleManager->loadModule('Facile\SentryModule');
    }

    public function getConfig()
    {
        return include __DIR__ . '/config/module.config.php';
    }

    protected function preInstall(): void
    {
        $services = $this->getServiceLocator();
        $translator = $services->get('MvcTranslator');

        if (PHP_VERSION_ID < 80000) {
            throw new \Omeka\Module\Exception\ModuleCannotInstallException(
                (string) $translator->translate('To use Sentry, php should be version 8.0 or more.') // @translate
            );
        }

        if (!method_exists($this, 'checkModuleActiveVersion') || !$this->checkModuleActiveVersion('Common', '3.4.88')) {
            $message = new PsrMessage(
                'The module {module} should be upgraded to version {version} or later.', // @translate
                ['module' => 'Common', 'version' => '3.4.88']
            );
            throw new \Omeka\Module\Exception\ModuleCannotInstallException((string) $message->setTranslator($translator));
        }
    }

    protected function postInstall(): void
    {
        $message = new PsrMessage(
            'Set your Sentry account url (dsn) in the configuration of the module. See {link}readme{link_end} for more information.', // @translate
            [
                'link' => '<a href="https://gitlab.com/Daniel-KM/Omeka-S-module-LogSentry" target="_blank" rel="noopener">',
                'link_end' => '</a>',
            ]
        );
        $message->setEscapeHtml(false);
        $this->getServiceLocator()->get('ControllerPluginManager')->get('messenger')->addWarning($message);
    }

    public function onBootstrap(MvcEvent $event): void
    {
        parent::onBootstrap($event);

        if (PHP_VERSION_ID < 80000) {
            return;
        }

        $services = $this->getServiceLocator();
        $settings = $services->get('Omeka\Settings');
        $config = $services->get('Config');

        // A value may come from the settings (config page) or from the fallback
        // file config/local.config.php, so both keep working.
        if ($settings->get('logsentry_disable_module')
            || !empty($config['sentry']['disable_module'])
        ) {
            return;
        }

        // Attach the error handler listener only if wanted.
        if ($settings->get('logsentry_attach_listener')
            || !empty($config['sentry']['attach_listener'])
        ) {
            $application = $event->getApplication();
            $appServices = $application->getServiceManager();
            /** @var \Facile\SentryModule\Listener\ErrorHandlerListener $errorHandlerListener */
            $errorHandlerListener = $appServices->get(\Facile\SentryModule\Listener\ErrorHandlerListener::class);
            $errorHandlerListener->attach($application->getEventManager());
        }

        // Inject the front-end monitoring from the settings. When it is set in
        // the file config instead, the Facile module injects it itself, so skip
        // here to avoid a double injection.
        if ($settings->get('logsentry_js_inject_script')
            && empty($config['sentry']['javascript']['inject_script'])
        ) {
            $this->injectJavascript($services, $settings);
        }
    }

    protected function injectJavascript(ServiceLocatorInterface $services, $settings): void
    {
        $cipher = $services->get('Omeka\Cipher');
        $config = $services->get('Config');
        // Settings js dsn, else settings main dsn, else the file dsn.
        $dsn = $cipher->decrypt((string) $settings->get('logsentry_js_dsn'))
            ?: $cipher->decrypt((string) $settings->get('logsentry_dsn'))
            ?: (string) ($config['sentry']['javascript']['options']['dsn'] ?? '')
            ?: (string) ($config['sentry']['options']['dsn'] ?? '');
        if ($dsn === '') {
            return;
        }

        $options = $config['sentry']['javascript']['options'] ?? [];
        $options['dsn'] = $dsn;
        $environment = trim((string) $settings->get('logsentry_environment'));
        if ($environment !== '') {
            $options['environment'] = $environment;
        }

        /** @var \Laminas\View\Helper\HeadScript $headScript */
        $headScript = $services->get('ViewHelperManager')->get('HeadScript');
        // The browser Sentry sdk must be loaded aside (self-hosted or cdn) via
        // the config key ['sentry']['javascript']['script']['src'].
        $scriptSrc = $config['sentry']['javascript']['script']['src'] ?? null;
        if (is_string($scriptSrc) && $scriptSrc !== '') {
            $headScript->appendFile($scriptSrc);
        }
        $headScript->appendScript(sprintf('Sentry.init(%s);', json_encode($options, JSON_THROW_ON_ERROR)));
    }
}
