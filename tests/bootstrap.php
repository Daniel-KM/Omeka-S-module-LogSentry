<?php declare(strict_types=1);

/**
 * Bootstrap file for module tests.
 *
 * Use Common module Bootstrap helper for test setup.
 *
 * The test namespace is not passed to the helper, because it would prepend the
 * autoloader of the vendor of the module, that embeds other versions of the
 * libraries of Omeka. The module loads its own dependencies itself.
 */

require dirname(__DIR__, 3) . '/modules/Common/tests/Bootstrap.php';

\CommonTest\Bootstrap::bootstrap(
    [
        'Common',
        'LogSentry',
    ]
);

$loader = new \Composer\Autoload\ClassLoader();
$loader->addPsr4('LogSentryTest\\', __DIR__ . '/LogSentryTest/');
$loader->register();
