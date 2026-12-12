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
    use Laminas\View\Renderer\PhpRenderer;
    use Omeka\Mvc\Controller\Plugin\Messenger;
    use PersonalizedHeaderFooter\Module;
    use PHPUnit\Framework\TestCase;

    class ModuleCompatibilityTest extends TestCase
    {
        protected function setUp(): void
        {
            parent::setUp();
            $this->resetMessenger();
        }

        protected function tearDown(): void
        {
            $this->resetMessenger();
            parent::tearDown();
        }

        public function testInstallAndUninstallWorkWithoutModuleSpecificSettingsApi(): void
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

            $module->uninstall($serviceLocator);

            $this->assertNull(
                $settings->get('personalized_header_footer_personalized_header_html')
            );
            $this->assertNull(
                $settings->get('personalized_header_footer_personalized_footer_html')
            );
        }

        public function testInstallInitializesBothSettingsInBothStoresAndKeepsUnrelatedSettings(): void
        {
            $settings = new LegacyAwareSettingsStub();
            $settings->set('unrelated_setting', 'generic value');
            $settings->setForModule(Module::NAMESPACE, 'unrelated_setting', 'module value');
            $serviceLocator = new ServiceLocatorStub($settings);
            $module = new Module();
            $module->setServiceLocator($serviceLocator);

            $module->install($serviceLocator);

            foreach (['personalized_header_html', 'personalized_footer_html'] as $name) {
                $this->assertSame('', $settings->get('personalized_header_footer_' . $name));
                $this->assertSame('', $settings->getForModule(Module::NAMESPACE, $name));
            }
            $this->assertSame('generic value', $settings->get('unrelated_setting'));
            $this->assertSame(
                'module value',
                $settings->getForModule(Module::NAMESPACE, 'unrelated_setting')
            );
        }

        public function testUninstallRemovesBothSettingsFromBothStoresAndKeepsUnrelatedSettings(): void
        {
            $settings = new LegacyAwareSettingsStub();
            foreach (['personalized_header_html', 'personalized_footer_html'] as $name) {
                $settings->set('personalized_header_footer_' . $name, '<p>' . $name . '</p>');
                $settings->setForModule(Module::NAMESPACE, $name, '<p>' . $name . '</p>');
            }
            $settings->set('unrelated_setting', 'generic value');
            $settings->setForModule(Module::NAMESPACE, 'unrelated_setting', 'module value');
            $serviceLocator = new ServiceLocatorStub($settings);
            $module = new Module();
            $module->setServiceLocator($serviceLocator);

            $module->uninstall($serviceLocator);

            foreach (['personalized_header_html', 'personalized_footer_html'] as $name) {
                $this->assertNull($settings->get('personalized_header_footer_' . $name));
                $this->assertNull($settings->getForModule(Module::NAMESPACE, $name));
            }
            $this->assertSame('generic value', $settings->get('unrelated_setting'));
            $this->assertSame(
                'module value',
                $settings->getForModule(Module::NAMESPACE, 'unrelated_setting')
            );
        }

        public function testHandleConfigFormSynchronizesBothStorageMechanisms(): void
        {
            $settings = new LegacyAwareSettingsStub();
            $module = new Module();
            $module->setServiceLocator(new ServiceLocatorStub($settings));
            $controller = new ControllerStub(new ParamsStub([
                'personalized_header_html' => '<header>Header</header>',
                'personalized_footer_html' => '<footer>Footer</footer>',
            ]));

            $module->handleConfigForm($controller);

            $this->assertSame(
                '<header>Header</header>',
                $settings->get('personalized_header_footer_personalized_header_html')
            );
            $this->assertSame(
                '<header>Header</header>',
                $settings->getForModule(Module::NAMESPACE, 'personalized_header_html')
            );
            $this->assertSame(
                '<footer>Footer</footer>',
                $settings->get('personalized_header_footer_personalized_footer_html')
            );
            $this->assertSame(
                '<footer>Footer</footer>',
                $settings->getForModule(Module::NAMESPACE, 'personalized_footer_html')
            );
        }

        public function testConfigFormUsesEmptyDefaultsAndDoesNotWrapTheCollection(): void
        {
            $module = new Module();
            $module->setServiceLocator(new ServiceLocatorStub(new GenericSettingsStub()));
            $view = new PhpRenderer();

            $this->assertSame('<form>settings</form>', $module->getConfigForm($view));
            $this->assertSame('', $view->form->get('personalized_header_html')->getValue());
            $this->assertSame('', $view->form->get('personalized_footer_html')->getValue());
            $this->assertFalse($view->wrap);
            $this->assertIsArray($module->getConfig());
        }

        public function testConfigFormSeedsStoredValuesForBothFields(): void
        {
            $settings = new GenericSettingsStub();
            $settings->set('personalized_header_footer_personalized_header_html', '<header>Stored</header>');
            $settings->set('personalized_header_footer_personalized_footer_html', '<footer>Stored</footer>');

            $view = $this->renderConfigForm($settings);

            $this->assertSame('<header>Stored</header>', $view->form->get('personalized_header_html')->getValue());
            $this->assertSame('<footer>Stored</footer>', $view->form->get('personalized_footer_html')->getValue());
        }

        public function testConfigFormUsesDefaultWhenLegacyStorageHasNoValue(): void
        {
            $view = $this->renderConfigForm(new LegacyAwareSettingsStub());

            $this->assertSame('', $view->form->get('personalized_header_html')->getValue());
            $this->assertSame('', $view->form->get('personalized_footer_html')->getValue());
        }

        public function testConfigFormFallsBackToLegacyModuleScopedSettings(): void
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

            $view = $this->renderConfigForm($settings);

            $this->assertSame('<header>Legacy</header>', $view->form->get('personalized_header_html')->getValue());
            $this->assertSame('<footer>Legacy</footer>', $view->form->get('personalized_footer_html')->getValue());
        }

        public function testConfigFormPrefersGenericSettingsOverLegacyStorage(): void
        {
            $settings = new LegacyAwareSettingsStub();
            $settings->set('personalized_header_footer_personalized_header_html', '<header>Generic</header>');
            $settings->setForModule(Module::NAMESPACE, 'personalized_header_html', '<header>Legacy</header>');
            $settings->set('personalized_header_footer_personalized_footer_html', '<footer>Generic</footer>');
            $settings->setForModule(Module::NAMESPACE, 'personalized_footer_html', '<footer>Legacy</footer>');

            $view = $this->renderConfigForm($settings);

            $this->assertSame('<header>Generic</header>', $view->form->get('personalized_header_html')->getValue());
            $this->assertSame('<footer>Generic</footer>', $view->form->get('personalized_footer_html')->getValue());
        }

        public function testConfigFormPreservesExplicitEmptyStringAndNullGenericValues(): void
        {
            $settings = new LegacyAwareSettingsStub();
            $settings->set('personalized_header_footer_personalized_header_html', '');
            $settings->setForModule(Module::NAMESPACE, 'personalized_header_html', '<header>Legacy</header>');
            $settings->set('personalized_header_footer_personalized_footer_html', null);
            $settings->setForModule(Module::NAMESPACE, 'personalized_footer_html', '<footer>Legacy</footer>');

            $view = $this->renderConfigForm($settings);

            $this->assertSame('', $view->form->get('personalized_header_html')->getValue());
            $this->assertNull($view->form->get('personalized_footer_html')->getValue());
        }

        public function testInstallAndUninstallReportExactlyOneOutcomeMessage(): void
        {
            $module = new Module();
            $services = new ServiceLocatorStub(new GenericSettingsStub());

            $module->install($services);
            $this->assertCount(1, Messenger::$success);
            $this->assertCount(0, Messenger::$warning);
            $this->assertSame('PersonalizedHeaderFooter module installed.', Messenger::$success[0]->message);

            $module->uninstall($services);
            $this->assertCount(1, Messenger::$warning);
            $this->assertCount(1, Messenger::$success);
            $this->assertSame('PersonalizedHeaderFooter module uninstalled.', Messenger::$warning[0]->message);
        }

        /**
         * @param object $settings
         */
        private function renderConfigForm($settings): PhpRenderer
        {
            $module = new Module();
            $module->setServiceLocator(new ServiceLocatorStub($settings));
            $view = new PhpRenderer();
            $module->getConfigForm($view);

            return $view;
        }

        private function resetMessenger(): void
        {
            Messenger::$success = [];
            Messenger::$warning = [];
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
