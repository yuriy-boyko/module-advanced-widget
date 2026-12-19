<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\ViewModel;

use MageOS\AdvancedWidget\Model\LinkParser;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Cms\Helper\Page as PageHelper;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The link of a `link` row field, in the current store view
 */
class LinkData implements ArgumentInterface
{
    /**
     * Schemes of a typed URL that give a link
     */
    private const SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * Constructor
     *
     * @param LinkParser $linkParser
     * @param ProductRepositoryInterface $productRepository
     * @param CategoryRepositoryInterface $categoryRepository
     * @param PageHelper $pageHelper
     * @param StoreManagerInterface $storeManager
     * @param UrlInterface $urlBuilder
     */
    public function __construct(
        private readonly LinkParser $linkParser,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly PageHelper $pageHelper,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    /**
     * The URL to print in href (escape it)
     *
     * @param mixed $value the stored value, e.g. "category:12"
     * @return string empty when there is no link, or its page, category or product has no page in this store view (any
     *     more): deleted, disabled, not in this website, or a product that is not visible
     */
    public function getUrl(mixed $value): string
    {
        $link = $this->linkParser->parse($value);
        if ($link === null) {
            return '';
        }
        try {
            return match ($link['type']) {
                LinkParser::TYPE_PRODUCT => $this->getProductUrl($link['id']),
                LinkParser::TYPE_CATEGORY => $this->getCategoryUrl($link['id']),
                LinkParser::TYPE_PAGE => (string)$this->pageHelper->getPageUrl((string)$link['id']),
                default => $this->getTypedUrl($link['url']),
            };
        } catch (NoSuchEntityException $e) {
            return '';
        }
    }

    /**
     * Whether the link opens in a new tab
     *
     * @param mixed $value the stored value
     * @return bool
     */
    public function isNewTab(mixed $value): bool
    {
        return $this->linkParser->parse($value)['newTab'] ?? false;
    }

    /**
     * Product URL
     *
     * @param int $id
     * @return string
     * @throws NoSuchEntityException
     */
    private function getProductUrl(int $id): string
    {
        $store = $this->storeManager->getStore();
        $product = $this->productRepository->getById($id, false, (int)$store->getId());
        $hasPage = $product instanceof Product
            && $product->isVisibleInCatalog()
            && $product->isVisibleInSiteVisibility()
            && in_array((int)$store->getWebsiteId(), array_map('intval', $product->getWebsiteIds()), true);

        return $hasPage ? (string)$product->getProductUrl() : '';
    }

    /**
     * Category URL
     *
     * @param int $id
     * @return string
     * @throws NoSuchEntityException
     */
    private function getCategoryUrl(int $id): string
    {
        $store = $this->storeManager->getStore();
        $category = $this->categoryRepository->get($id, (int)$store->getId());
        $hasPage = $category instanceof Category
            && $store instanceof Store
            && $category->getIsActive()
            // below the root category of this store, not the root itself
            && in_array((int)$store->getRootCategoryId(), array_map('intval', $category->getParentIds()), true);

        return $hasPage ? (string)$category->getUrl() : '';
    }

    /**
     * Typed URL
     *
     * A typed URL as it is; a path without a slash in front ("sale.html") is one of the current store
     *
     * @param string $url
     * @return string empty for a scheme that is not a link, e.g. "javascript:"
     */
    private function getTypedUrl(string $url): string
    {
        // browsers ignore control characters in a scheme ("java\nscript:")
        $url = (string)preg_replace('/[\x00-\x1f\x7f]+/', '', $url);
        if (preg_match('/^([^\/?#:]*):/', $url, $match)) {
            return in_array(strtolower($match[1]), self::SCHEMES, true) ? $url : '';
        }
        if ($url === '' || str_contains('/?#', $url[0])) {
            return $url;
        }
        $path = substr($url, 0, strcspn($url, '?#'));

        return $this->urlBuilder->getDirectUrl($path) . substr($url, strlen($path));
    }
}
