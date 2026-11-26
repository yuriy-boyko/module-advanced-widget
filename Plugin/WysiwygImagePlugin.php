<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Plugin;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Cms\Block\Adminhtml\Wysiwyg\Images\Content as WysiwygImageContent;
use Magento\Framework\App\RequestInterface;

/**
 * Sends the media gallery "insert" of the widget fields to this module's controller.
 *
 * Only media galleries opened from a widget field carry the `widget` request parameter
 * (see WidgetFieldRequest); every other editor keeps Magento's own insert.
 */
class WysiwygImagePlugin
{
    /**
     * @param RequestInterface $request
     */
    public function __construct(
        protected RequestInterface $request
    ) {
    }

    /**
     * @param WysiwygImageContent $subject
     * @param callable $proceed
     * @return string
     */
    public function aroundGetOnInsertUrl(
        WysiwygImageContent $subject,
        callable $proceed
    ): string {
        if (!WidgetFieldRequest::isWidgetFieldRequest($this->request)) {
            return $proceed();
        }

        return $subject->getUrl(
            'advanced_widget/image/chooser',
            [WidgetFieldRequest::PARAM => WidgetFieldRequest::VALUE]
        );
    }
}
