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
        ;
    }
}
