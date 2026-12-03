<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Adminhtml\Renderer;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface as FormElementRenderer;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;
use Magento\Store\Model\Store;
use MageOS\AdvancedWidget\Model\FieldValue;
use Magento\Framework\App\ObjectManager;

class Repeatable extends Template implements FormElementRenderer
{

    /**
     * Tags a row field description can use.
     */
    private const DESCRIPTION_TAGS = ['a', 'b', 'strong', 'i', 'em', 'u', 'code', 'small', 'span', 'br', 'p', 'ul', 'ol', 'li'];

    /**
     * @var string
     */
    protected $_template = 'MageOS_AdvancedWidget::widget/field/rows/renderer.phtml';

    /**
     * @var string
     */
    protected string $_repeaterTemplate = 'MageOS_AdvancedWidget::widget/field/rows/renderer/repeater-template.phtml';

    /**
     * @var FieldValue
     */
    protected FieldValue $fieldValue;

    /**
     * @var string
     */
    protected string $_repeaterEditModalTemplate = 'MageOS_AdvancedWidget::widget/field/rows/renderer/repeater-edit-modal-template.phtml';

    /**
     * @param Context $context
     * @param Http $request
     * @param ProductRepositoryInterface $productRepository
     * @param CollectionFactory $productCollectionFactory
     * @param ImageHelper $imageHelper
     * @param array $customFields
     * @param array $data
     * @param FieldValue|null $fieldValue
     */
    public function __construct(
        protected Context $context,
        protected Http $request,
        protected ProductRepositoryInterface $productRepository,
        protected CollectionFactory $productCollectionFactory,
        protected ImageHelper $imageHelper,
        protected JsonSerializer $jsonSerializer,
        protected AssetRepository $assetRepository,
        protected array $customFields = [],
        array $data = [],
        ?FieldValue $fieldValue = null
    ) {
        parent::__construct($context, $data);
        $this->fieldValue = $fieldValue ?: ObjectManager::getInstance()->get(FieldValue::class);
    }

    /**
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element): string
    {
        $this->element = $element;
        return $this->toHtml();
    }

    /**
     * @return array
     */
    public function getCustomFields() {
        return $this->customFields;
    }

    /**
     * @return string
     * @throws LocalizedException
     */
    public function getAddButtonHtml(): string
    {
        $button = $this->getLayout()->createBlock(
            \Magento\Backend\Block\Widget\Button::class
        )->setData(
            [
                'label' => __('Add Row'),
                'onclick' => 'return window.' . $this->getElement()->getHtmlId() . 'RowsControl.addItem()',
                'class' => 'add'
            ]
        );
        $button->setName('add_row_item_button');
        return $button->toHtml();
    }

    /**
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
            ]
        );
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getMediaUrl(): string
    {
        return $this->_storeManager->getStore(Store::DEFAULT_STORE_ID)
            ->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
    }

    /**
     * @return AbstractElement
     */
    public function getElement(): AbstractElement
    {
        return $this->element;
    }

    /**
     * @return mixed|string
     */
    public function getParameterName()
    {
        $parameterName = (string)$this->element->getName();
        if (preg_match('/\[(.*?)\]/', $parameterName, $matches) && isset($matches[1])) {
            $parameterName = $matches[1];
        }

        return $parameterName;
    }

    /**
     * @return array|mixed
     * @throws NoSuchEntityException
     */
    public function getValues()
    {
        if (is_array($this->getElement()->getValue())) {
            $rows = $this->getElement()->getValue();
            foreach ($rows as $index => $row) {
                if (!is_array($row)) {
                    continue;
                }
                foreach ($row as $key => $value) {
                    if (!$this->isProductField((string)$key) || $value === '' || $value === null) {
                        continue;
                    }
                    try {
                        $product = $this->productRepository->getById((int)$value);
                        $rows[$index][$key . "_sku"] = $product->getSku();
                        $rows[$index][$key . "_name"] = $product->getName();
                        $rows[$index][$key . "_image"] = $this->imageHelper->init($product, 'product_listing_thumbnail')->getUrl();
                    } catch (\Exception $e) {
                        // keep the row (and the stored id): only the product is gone
                        $rows[$index][$key . "_sku"] = '';
                        $rows[$index][$key . "_name"] = (string)__('Product ID %1 not found', (string)$value);
                        $rows[$index][$key . "_image"] = '';
                    }
                }
            }
            $values = json_encode($rows);
            return $this->decodeRowValues(json_decode($values, true) ?: []);
        } else {
            $values = str_replace("'", '"', (string)$this->getElement()->getValue());
            return $this->decodeRowValues(json_decode(str_replace("&#039;", '"', $values), true) ?: []);
        }
    }

    /**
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
     * Row values as the editor entered them: the stored values can be HTML-escaped (the CMS Widget element escapes text
     * parameters before saving), and the row templates escape them again for the form.
     *
     * @param array $rows
     * @return array
     */
    protected function decodeRowValues(array $rows): array
    {
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $rows[$index][$key] = $this->fieldValue->decode($value);
                }
            }
        }
        return $rows;
    }

    /**
     * The description of a row field, escaped except for simple formatting tags and links. Any other tag shows as text
     * when the description has no allowed tag, and is removed (its text kept) when it has.
     *
     * @param mixed $description
     * @return string
     */
    public function escapeDescription($description): string
    {
        $description = (string)$description;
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
     * @param $fieldName
     * @param $type
     * @param $parameterName
     * @param $htmlId
     * @param $htmlName
     * @param $data
     * @param bool $isModal
     * @return string
     * @throws LocalizedException
     */
    public function addCustomField($fieldName, $type, $parameterName, $htmlId, $htmlName, $data, bool $isModal = false): string
    {
        foreach ($this->customFields as $fieldData) {
            if ($fieldData['type'] === $type) {
                return $this->getLayout()->createBlock(
                    Template::class
                )->setTemplate(
                    $fieldData['template']
                )->setData(
                    'fieldName', $fieldName
                )->setData(
                    'parameterName', $parameterName
                )->setData(
                    'htmlId', $htmlId
                )->setData(
                    'fieldData', $data
                )->setData(
                    'htmlName', $htmlName
                )->setData(
                    'isModal', $isModal
                )->toHtml();
            }
        }
        return '';
    }

    /**
     * @return mixed
     * @throws LocalizedException
     */
    public function getRepeaterTemplate($element, $fields, $parameterName)
    {
        $repeaterTemplate = $this->getLayout()->createBlock(
            $this::class
        )->setTemplate(
            $this->_repeaterTemplate
        )->setData(
            'element', $element
        )
        ->setData(
            'fields', $fields
        )
        ->setData(
            'parameterName', $parameterName
        );
        return str_replace(["\r\n", "\n", "\r"], '', $repeaterTemplate->toHtml());
    }

    /**
     * @return mixed
     * @throws LocalizedException
     */
    public function getRepeaterEditModalTemplate($element, $fields, $parameterName)
    {
        $repeaterEditModalTemplate = $this->getLayout()->createBlock(
            $this::class
        )->setTemplate(
            $this->_repeaterEditModalTemplate
        )->setData(
            'element', $element
        )
        ->setData(
            'fields', $fields
        )
        ->setData(
            'parameterName', $parameterName
        );
        return str_replace(["\r\n", "\n", "\r"], '', $repeaterEditModalTemplate->toHtml());
    }

    /**
     * @param $block
     * @param $id
     * @return mixed
     * @throws LocalizedException
     */
    public function getMainFormHtml($block, $id)
    {
        return $this->getLayout()->createBlock(
            $block::class
        )->getMainFormHtml($id);
    }

    public function getWysiwygConfig(): bool|string
    {
        $config =  [
            'turn_on' => false,
            'turn_on_modal' => false,
            'height' => "300px",
            'plugins' => [],
            'tinymce' => [
                'toolbar' => 'undo redo | styleselect | fontsizeselect | lineheight | forecolor backcolor | bold italic underline | alignleft aligncenter alignright | numlist bullist',
                'plugins' => implode(
                    ' ',
                    [
                        'advlist',
                        'lists',
                    ]
                ),
                'content_css' => [
                    $this->assetRepository->getUrl('mage/adminhtml/wysiwyg/tiny_mce/themes/ui.css'),
                    $this->assetRepository->getUrl('Magento_PageBuilder::css/source/form/element/tinymce.css')
                ]
            ],
        ];

        return $this->jsonSerializer->serialize($config);
    }
}
