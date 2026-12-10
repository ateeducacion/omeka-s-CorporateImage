<?php
declare(strict_types=1);

// Framework test doubles share this compatibility fixture.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

namespace Laminas\Mvc\Controller {
    abstract class AbstractController
    {
        /** @var object */
        private $paramsPlugin;

        public function __construct($paramsPlugin = null)
        {
            $this->paramsPlugin = $paramsPlugin;
        }

        public function params()
        {
            return $this->paramsPlugin;
        }
    }
}

namespace Omeka\Module {
    abstract class AbstractModule
    {
        /** @var object|null */
        private $serviceLocator;

        public function setServiceLocator($serviceLocator): void
        {
            $this->serviceLocator = $serviceLocator;
        }

        public function getServiceLocator()
        {
            return $this->serviceLocator;
        }
    }
}

namespace Omeka\Mvc\Controller\Plugin {
    class Messenger
    {
        /** @var array<int, mixed> */
        public static $success = [];
        /** @var array<int, mixed> */
        public static $warning = [];

        public function addSuccess($message): void
        {
            self::$success[] = $message;
        }

        public function addWarning($message): void
        {
            self::$warning[] = $message;
        }
    }
}

namespace Omeka\Stdlib {
    class Message
    {
        /** @var string */
        public $message;

        public function __construct(string $message)
        {
            $this->message = $message;
        }
    }
}

namespace Laminas\View\Renderer {
    class PhpRenderer
    {
        public $form;
        public $wrap;

        public function formCollection($form, $wrap)
        {
            $this->form = $form;
            $this->wrap = $wrap;
            return '<form>settings</form>';
        }
    }
}

namespace PersonalizedHeaderFooterTest {
    require_once dirname(__DIR__, 2) . '/Module.php';

    use Laminas\Mvc\Controller\AbstractController;
    use Laminas\ServiceManager\ServiceLocatorInterface;
    use Omeka\Mvc\Controller\Plugin\Messenger;
    use PersonalizedHeaderFooter\Module;
    use PHPUnit\Framework\TestCase;

    class ModuleCompatibilityTest extends TestCase
    {
        public function testInstallAndConfigWorkWithoutModuleSpecificSettingsApi(): void
        {
            $settings = new GenericSettingsStub();
            $serviceLocator = new ServiceLocatorStub($settings);
            $module = new Module();
            $module->setServiceLocator($serviceLocator);

            $module->install($serviceLocator);

            $this->assertSame(
                '',
                $settings->get('personalized_header_footer_personalized_header_html')
            );
            $this->assertSame(
                '',
                $settings->get('personalized_header_footer_personalized_footer_html')
            );

            $controller = new ControllerStub(new ParamsStub([
                'personalized_header_html' => '<header>Header</header>',
                'personalized_footer_html' => '<footer>Footer</footer>',
            ]));

            $module->handleConfigForm($controller);

            $this->assertSame(
                '<header>Header</header>',
                $this->invokeModuleMethod(
                    $module,
                    'getModuleSetting',
                    [$settings, 'personalized_header_html', '']
                )
            );
            $this->assertSame(
                '<footer>Footer</footer>',
                $this->invokeModuleMethod(
                    $module,
                    'getModuleSetting',
                    [$settings, 'personalized_footer_html', '']
                )
            );

            $module->uninstall($serviceLocator);

            $this->assertNull(
                $settings->get('personalized_header_footer_personalized_header_html')
            );
            $this->assertNull(
                $settings->get('personalized_header_footer_personalized_footer_html')
            );
        }

        public function testConfigFallsBackToLegacyModuleScopedSettings(): void
        {
            $settings = new LegacyAwareSettingsStub();
            $settings->setForModule(
                Module::NAMESPACE,
                'personalized_header_html',
                '<header>Legacy</header>'
            );
            $settings->setForModule(
                Module::NAMESPACE,
                'personalized_footer_html',
                '<footer>Legacy</footer>'
            );

            $serviceLocator = new ServiceLocatorStub($settings);
            $module = new Module();
            $module->setServiceLocator($serviceLocator);

            $this->assertSame(
                '<header>Legacy</header>',
                $this->invokeModuleMethod(
                    $module,
                    'getModuleSetting',
                    [$settings, 'personalized_header_html', '']
                )
            );
            $this->assertSame(
                '<footer>Legacy</footer>',
                $this->invokeModuleMethod(
                    $module,
                    'getModuleSetting',
                    [$settings, 'personalized_footer_html', '']
                )
            );
        }

        public function testGenericNullValueDoesNotFallBackToLegacyStorage(): void
        {
            $settings = new LegacyAwareSettingsStub();
            $settings->set('personalized_header_footer_personalized_header_html', null);
            $settings->setForModule(
                Module::NAMESPACE,
                'personalized_header_html',
                '<header>Legacy</header>'
            );

            $module = new Module();

            $this->assertNull(
                $this->invokeModuleMethod(
                    $module,
                    'getModuleSetting',
                    [$settings, 'personalized_header_html', '']
                )
            );
        }

        public function testConfigFormReadsDefaultsAndStoredValues(): void
        {
            $module = new Module();
            $settings = new GenericSettingsStub();
            $module->setServiceLocator(new ServiceLocatorStub($settings));
            $view = new \Laminas\View\Renderer\PhpRenderer();
            $this->assertSame('<form>settings</form>', $module->getConfigForm($view));
            $this->assertSame('', $view->form->get('personalized_header_html')->getValue());
            $settings->set('personalized_header_footer_personalized_header_html', '<header>Stored</header>');
            $module->getConfigForm($view);
            $this->assertSame('<header>Stored</header>', $view->form->get('personalized_header_html')->getValue());
            $this->assertIsArray($module->getConfig());
        }

        public function testConfigFormSeedsBothSettingsAndDoesNotWrapTheCollection(): void
        {
            $module = new Module();
            $settings = new GenericSettingsStub();
            $settings->set('personalized_header_footer_personalized_header_html', '<header>Stored</header>');
            $settings->set('personalized_header_footer_personalized_footer_html', '<footer>Stored</footer>');
            $module->setServiceLocator(new ServiceLocatorStub($settings));
            $view = new \Laminas\View\Renderer\PhpRenderer();

            $module->getConfigForm($view);

            $this->assertSame('<header>Stored</header>', $view->form->get('personalized_header_html')->getValue());
            $this->assertSame('<footer>Stored</footer>', $view->form->get('personalized_footer_html')->getValue());
            $this->assertFalse($view->wrap);
        }

        public function testInstallAndUninstallReportTheirOutcome(): void
        {
            Messenger::$success = [];
            Messenger::$warning = [];
            $module = new Module();
            $services = new ServiceLocatorStub(new GenericSettingsStub());

            $module->install($services);
            $this->assertCount(1, Messenger::$success);
            $this->assertSame('PersonalizedHeaderFooter module installed.', Messenger::$success[0]->message);

            $module->uninstall($services);
            $this->assertCount(1, Messenger::$warning);
            $this->assertSame('PersonalizedHeaderFooter module uninstalled.', Messenger::$warning[0]->message);
        }

        public function testInstallAndUninstallSynchronizeLegacyStorage(): void
        {
            $module = new Module();
            $settings = new LegacyAwareSettingsStub();
            $services = new ServiceLocatorStub($settings);
            $module->install($services);
            $this->assertSame('', $settings->getForModule(Module::NAMESPACE, 'personalized_header_html'));
            $module->uninstall($services);
            $this->assertNull($settings->getForModule(Module::NAMESPACE, 'personalized_header_html'));
            $this->assertSame('fallback', $this->invokeModuleMethod(
                $module,
                'getModuleSetting',
                [$settings, 'personalized_header_html', 'fallback']
            ));
        }

        /**
         * @param array<int, mixed> $arguments
         * @return mixed
         */
        private function invokeModuleMethod(Module $module, string $method, array $arguments)
        {
            $reflectionMethod = new \ReflectionMethod($module, $method);
            return $reflectionMethod->invokeArgs($module, $arguments);
        }
    }

    class ServiceLocatorStub implements ServiceLocatorInterface
    {
        /** @var object */
        private $settings;

        public function __construct($settings)
        {
            $this->settings = $settings;
        }

        public function has($name): bool
        {
            return $name === 'Omeka\Settings';
        }

        public function build($name, ?array $options = null)
        {
            return $this->get($name);
        }

        public function get($name)
        {
            if ('Omeka\Settings' !== $name) {
                throw new \InvalidArgumentException(sprintf('Unexpected service "%s".', $name));
            }

            return $this->settings;
        }
    }

    class GenericSettingsStub
    {
        /** @var array<string, mixed> */
        protected $values = [];

        public function set(string $name, $value): void
        {
            $this->values[$name] = $value;
        }

        public function get(string $name, $default = null)
        {
            return array_key_exists($name, $this->values)
                ? $this->values[$name]
                : $default;
        }

        public function delete(string $name): void
        {
            unset($this->values[$name]);
        }
    }

    class LegacyAwareSettingsStub extends GenericSettingsStub
    {
        /** @var array<string, mixed> */
        private $moduleValues = [];

        public function setForModule(string $module, string $name, $value): void
        {
            $this->moduleValues[$module . ':' . $name] = $value;
        }

        public function getForModule(string $module, string $name)
        {
            $key = $module . ':' . $name;
            return array_key_exists($key, $this->moduleValues)
                ? $this->moduleValues[$key]
                : null;
        }

        public function deleteForModule(string $module, string $name): void
        {
            unset($this->moduleValues[$module . ':' . $name]);
        }
    }

    class ParamsStub
    {
        /** @var array<string, string> */
        private $values;

        public function __construct(array $values)
        {
            $this->values = $values;
        }

        public function fromPost(): array
        {
            return $this->values;
        }
    }

    class ControllerStub extends AbstractController
    {
    }
}
