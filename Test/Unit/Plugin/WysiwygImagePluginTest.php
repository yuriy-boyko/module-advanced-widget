<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Plugin;

use MageOS\AdvancedWidget\Plugin\WysiwygImagePlugin;
use Magento\Cms\Block\Adminhtml\Wysiwyg\Images\Content;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\TestCase;

class WysiwygImagePluginTest extends TestCase
{
    private function plugin(?string $widgetParam): WysiwygImagePlugin
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['widget', null, $widgetParam]]);

        return new WysiwygImagePlugin($request);
    }

    private function content(): Content
    {
        $content = $this->createStub(Content::class);
        $content->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params) => $route . '?' . http_build_query($params)
        );

        return $content;
    }

    /**
     * CMS pages, blocks, product descriptions and Page Builder open the gallery without the parameter and must keep
     * Magento's own insert ({{media url}} directives, store setting for static URLs).
     */
    public function testOtherEditorsKeepMagentosInsert(): void
    {
        $url = $this->plugin(null)->aroundGetOnInsertUrl($this->content(), static fn () => 'cms/wysiwyg_images/onInsert');

        $this->assertSame('cms/wysiwyg_images/onInsert', $url);
    }

    public function testWidgetFieldsUseTheModulesInsert(): void
    {
        $url = $this->plugin('1')->aroundGetOnInsertUrl($this->content(), static fn () => 'cms/wysiwyg_images/onInsert');

        $this->assertSame('advanced_widget/image/chooser?widget=1', $url);
    }
}
