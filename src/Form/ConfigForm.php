<?php declare(strict_types=1);

namespace LogSentry\Form;

use Common\Form\Element as CommonElement;
use Laminas\Form\Element;
use Laminas\Form\Form;

class ConfigForm extends Form
{
    public function init(): void
    {
        $this
            ->add([
                'name' => 'logsentry_dsn',
                'type' => CommonElement\Secret::class,
                'options' => [
                    'label' => 'Sentry dsn', // @translate
                    'info' => 'The url provided by Sentry in your account, used to authenticate and log. It is the only required value.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_dsn',
                    'placeholder' => 'https://xxx@yyy.ingest.sentry.io/zzz',
                ],
            ])
            ->add([
                'name' => 'logsentry_environment',
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Environment', // @translate
                    'info' => 'Leave empty to detect it automatically from the Omeka environment (development or production).', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_environment',
                    'placeholder' => 'production',
                ],
            ])
            ->add([
                'name' => 'logsentry_release',
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Release', // @translate
                    'info' => 'Version of the application, used to know when an error appeared. Default is "omeka-s@" and the version of Omeka.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_release',
                ],
            ])
            ->add([
                'name' => 'logsentry_disable_module',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Disable Sentry logging', // @translate
                    'info' => 'Keep the module installed but send nothing to Sentry.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_disable_module',
                ],
            ])
            ->add([
                'name' => 'logsentry_attach_listener',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Attach the error handler listener', // @translate
                    'info' => 'Attach the Sentry error handler listener during bootstrap, to catch more errors.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_attach_listener',
                ],
            ])
            ->add([
                'name' => 'logsentry_capture_deprecations',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Send the deprecation notices of php', // @translate
                    'info' => 'They are useful to prepare an upgrade of php, but they may be numerous.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_capture_deprecations',
                ],
            ])
            ->add([
                'name' => 'logsentry_send_default_pii',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Send personal data', // @translate
                    'info' => 'Send the ip address, the cookies and the user of the requests. Check the privacy rules before enabling it.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_send_default_pii',
                ],
            ])
            ->add([
                'name' => 'logsentry_enable_logs',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Send the logs to Sentry Logs', // @translate
                    'info' => 'Besides the errors sent as issues, send the logs of Omeka to the product "Logs" of Sentry.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_enable_logs',
                ],
            ])
            ->add([
                'name' => 'logsentry_logs_priority',
                'type' => Element\Select::class,
                'options' => [
                    'label' => 'Minimum priority of the logs to send to Sentry Logs', // @translate
                    'value_options' => [
                        \Laminas\Log\Logger::ERR => 'Error', // @translate
                        \Laminas\Log\Logger::WARN => 'Warning', // @translate
                        \Laminas\Log\Logger::NOTICE => 'Notice', // @translate
                        \Laminas\Log\Logger::INFO => 'Info', // @translate
                        \Laminas\Log\Logger::DEBUG => 'Debug', // @translate
                    ],
                ],
                'attributes' => [
                    'id' => 'logsentry_logs_priority',
                ],
            ])
            ->add([
                'name' => 'logsentry_sample_rate',
                'type' => CommonElement\OptionalNumber::class,
                'options' => [
                    'label' => 'Rate of the errors to send', // @translate
                    'info' => 'From 0 to 1 (all errors, default). A lower rate keeps the quota of Sentry on a busy site. It applies to the server and to the browser.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_sample_rate',
                    'min' => 0,
                    'max' => 1,
                    'step' => 0.01,
                ],
            ])
            ->add([
                'name' => 'logsentry_traces_sample_rate',
                'type' => CommonElement\OptionalNumber::class,
                'options' => [
                    'label' => 'Performance: rate of the server requests to measure', // @translate
                    'info' => 'From 0 (disabled) to 1 (all requests). Each measured request counts in the quota of Sentry.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_traces_sample_rate',
                    'min' => 0,
                    'max' => 1,
                    'step' => 0.01,
                ],
            ])
            ->add([
                'name' => 'logsentry_profiles_sample_rate',
                'type' => CommonElement\OptionalNumber::class,
                'options' => [
                    'label' => 'Profiling: rate of the measured requests to profile', // @translate
                    'info' => extension_loaded('excimer')
                        ? 'From 0 (disabled) to 1 (all measured requests). The rate is relative to the one of the performance.' // @translate
                        : 'The php extension Excimer, required for profiling, is not available on this server.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_profiles_sample_rate',
                    'min' => 0,
                    'max' => 1,
                    'step' => 0.01,
                ],
            ])
            ->add([
                'name' => 'logsentry_ignore_exceptions',
                'type' => CommonElement\ArrayTextarea::class,
                'options' => [
                    'label' => 'Exceptions to ignore', // @translate
                    'info' => 'One class by line. Their subclasses are ignored too. By default, the "not found" exceptions are ignored.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_ignore_exceptions',
                    'rows' => 4,
                ],
            ])
            ->add([
                'name' => 'logsentry_js_inject_script',
                'type' => Element\Checkbox::class,
                'options' => [
                    'label' => 'Monitor the front-end with javascript', // @translate
                    'info' => 'Inject the Sentry javascript to monitor the browser side.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_inject_script',
                ],
            ])
            ->add([
                'name' => 'logsentry_js_dsn',
                'type' => CommonElement\Secret::class,
                'options' => [
                    'label' => 'Sentry dsn for javascript', // @translate
                    'info' => 'Leave empty to reuse the main dsn.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_dsn',
                ],
            ])
            ->add([
                'name' => 'logsentry_js_script_src',
                'type' => CommonElement\OptionalUrl::class,
                'options' => [
                    'label' => 'Url of the Sentry javascript sdk or loader script', // @translate
                    'info' => 'For example the loader script of the project on sentry.io. Leave empty to use the file config.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_script_src',
                ],
            ])
            ->add([
                'name' => 'logsentry_js_traces_sample_rate',
                'type' => CommonElement\OptionalNumber::class,
                'options' => [
                    'label' => 'Performance: rate of the page loads to measure', // @translate
                    'info' => 'From 0 (disabled) to 1 (all pages). Requires a sdk with tracing (option Performance of the loader script).', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_traces_sample_rate',
                    'min' => 0,
                    'max' => 1,
                    'step' => 0.01,
                ],
            ])
            ->add([
                'name' => 'logsentry_js_replays_session_sample_rate',
                'type' => CommonElement\OptionalNumber::class,
                'options' => [
                    'label' => 'Replay: rate of the sessions to record', // @translate
                    'info' => 'From 0 (disabled) to 1 (all sessions). Requires a sdk with replay (option Session Replay of the loader script). Check the privacy rules before enabling it.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_replays_session_sample_rate',
                    'min' => 0,
                    'max' => 1,
                    'step' => 0.01,
                ],
            ])
            ->add([
                'name' => 'logsentry_js_replays_on_error_sample_rate',
                'type' => CommonElement\OptionalNumber::class,
                'options' => [
                    'label' => 'Replay: rate of the sessions to record when an error occurs', // @translate
                    'info' => 'From 0 (disabled) to 1 (all sessions with an error).', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_replays_on_error_sample_rate',
                    'min' => 0,
                    'max' => 1,
                    'step' => 0.01,
                ],
            ])
            ->add([
                'name' => 'logsentry_js_ignore_errors',
                'type' => CommonElement\ArrayTextarea::class,
                'options' => [
                    'label' => 'Browser errors to ignore', // @translate
                    'info' => 'One message by line, or a part of it. By default, the common noise of the browsers is ignored.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_ignore_errors',
                    'rows' => 4,
                ],
            ])
            ->add([
                'name' => 'logsentry_js_deny_urls',
                'type' => CommonElement\ArrayTextarea::class,
                'options' => [
                    'label' => 'Scripts to ignore in the browser', // @translate
                    'info' => 'One url by line, or a part of it. The errors of these scripts are ignored. By default, the extensions of the browsers are ignored.', // @translate
                ],
                'attributes' => [
                    'id' => 'logsentry_js_deny_urls',
                    'rows' => 4,
                ],
            ])
        ;
    }
}
