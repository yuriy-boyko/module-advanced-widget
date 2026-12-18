<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Adminhtml\Renderer;

use MageOS\AdvancedWidget\Model\CategoryList;
use MageOS\AdvancedWidget\Model\FieldValue;
use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Button;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface as FormElementRenderer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Option\ArrayPool;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use Magento\Framework\View\Element\BlockInterface;
use Magento\Store\Model\Store;

/**
 * The rows table of a repeatable widget parameter (see Block\WidgetField\Rows): renderer.phtml, with the row templates
 * and the config of js/rows.js.
 */
class Repeatable extends Template implements FormElementRenderer
{
    /**
     * Tags a row field description can use.
     */
    private const DESCRIPTION_TAGS = [
        'a', 'b', 'strong', 'i', 'em', 'u', 'code', 'small', 'span', 'br', 'p', 'ul', 'ol', 'li',
    ];

    /**
     * @var string
     */
    protected $_template = 'MageOS_AdvancedWidget::widget/field/rows/renderer.phtml';

    /**
     * @var string
     */
    protected string $_repeaterTemplate = 'MageOS_AdvancedWidget::widget/field/rows/renderer/repeater-template.phtml';

    /**
     * @var string
     */
    protected string $_repeaterEditModalTemplate
        = 'MageOS_AdvancedWidget::widget/field/rows/renderer/repeater-edit-modal-template.phtml';

    /**
     * @var AbstractElement
     */
    protected AbstractElement $element;

    /**
     * Constructor
     *
     * @param Context $context
     * @param CollectionFactory $productCollectionFactory
     * @param ImageHelper $imageHelper
     * @param AssetRepository $assetRepository
     * @param FieldValue $fieldValue
     * @param CategoryList $categoryList
     * @param ArrayPool $sourceModelPool
     * @param array<string,array<string,mixed>> $customFields the custom field types (etc/adminhtml/di.xml)
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        protected CollectionFactory $productCollectionFactory,
        protected ImageHelper $imageHelper,
        protected AssetRepository $assetRepository,
        protected FieldValue $fieldValue,
        protected CategoryList $categoryList,
        protected ArrayPool $sourceModelPool,
        protected array $customFields = [],
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Renders the rows table of the element
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element): string
    {
        $this->element = $element;
        return $this->toHtml();
    }

    /**
     * The custom field types (etc/adminhtml/di.xml)
     *
     * @return array<string, array<string, mixed>>
     */
    public function getCustomFields(): array
    {
        return $this->customFields;
    }

    /**
     * "Add Row" (js/rows.js handles the click)
     *
     * @return string
     * @throws LocalizedException
     */
    public function getAddButtonHtml(): string
    {
        return $this->getLayout()->createBlock(Button::class)
            ->setData(['label' => __('Add Row'), 'class' => 'add'])
            ->setName('add_row_item_button')
            ->toHtml();
    }

    /**
     * "Add Products", for rows with a product field (js/product-selection.js: pick several products, one row each)
     *
     * @return string
     * @throws LocalizedException
     */
    public function getAddProductsButtonHtml(): string
    {
        if ($this->getFirstProductField() === null) {
            return '';
        }

        return $this->getLayout()->createBlock(Button::class)
            ->setData(['label' => __('Add Products'), 'class' => 'mageos-rows-add-products'])
            ->setName('add_products_button')
            ->toHtml();
    }

    /**
     * The row field "Add Products" fills: the first one declared with type "product"
     *
     * @return string|null
     */
    private function getFirstProductField(): ?string
    {
        foreach ($this->getRows() ?: [] as $fieldName => $rowData) {
            if (($rowData['type'] ?? null) === 'product') {
                return (string)$fieldName;
            }
        }

        return null;
    }

    /**
     * The media gallery for an image field of a row (`__target_element_id__`: the id of the field's input)
     *
     * @return string
     */
    public function getUploadButtonOnClickActionUrl(): string
    {
        return $this->getUrl(
            'cms/wysiwyg_images/index',
            [
                'target_element_id' => '__target_element_id__',
                'type' => 'file',
                WidgetFieldRequest::PARAM => WidgetFieldRequest::VALUE,
                '_query' => WidgetFieldRequest::MEDIA_BROWSER_QUERY,
            ]
        );
    }

    /**
     * Media URL of the default store view, for the image previews of the rows
     *
     * @return string
     * @throws NoSuchEntityException
     */
    public function getMediaUrl(): string
    {
        $store = $this->_storeManager->getStore(Store::DEFAULT_STORE_ID);

        return $store instanceof Store ? $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) : '';
    }

    /**
     * The element being rendered
     *
     * @return AbstractElement
     */
    public function getElement(): AbstractElement
    {
        return $this->element;
    }

    /**
     * The name of the widget parameter: "rows" for an element named "parameters[rows]"
     *
     * @return string
     */
    public function getParameterName(): string
    {
        $parameterName = (string)$this->element->getName();
        if (preg_match('/\[(.*?)\]/', $parameterName, $matches)) {
            $parameterName = $matches[1];
        }

        return $parameterName;
    }

    /**
     * The stored rows, for the form
     *
     * Values are decoded. Product fields get the name, SKU and image of their product; products, category and
     * categories fields the list of what they contain (`<field>_items`).
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getValues(): array
    {
        $rows = $this->getElement()->getValue();
        if (!is_array($rows)) {
            return [];
        }
        $rows = array_filter($rows, 'is_array');
        $products = $this->loadProducts($rows);
        $categories = $this->loadCategories($rows);
        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                $type = $this->getFieldType((string)$key);
                if ($type === 'products') {
                    $rows[$index][$key . '_items'] = array_map(function (int $id) use ($products): array {
                        $product = $this->describeProduct($products[$id] ?? null, $id);

                        return $this->listItem($id, $product['name'], $product['sku'], $product['image']);
                    }, $this->getIds($value));
                    continue;
                }
                if ($type === 'category' || $type === 'categories') {
                    $rows[$index][$key . '_items'] = array_map(fn (int $id): array => $this->listItem(
                        $id,
                        $categories[$id]['name'] ?? (string)__('Category ID %1 not found', (string)$id),
                        $categories[$id]['path'] ?? ''
                    ), $this->getIds($value));
                    continue;
                }
                if (!$this->isProductField((string)$key) || $value === '' || $value === null) {
                    continue;
                }
                // a deleted product keeps the row (and the stored id)
                foreach ($this->describeProduct($products[(int)$value] ?? null, $value) as $name => $text) {
                    $rows[$index][$key . '_' . $name] = $text;
                }
            }
        }

        return $this->decodeRowValues($rows);
    }

    /**
     * What the rows table shows of a product
     *
     * @param Product|null $product null when it was deleted
     * @param mixed $id
     * @return array{sku: string, name: string, image: string}
     */
    private function describeProduct(?Product $product, mixed $id): array
    {
        if ($product === null) {
            return ['sku' => '', 'name' => (string)__('Product ID %1 not found', (string)$id), 'image' => ''];
        }

        return [
            'sku' => (string)$product->getSku(),
            'name' => (string)$product->getName(),
            'image' => (string)$this->imageHelper->init($product, 'product_listing_thumbnail')->getUrl(),
        ];
    }

    /**
     * An entry of the list of a products, category or categories field (js/field/selection-list.js)
     *
     * @param int $id
     * @param string $name
     * @param string $detail
     * @param string $image
     * @return array{id: string, name: string, detail: string, image: string}
     */
    private function listItem(int $id, string $name, string $detail, string $image = ''): array
    {
        return ['id' => (string)$id, 'name' => $name, 'detail' => $detail, 'image' => $image];
    }

    /**
     * The name and path of the categories of all category and categories fields of the rows
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int, array{name: string, path: string}> by id
     */
    private function loadCategories(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                if (in_array($this->getFieldType((string)$key), ['category', 'categories'], true)) {
                    $ids[] = $this->getIds($value);
                }
            }
        }
        $ids = array_values(array_unique(array_merge([], ...$ids)));

        return $ids === [] ? [] : $this->categoryList->describe($ids);
    }

    /**
     * The ids of a products, category or categories field ("12,45,7")
     *
     * @param mixed $value
     * @return list<int>
     */
    private function getIds(mixed $value): array
    {
        $ids = is_scalar($value) ? array_map('intval', explode(',', (string)$value)) : [];

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    /**
     * The products of all product and products fields of the rows, in one query
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int, Product> by id
     */
    private function loadProducts(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                $rowIds = match (true) {
                    $this->getFieldType((string)$key) === 'products' => $this->getIds($value),
                    $this->isProductField((string)$key) && is_scalar($value) && (int)$value > 0 => [(int)$value],
                    default => [],
                };
                foreach ($rowIds as $id) {
                    $ids[$id] = $id;
                }
            }
        }
        if ($ids === []) {
            return [];
        }
        $products = [];
        $collection = $this->productCollectionFactory->create()
            ->addIdFilter(array_values($ids))
            ->addAttributeToSelect(['name', 'sku', 'thumbnail']);
        foreach ($collection->getItems() as $product) {
            if ($product instanceof Product) {
                $products[(int)$product->getId()] = $product;
            }
        }

        return $products;
    }

    /**
     * Is product field
     *
     * Whether a row key holds a product id: the fields the row class declares with type "product". Without row
     * definitions (a renderer used on its own), the keys named "product..." are product fields, except their display
     * keys "<field>_sku", "<field>_name" and "<field>_image".
     *
     * @param string $key
     * @return bool
     */
    protected function isProductField(string $key): bool
    {
        $fields = $this->getRows();
        if (is_array($fields) && $fields) {
            return is_array($fields[$key] ?? null) && ($fields[$key]['type'] ?? null) === 'product';
        }

        return str_starts_with($key, 'product')
            && !preg_match('/_(sku|name|image)$/', $key);
    }

    /**
     * The type the row class declares for a field
     *
     * @param string $key
     * @return string|null
     */
    private function getFieldType(string $key): ?string
    {
        $fields = $this->getRows();
        $type = is_array($fields) ? ($fields[$key]['type'] ?? null) : null;

        return is_string($type) ? $type : null;
    }

    /**
     * Decode row values
     *
     * Row values as the editor entered them: the stored values can be HTML-escaped (the CMS Widget element escapes text
     * parameters before saving), and the row templates escape them again for the form.
     *
     * @param array<int|string,array<string,mixed>> $rows
     * @return array<int|string, array<string, mixed>>
     */
    protected function decodeRowValues(array $rows): array
    {
        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $rows[$index][$key] = $this->fieldValue->decode($value);
                }
            }
        }
        return $rows;
    }

    /**
     * Escape description
     *
     * The description of a row field, translated (like the labels) and escaped except for simple formatting tags and
     * links. Any other tag shows as text when the description has no allowed tag, and is removed (its text kept) when
     * it has.
     *
     * @param mixed $description
     * @return string
     */
    public function escapeDescription($description): string
    {
        $description = (string)$description;
        if ($description !== '') {
            // phpcs:ignore Magento2.Translation.ConstantUsage -- the description is declared by the widget's row class
            $description = (string)__($description);
        }
        $tags = implode('|', self::DESCRIPTION_TAGS);
        if (preg_match('#<(?:' . $tags . ')(?:\s[^>]*)?/?>#i', $description)) {
            $html = (string)$this->_escaper->escapeHtml($description, self::DESCRIPTION_TAGS);
            if ($html !== '') {
                return $html;
            }
            // markup the escaper can't parse: show the text as written
        }

        return (string)$this->_escaper->escapeHtml($description);
    }

    /**
     * The input of a custom field type (row template or "Edit Row" modal)
     *
     * @param string $fieldName
     * @param string $type
     * @param string $parameterName
     * @param string $htmlId
     * @param string $htmlName
     * @param array<string,mixed> $data the field's definition
     * @param bool $isModal
     * @return string
     * @throws LocalizedException
     */
    public function addCustomField(
        $fieldName,
        $type,
        $parameterName,
        $htmlId,
        $htmlName,
        $data,
        bool $isModal = false
    ): string {
        foreach ($this->customFields as $fieldData) {
            if ($fieldData['type'] === $type) {
                if (!empty($data['source_model'])) {
                    $data['options'] = $this->getSourceOptions((string)$data['source_model']);
                }
                return $this->getLayout()
                    ->createBlock(Template::class, '', ['data' => ['template' => $fieldData['template']]])
                    ->addData([
                        'fieldName' => $fieldName,
                        'parameterName' => $parameterName,
                        'htmlId' => $htmlId,
                        'fieldData' => $data,
                        'htmlName' => $htmlName,
                        'isModal' => $isModal,
                    ])
                    ->toHtml();
            }
        }
        return '';
    }

    /**
     * The options of a source model, as the `options` key of a select field has them
     *
     * @param string $sourceModel class that implements Magento\Framework\Data\OptionSourceInterface
     * @return array<int|string, mixed> label by value; a group of options is an array, by the label of the group
     */
    private function getSourceOptions(string $sourceModel): array
    {
        $options = [];
        foreach ($this->sourceModelPool->get($sourceModel)->toOptionArray() as $option) {
            if (is_array($option['value'])) {
                $options[(string)$option['label']] = array_column($option['value'], 'label', 'value');
            } else {
                $options[(string)$option['value']] = $option['label'];
            }
        }

        return $options;
    }

    /**
     * The template of a table row (mage/template)
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $fields the row fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    public function getRepeaterTemplate(AbstractElement $element, array $fields, string $parameterName): string
    {
        return $this->renderRowTemplate($this->_repeaterTemplate, $element, $fields, $parameterName);
    }

    /**
     * The template of the "Edit Row" modal (mage/template)
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $fields the row fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    public function getRepeaterEditModalTemplate(AbstractElement $element, array $fields, string $parameterName): string
    {
        return $this->renderRowTemplate($this->_repeaterEditModalTemplate, $element, $fields, $parameterName);
    }

    /**
     * A row template rendered on one line
     *
     * @param string $template
     * @param AbstractElement $element
     * @param array<string,mixed> $fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    private function renderRowTemplate(
        string $template,
        AbstractElement $element,
        array $fields,
        string $parameterName
    ): string {
        $html = $this->getLayout()->createBlock(static::class, '', ['data' => ['template' => $template]])
            ->addData(['element' => $element, 'fields' => $fields, 'parameterName' => $parameterName])
            ->toHtml();

        return str_replace(["\r\n", "\n", "\r"], '', $html);
    }

    /**
     * The form a custom field type adds once per rows field (the product grid of product fields)
     *
     * @param BlockInterface $block the custom field's `mainFormHtmlBlock` (etc/adminhtml/di.xml)
     * @param string $id
     * @return string
     * @throws LocalizedException
     */
    public function getMainFormHtml(BlockInterface $block, string $id): string
    {
        $form = $this->getLayout()->createBlock($block::class);

        return method_exists($form, 'getMainFormHtml') ? (string)$form->getMainFormHtml($id) : '';
    }

    /**
     * Config of the TinyMCE editors of wysiwyg row fields
     *
     * @return array<string, mixed>
     */
    public function getWysiwygConfig(): array
    {
        return [
            'turn_on' => false,
            'turn_on_modal' => false,
            'height' => '300px',
            'plugins' => [],
            'tinymce' => [
                'toolbar' => 'undo redo | styleselect | fontsizeselect | lineheight | forecolor backcolor'
                    . ' | bold italic underline | alignleft aligncenter alignright | numlist bullist',
                'plugins' => 'advlist lists',
                'content_css' => [
                    $this->assetRepository->getUrl('mage/adminhtml/wysiwyg/tiny_mce/themes/ui.css'),
                    $this->assetRepository->getUrl('Magento_PageBuilder::css/source/form/element/tinymce.css'),
                ],
            ],
        ];
    }

    /**
     * The config of js/rows.js
     *
     * @param string $uniqId id of this rendering (product grid, "Edit Row" modal)
     * @return array<string, mixed>
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function getRowsConfig(string $uniqId): array
    {
        $element = $this->getElement();
        $rows = $this->getRows() ?: [];
        $parameterName = $this->getParameterName();
        // every row has an id, given by js/rows.js when the row is new
        $emptyRow = ['_id' => ''];
        $components = [];
        foreach ($rows as $fieldName => $rowData) {
            $emptyRow[(string)$fieldName] = '';
        }
        foreach ($this->customFields as $name => $customField) {
            $fields = [];
            foreach ($rows as $fieldName => $rowData) {
                if (($rowData['type'] ?? null) !== $customField['type']) {
                    continue;
                }
                $fields[] = (string)$fieldName;
                foreach ((array)($customField['dataTmpl'] ?? []) as $suffix) {
                    $emptyRow[$fieldName . $suffix] = '';
                }
            }
            $components[] = ['name' => (string)$name, 'component' => $customField['component'], 'fields' => $fields];
        }

        return [
            'htmlId' => $element->getHtmlId(),
            'uniqId' => $uniqId,
            'parameterName' => $parameterName,
            'editorId' => 'mageos_row_editor_' . $uniqId,
            'rowTemplate' => $this->getRepeaterTemplate($element, $rows, $parameterName),
            'editTemplate' => $this->getRepeaterEditModalTemplate($element, $rows, $parameterName),
            'emptyRow' => $emptyRow,
            'components' => $components,
            'addProductsField' => $this->getFirstProductField(),
            'productGridUrl' => $this->getUrl(
                'advanced_widget/product_widget/chooser',
                ['uniq_id' => 'mageos_product_selection_' . $uniqId, 'use_massaction' => 1]
            ),
            'categoryTreeUrl' => $this->getUrl('advanced_widget/category_widget/tree'),
            'rows' => array_values($this->getValues()),
            'uploadImageUrl' => $this->getUploadButtonOnClickActionUrl(),
            'mediaUrl' => $this->getMediaUrl(),
            'wysiwygConfig' => $this->getWysiwygConfig(),
        ];
    }
}
