<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use Magento\Framework\App\RequestInterface;

/**
 * The request parameter that marks a media gallery opened from a widget field.
 */
class WidgetFieldRequest
{
    public const PARAM = 'widget';
    public const VALUE = '1';

    /**
     * Query of the media gallery URL of a widget field: opened as an AJAX dialog, in the "wysiwyg" folder (base64 as
     * Magento encodes folder paths)
     */
    public const MEDIA_BROWSER_QUERY = ['isAjax' => 'true', 'current_tree_path' => 'd3lzaXd5Zw--'];

    /**
     * Whether the request comes from an image field of a widget
     *
     * @param RequestInterface $request
     * @return bool
     */
    // phpcs:ignore Magento2.Functions.StaticFunction -- a pure check of the request, shared by an observer and a plugin
    public static function isWidgetFieldRequest(RequestInterface $request): bool
    {
        return (string)$request->getParam(self::PARAM) !== '';
    }
}
