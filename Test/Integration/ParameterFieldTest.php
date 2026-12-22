<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Block\WidgetField\Field;
use Magento\Framework\App\Area;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Widget\Block\Adminhtml\Widget\Options;
use PHPUnit\Framework\TestCase;

/**
 * A row field type as a widget parameter of its own, in the admin widget form.
 */
#[AppArea(Area::AREA_ADMINHTML)]
class ParameterFieldTest extends TestCase
{
    /**
     * Test the field posts one value under the name of the parameter, and shows what the saved value is
     */
    public function testTheFieldHasTheNameOfTheParameterAndItsSavedValue(): void
    {
        $element = $this->element(['type' => 'link'], 'category:2', true);
        $config = $this->configOf($element);

        $this->assertStringContainsString('name="parameters[target]"', $config['rowTemplate']);
        $this->assertStringNotContainsString('parameters[target][', $config['rowTemplate']);
        $this->assertStringContainsString('required-entry', $config['rowTemplate']);
        $this->assertSame('', $config['editTemplate']);
        $this->assertCount(1, $config['rows']);
        $this->assertSame('category:2', $config['rows'][0]['target']);
        $this->assertSame('Default Category', $config['rows'][0]['target:items'][0]['name']);
        $this->assertNull($element->getData('value'), 'the label of the parameter would show it as text');
        $this->assertStringNotContainsString('mageos_modal_product_selection_', $element->toHtml());
        $this->assertStringContainsString('class="mageos-loader"', $element->toHtml());
    }

    /**
     * Test the flags of widget.xml, which are text there
     */
    public function testFlagsAreTextInWidgetXml(): void
    {
        foreach (['true' => 'multipleProductFields', 'false' => 'productFields'] as $flag => $expected) {
            $element = $this->element(['type' => 'product', 'multiple' => $flag], '');
            $components = array_column($this->configOf($element)['components'], 'fields', 'name');

            $this->assertSame([$expected => ['target']], array_filter($components));
            $this->assertSame(
                $flag === 'false',
                str_contains($element->toHtml(), 'mageos_modal_product_selection_'),
                'the grid for one product'
            );
        }
    }

    /**
     * Test a value escaped by the CMS Widget element is shown as it was entered
     */
    public function testAnEscapedValueIsDecoded(): void
    {
        $config = $this->configOf($this->element(['type' => 'link'], 'url:https://example.com/?a=1&amp;amp;b=2'));

        $this->assertSame('url:https://example.com/?a=1&b=2', $config['rows'][0]['target']);
    }

    /**
     * Test the default is the value of a new widget, not of a saved one without the value
     */
    public function testTheDefaultIsTheValueOfANewWidget(): void
    {
        $field = ['type' => 'toggle', 'default' => '1'];

        $options = Bootstrap::getObjectManager()->get(LayoutInterface::class)->createBlock(Options::class);
        $this->assertInstanceOf(Options::class, $options);

        $new = $this->element($field, '', false, $options);
        $this->assertSame('1', $this->configOf($new)['rows'][0]['target']);

        $options->setData('widget_values', ['title' => 'Saved']);
        $saved = $this->element($field, '', false, $options);
        $this->assertSame('', $this->configOf($saved)['rows'][0]['target']);
    }

    /**
     * Test a field type that doesn't exist, or that only works in rows, is named
     */
    public function testAFieldTypeThatCannotBeUsed(): void
    {
        foreach (['lnk', 'text', 'wysiwyg'] as $type) {
            try {
                $this->element(['type' => $type], '');
                $this->fail($type);
            } catch (LocalizedException $exception) {
                $this->assertSame(
                    'The widget parameter "target" can\'t have the field type "' . $type . '".',
                    $exception->getMessage()
                );
            }
        }
    }

    /**
     * The config the field gives to its script
     *
     * @param AbstractElement $element
     * @return array<string, mixed>
     */
    private function configOf(AbstractElement $element): array
    {
        $this->assertSame(1, preg_match('/parameter-field\', (\{.*\}), \'#/s', $element->toHtml(), $match));
        $config = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($config);

        return $config;
    }

    /**
     * The parameter "target" of a widget form, prepared as Magento's widget form does
     *
     * @param array<string,mixed> $field
     * @param string $value the stored value
     * @param bool $isRequired
     * @param Options|null $options the widget form
     * @return AbstractElement
     */
    private function element(
        array $field,
        string $value,
        bool $isRequired = false,
        ?Options $options = null
    ): AbstractElement {
        $objectManager = Bootstrap::getObjectManager();
        $form = $objectManager->create(Form::class);
        $form->setData('parent', $options);
        $element = $form->addField('options_fieldset_target', 'label', [
            'name' => 'parameters[target]',
            'label' => 'Target',
            'required' => $isRequired,
            'value' => $value,
        ]);
        $block = $objectManager->get(LayoutInterface::class)
            ->createBlock(Field::class, '', ['data' => ['field' => $field]]);
        $this->assertInstanceOf(Field::class, $block);

        return $block->prepareElementHtml($element);
    }

    /**
     * Test the default colour is only for a new widget
     */
    public function testTheColourOfASavedWidgetStaysEmpty(): void
    {
        $options = Bootstrap::getObjectManager()->create(Options::class);
        $new = $this->element(['type' => 'colorpicker'], '', false, $options);
        $this->assertSame('rgb(255, 255, 255)', $this->configOf($new)['rows'][0]['target']);

        $options->setData('widget_values', ['title' => 'Saved']);
        $saved = $this->element(['type' => 'colorpicker', 'default' => '#FF0000'], '', false, $options);
        $this->assertSame('', $this->configOf($saved)['rows'][0]['target']);
    }
}
