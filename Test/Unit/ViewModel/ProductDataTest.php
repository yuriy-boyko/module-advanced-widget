<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\ViewModel;

use MageOS\AdvancedWidget\ViewModel\ProductData;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class ProductDataTest extends TestCase
{
    /**
     * Product data
     *
     * @param ImageHelper $imageHelper
     * @param LoggerInterface|null $logger
     */
    private function productData(ImageHelper $imageHelper, ?LoggerInterface $logger = null): ProductData
    {
        $product = $this->getMockBuilder(Product::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(
            static fn (int $id) => $id === 1 ? $product : throw new NoSuchEntityException(__('no product'))
        );

        return new ProductData($repository, $imageHelper, $logger ?? $this->createStub(LoggerInterface::class));
    }

    /**
     * Test sets the requested image urls
     */
    public function testSetsTheRequestedImageUrls(): void
    {
        $imageHelper = $this->createMock(ImageHelper::class);
        $imageHelper->expects($this->once())->method('init')->with($this->anything(), 'product_page_image_small')
            ->willReturnSelf();
        $imageHelper->method('resize')->willReturnSelf();
        $imageHelper->method('getUrl')->willReturn('https://shop.test/small.jpg');

        $product = $this->productData($imageHelper)->getProductById(1, ['mageos_small_image', 'unknown']);
        $this->assertInstanceOf(Product::class, $product);

        $this->assertSame('https://shop.test/small.jpg', $product->getData('mageos_small_image'));
        $this->assertNull($product->getData('mageos_main_image'));
    }

    /**
     * Test A missing product gives null
     */
    public function testAMissingProductGivesNull(): void
    {
        $this->assertNull($this->productData($this->createStub(ImageHelper::class))->getProductById(2));
    }

    /**
     * Test an image that cannot be built is left empty and logged
     */
    public function testAnImageThatCannotBeBuiltIsLeftEmptyAndLogged(): void
    {
        $imageHelper = $this->createMock(ImageHelper::class);
        $imageHelper->method('init')->willReturnSelf();
        $imageHelper->method('resize')->willThrowException(new \RuntimeException('corrupt file'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(count(ProductData::IMAGES)))->method('error');

        $product = $this->productData($imageHelper, $logger)->getProductById(1);

        $this->assertInstanceOf(Product::class, $product);
        foreach (array_keys(ProductData::IMAGES) as $key) {
            $this->assertSame('', $product->getData($key));
        }
    }
}
