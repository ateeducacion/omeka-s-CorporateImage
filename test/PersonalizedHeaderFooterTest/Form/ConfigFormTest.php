<?php
declare(strict_types=1);

namespace PersonalizedHeaderFooterTest\Form;

use Laminas\Form\Form;
use PersonalizedHeaderFooter\Form\ConfigForm;
use PHPUnit\Framework\TestCase;

class ConfigFormTest extends TestCase
{
    private $form;
    
    public function setUp(): void
    {
        $this->form = new ConfigForm();
        $this->form->init();
    }
    
    public function testFormCanBeInstantiated(): void
    {
        $this->assertInstanceOf(ConfigForm::class, $this->form);
        $this->assertInstanceOf(Form::class, $this->form);
    }

    public function testFieldsKeepTheirNamesIdsLabelsAndRows(): void
    {
        $header = $this->form->get('personalized_header_html');
        $this->assertNotNull($header);
        $this->assertSame('personalized_header_html', $header->getName());
        $this->assertSame('personalized_header_html', $header->getAttribute('id'));
        $this->assertSame(10, $header->getAttribute('rows'));
        $this->assertSame('Personalized Header HTML', $header->getOption('label'));

        $footer = $this->form->get('personalized_footer_html');
        $this->assertNotNull($footer);
        $this->assertSame('personalized_footer_html', $footer->getName());
        $this->assertSame('personalized_footer_html', $footer->getAttribute('id'));
        $this->assertSame(10, $footer->getAttribute('rows'));
        $this->assertSame('Personalized Footer HTML', $footer->getOption('label'));
    }
}
