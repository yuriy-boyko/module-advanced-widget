<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Adminhtml\Product\Widget\Grid\Column\Renderer;

use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;

/**
 * Thumbnail of a product in the product grid of the rows fields (the grid loads the thumbnail attribute, see Chooser)
 */
class Image extends AbstractRenderer
{
    /**
     * @param Context $context
     * @param ImageHelper $imageHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        protected ImageHelper $imageHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @param DataObject $row
     * @return string
     */
    public function render(DataObject $row): string
    {
        if (!$row instanceof Product) {
            return '';
        }
        $imageUrl = (string)$this->imageHelper->init($row, 'product_listing_thumbnail')->getUrl();
        if ($imageUrl === '') {
            return '';
        }

        return '<img src="' . $this->escapeUrl($imageUrl) . '" width="75" height="75" alt="'
            . $this->escapeHtmlAttr((string)$row->getName()) . '"/>';
    }
}
