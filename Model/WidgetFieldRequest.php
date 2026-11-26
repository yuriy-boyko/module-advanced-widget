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
     * @param RequestInterface $request
     * @return bool
     */
    public static function isWidgetFieldRequest(RequestInterface $request): bool
    {
        return (string)$request->getParam(self::PARAM) !== '';
    }
}
