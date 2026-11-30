<?php declare(strict_types=1);

namespace LogSentry;

return [
    'service_manager' => [
        'factories' => [
            \Sentry\ClientInterface::class => Service\SentryClientFactory::class,
        ],
    ],
    'form_elements' => [
        'invokables' => [
            Form\ConfigForm::class => Form\ConfigForm::class,
        ],
    ],
    'logger' => [
        // Handle all errors, not only exceptions.
        'writers' => [
            'sentry' => true,
        ],
        // The logger uses the Laminas Log configuration.
        // @see https://docs.laminas.dev/laminas-log
        // @see https://docs.laminas.dev/laminas-log/service-manager
        'options' => [
            'writers' => [
                // See https://github.com/facile-it/sentry-module#log-writer
                'sentry' => [
                    // The writer of facile-it/sentry-module does not replace the
                    // placeholders of the messages.
                    'name' => Log\Writer\Sentry::class,
                    'options' => [
                        'filters' => [
                            [
                                'name' => 'priority',
                                'options' => [
                                    // Sentry is an error monitoring service and the aim is to deploy
                                    // it to track end users errors.
                                    // So it is useless to track events that are not at least error or
                                    // eventually warning.
                                    // Note that the free Sentry subscription plan is limited to 5000 errors or
                                    // exceptions by month. So for development, you may use other loggers.
                                    'priority' => \Laminas\Log\Logger::ERR,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'logsentry' => [
        'config' => [
            'logsentry_dsn' => '',
            'logsentry_environment' => '',
            'logsentry_release' => '',
            'logsentry_disable_module' => false,
            'logsentry_attach_listener' => false,
            'logsentry_send_default_pii' => false,
            'logsentry_capture_deprecations' => false,
            'logsentry_enable_logs' => false,
            'logsentry_logs_priority' => \Laminas\Log\Logger::WARN,
            'logsentry_js_inject_script' => false,
            'logsentry_js_dsn' => '',
            'logsentry_js_script_src' => '',
            'logsentry_sample_rate' => 1,
            'logsentry_traces_sample_rate' => 0,
            'logsentry_profiles_sample_rate' => 0,
            'logsentry_js_traces_sample_rate' => 0,
            'logsentry_js_replays_session_sample_rate' => 0,
            'logsentry_js_replays_on_error_sample_rate' => 0,
            // Common noise of the browsers.
            'logsentry_js_ignore_errors' => [
                'ResizeObserver loop limit exceeded',
                'ResizeObserver loop completed with undelivered notifications',
                'Non-Error promise rejection captured',
            ],
            'logsentry_js_deny_urls' => [
                'chrome-extension://',
                'moz-extension://',
                'safari-extension://',
                'safari-web-extension://',
            ],
            'logsentry_ignore_exceptions' => [
                \Omeka\Api\Exception\NotFoundException::class,
                \Omeka\Mvc\Exception\NotFoundException::class,
            ],
        ],
    ],

    /**
     * Fallback config for the advanced Sentry options.
     *
     * The dsn (url provided by Sentry used to authenticate and log), the
     * environment, the disabling, the front-end injection and the listener are
     * managed in the config page of the module and stored in the settings.
     *
     * The values below are only defaults or advanced options (proxy, tracing,
     * filters, hooks, browser sdk url) that can still be overridden.
     *
     * Don't update values here, but copy the needed keys at the root of Omeka
     * in config/local.config.php.
     *
     * @see https://github.com/facile-it/sentry-module#client
     * @see https://docs.sentry.io/platforms/php/configuration/
     */
    'sentry' => [
        // Kept false so Facile inits the hub with the settings-based client.
        'disable_module' => false,
        'options' => [
            // The dsn is set from settings by client factory.
            'environment' => ($_SERVER['APPLICATION_ENV'] ?? null) === 'development'
                || ($_SERVER['REDIRECT_APPLICATION_ENV'] ?? null) === 'development'
                ? 'development'
                : 'production',
            // Other sentry options may be added.
            // https://docs.sentry.io/platforms/php
        ],
        'javascript' => [
            // Kept false: the module injects the script from the settings.
            'inject_script' => false,
            'options' => [
                // Other sentry options may be added.
                // https://docs.sentry.io/platforms/javascript
            ],
            'script' => [
                // Url of the browser Sentry sdk to load (self-hosted or cdn).
                'src' => '',
            ],
        ],
    ],
];
