<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Integration;

use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use MageOS\AdvancedWidget\Test\Integration\Fixture\SlideRows;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\Area;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The rows parameter in the admin widget form: the table with the saved rows and their products.
 */
#[AppArea(Area::AREA_ADMINHTML)]
class RowsFieldTest extends TestCase
{
    /**
     * Test the saved rows are shown with the name and SKU of their products
     *
     * @magentoDbIsolation enabled
     */
    #[DataFixture(ProductFixture::class, ['sku' => 'mageos-aw-row', 'name' => 'AW row product'], 'product')]
    public function testTheSavedRowsAreShownWithTheirProducts(): void
    {
        $product = DataFixtureStorageManager::getStorage()->get('product');
        $this->assertInstanceOf(ProductInterface::class, $product);
        $encoder = Bootstrap::getObjectManager()->get(RepeatableValueEncoder::class);
        $element = $this->element($encoder->encode([
            ['title' => 'First "row"', 'body' => 'Text', 'product' => (string)$product->getId()],
            ['title' => 'Second row', 'body' => '', 'product' => ''],
        ]));

        $html = $element->toHtml();

        $this->assertStringContainsString('repeatable_widget_', $html);
        $this->assertStringContainsString('MageOS_AdvancedWidget/js/rows', $html);
        $this->assertStringContainsString('mageos-aw-row', $html, 'the SKU of the row product');
        $this->assertStringContainsString('AW row product', $html, 'the name of the row product');
        $this->assertStringContainsString('First \\u0022row\\u0022', $html, 'the row values, as JSON');
        $this->assertStringContainsString('Second row', $html);
        $this->assertStringNotContainsString('could not be read', $html);
    }

    /**
     * Test a value that can't be read shows an empty table with a note instead of breaking the form
     */
    public function testAValueThatCantBeReadShowsAnEmptyTableWithANote(): void
    {
        $html = $this->element('^[`broken')->toHtml();

        $this->assertStringContainsString('repeatable_widget_', $html);
        $this->assertStringContainsString('could not be read and are shown empty', $html);
    }

    /**
     * The rows parameter of a widget form, prepared by its Rows block as Magento's widget form does
     *
     * @param string $value the stored value
     */
    private function element(string $value): AbstractElement
    {
        $objectManager = Bootstrap::getObjectManager();
        $form = $objectManager->create(Form::class);
        $element = $form->addField('options_fieldset_slides', 'label', [
            'name' => 'parameters[slides]',
            'label' => 'Slides',
            'value' => $value,
        ]);
        $objectManager->get(LayoutInterface::class)->createBlock(SlideRows::class)->prepareElementHtml($element);

        return $element;
    }
}
