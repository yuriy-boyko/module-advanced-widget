<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\ViewModel;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The category of a `category` row field or the categories of a `categories` row field, in the current store view
 */
class CategoryData implements ArgumentInterface
{
    /**
     * Constructor
     *
     * @param CategoryRepositoryInterface $categoryRepository
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository
    ) {
    }

    /**
     * A category, also a disabled one
     *
     * @param int $id
     * @return CategoryInterface|null null when it doesn't exist
     */
    public function getCategoryById(int $id): ?CategoryInterface
    {
        if ($id <= 0) {
            return null;
        }
        try {
            return $this->categoryRepository->get($id);
        } catch (NoSuchEntityException $e) {
            return null;
        }
    }

    /**
     * The categories of a `categories` row field, in the stored order and without the ones that don't exist any more
     *
     * @param string $ids the stored value, e.g. "12,45,7"
     * @return list<CategoryInterface>
     */
    public function getCategoriesByIds(string $ids): array
    {
        $categories = [];
        foreach (array_unique(array_map('intval', explode(',', $ids))) as $id) {
            $category = $this->getCategoryById($id);
            if ($category !== null) {
                $categories[] = $category;
            }
        }

        return $categories;
    }
}
