<?php declare(strict_types=1);

namespace LogSentry;

use Common\Stdlib\PsrMessage;
use Omeka\Module\Exception\ModuleCannotInstallException;

/**
 * @var Module $this
 * @var \Laminas\ServiceManager\ServiceLocatorInterface $services
 * @var string $newVersion
 * @var string $oldVersion
 *
 * @var \Omeka\Api\Manager $api
 * @var \Omeka\View\Helper\Url $url
 * @var \Laminas\Log\Logger $logger
 * @var \Omeka\Settings\Settings $settings
 * @var \Doctrine\DBAL\Connection $connection
 * @var \Laminas\Mvc\I18n\Translator $translator
 * @var \Doctrine\ORM\EntityManager $entityManager
 * @var \Omeka\Settings\SiteSettings $siteSettings
 * @var \Omeka\Mvc\Controller\Plugin\Messenger $messenger
 */
$plugins = $services->get('ControllerPluginManager');
$helpers = $services->get('ViewHelperManager');
$url = $helpers->get('url');
$api = $plugins->get('api');
$logger = $services->get('Omeka\Logger');
$settings = $services->get('Omeka\Settings');
$translator = $services->get('MvcTranslator');
$connection = $services->get('Omeka\Connection');
$messenger = $plugins->get('messenger');
$siteSettings = $services->get('Omeka\Settings\Site');
$entityManager = $services->get('Omeka\EntityManager');

$config = $services->get('Config');

$errors = [];

if (PHP_VERSION_ID < 80000) {
    $errors[] = $translator->translate('To use Sentry, php should be version 8.0 or more.'); // @translate
}

if (!method_exists($this, 'checkModuleActiveVersion') || !$this->checkModuleActiveVersion('Common', '3.4.94')) {
    $message = new \Omeka\Stdlib\Message(
        $translator->translate('The module %1$s should be upgraded to version %2$s or later.'), // @translate
        'Common', '3.4.94'
    );
    $errors[] = (string) $message;
}

if ($errors) {
    throw new ModuleCannotInstallException(implode("\n", $errors));
}

if (version_compare($oldVersion, '3.4.3', '<')) {
    // Move the file-based Sentry config (config/local.config.php) to the
    // settings, so the config page of the module is used.
    // The dsn is stored encrypted.
    // The advanced options stay in config/local.config.php.
    $sentry = $config['sentry'] ?? [];
    $cipher = $services->get('Omeka\Cipher');

    $dsn = (string) ($sentry['options']['dsn'] ?? '');
    if ($dsn !== '') {
        $settings->set('logsentry_dsn', $cipher->encrypt($dsn));
    }

    $jsDsn = (string) ($sentry['javascript']['options']['dsn'] ?? '');
    if ($jsDsn !== '') {
        $settings->set('logsentry_js_dsn', $cipher->encrypt($jsDsn));
    }

    $settings->set('logsentry_disable_module', (bool) ($sentry['disable_module'] ?? false));
    $settings->set('logsentry_attach_listener', (bool) ($sentry['attach_listener'] ?? false));
    $settings->set('logsentry_js_inject_script', (bool) ($sentry['javascript']['inject_script'] ?? false));

    if ($dsn !== '') {
        $message = new PsrMessage(
            'The Sentry configuration was moved to the {link}config page{link_end}. The dsn is now stored encrypted in the settings, so you may remove the "sentry" dsn from config/local.config.php.', // @translate
            [
                'link' => sprintf('<a href="%s">', $url('admin/default', ['controller' => 'module', 'action' => 'configure'], ['query' => ['id' => 'LogSentry']])),
                'link_end' => '</a>',
            ],
        );
        $message->setEscapeHtml(false);
        $messenger->addWarning($message);
    } else {
        $message = new PsrMessage(
            'The configuration can now be managed via the {link}config form{link_end}. Passing the params via local.config.php is still supported.', // @translate
            [
                'link' => sprintf('<a href="%s">', $url('admin/default', ['controller' => 'module', 'action' => 'configure'], ['query' => ['id' => 'LogSentry']])),
                'link_end' => '</a>',
            ],
        );
        $message->setEscapeHtml(false);
        $messenger->addSuccess($message);
    }
}
