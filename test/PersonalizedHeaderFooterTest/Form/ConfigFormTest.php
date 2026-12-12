<?php
declare(strict_types=1);

namespace PersonalizedHeaderFooterTest\Form;

use Laminas\Form\Element\Textarea;
use Laminas\Form\Form;
use PersonalizedHeaderFooter\Form\ConfigForm;
use PHPUnit\Framework\TestCase;

class ConfigFormTest extends TestCase
{
    private ConfigForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        $this->form = new ConfigForm();
        $this->form->init();
    }

    public function testFormCanBeInstantiated(): void
    {
        $this->assertInstanceOf(ConfigForm::class, $this->form);
        $this->assertInstanceOf(Form::class, $this->form);
    }

    /**
     * @dataProvider fieldProvider
     */
    public function testFieldsAreTextareasWithTheirNamesIdsLabelsAndRows(string $name, string $label): void
    {
        $field = $this->form->get($name);

        $this->assertInstanceOf(Textarea::class, $field);
        $this->assertSame($name, $field->getName());
        $this->assertSame($name, $field->getAttribute('id'));
        $this->assertSame(10, $field->getAttribute('rows'));
        $this->assertSame($label, $field->getOption('label'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function fieldProvider(): array
    {
        return [
            'header' => ['personalized_header_html', 'Personalized Header HTML'],
            'footer' => ['personalized_footer_html', 'Personalized Footer HTML'],
        ];
    }
}
