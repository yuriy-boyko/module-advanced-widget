<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Controller\Adminhtml\Image;

use Magento\Backend\App\Action\Context;
use Magento\Cms\Model\Wysiwyg\Images\GetInsertImageContent;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Registry;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class Chooser extends \Magento\Cms\Controller\Adminhtml\Wysiwyg\Images\OnInsert
{

    /**
     * @param Context $context
     * @param Registry $coreRegistry
     * @param RawFactory $resultRawFactory
     * @param GetInsertImageContent $getInsertImageContent
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        RawFactory $resultRawFactory,
        private GetInsertImageContent $getInsertImageContent,
        protected StoreManagerInterface $storeManager
    ) {
        parent::__construct($context, $coreRegistry, $resultRawFactory, $getInsertImageContent);
    }

    /**
     * Returns the inserted image the way a widget parameter stores it.
     *
     * An image path becomes root-relative (`/media/wysiwyg/a.jpg`); in an `<img>` tag (editor in textarea
     * mode) the store URL becomes `/` as well. URLs on another host (a CDN media URL) are kept.
     *
     * @return Raw
     * @throws NoSuchEntityException
     */
    public function execute(): Raw
    {
        $data = $this->getRequest()->getParams();
        $renderAsTag = (bool)($data['as_is'] ?? false);
        $content = (string)$this->getInsertImageContent->execute(
            (string)($data['filename'] ?? ''),
            (bool)($data['force_static_path'] ?? false),
            $renderAsTag,
            isset($data['store']) ? (int)$data['store'] : null
        );

        return $this->resultRawFactory->create()->setContents($this->toWidgetValue($content, $renderAsTag));
    }

    /**
     * @param string $content
     * @param bool $renderAsTag
     * @return string
     * @throws NoSuchEntityException
     */
    protected function toWidgetValue(string $content, bool $renderAsTag): string
    {
        $baseUrls = array_unique([
            $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_WEB, true),
            $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_WEB, false),
        ]);

        if ($renderAsTag) {
            return str_replace($baseUrls, '/', $content);
        }
        foreach ($baseUrls as $baseUrl) {
            if (str_starts_with($content, $baseUrl)) {
                return '/' . ltrim(substr($content, strlen($baseUrl)), '/');
            }
        }
        if (preg_match('#^([a-z][a-z0-9+.-]*:)?//#i', $content)) {
            return $content;
        }

        return '/' . ltrim($content, '/');
    }
}
