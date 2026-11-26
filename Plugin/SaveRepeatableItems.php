<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Plugin;

use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\App\ObjectManager;
use Magento\Widget\Helper\Conditions;

class SaveRepeatableItems
{
    /**
     * @var RepeatableValueEncoder
     */
    protected RepeatableValueEncoder $encoder;

    /**
     * @param Conditions $conditions
     * @param RepeatableValueEncoder|null $encoder
     */
    public function __construct(
        protected Conditions $conditions,
        ?RepeatableValueEncoder $encoder = null
    ) {
        $this->encoder = $encoder ?: ObjectManager::getInstance()->get(RepeatableValueEncoder::class);
    }

    /**
     * Encodes the rows of repeatable parameters so they fit in the widget directive.
     *
     * @param \Magento\Widget\Model\Widget $subject
     * @param mixed $type
     * @param mixed $params
     * @param mixed $asIs
     * @return array
     */
    public function beforeGetWidgetDeclaration(
        \Magento\Widget\Model\Widget $subject,
        $type,
        $params = [],
        $asIs = true
    ): array {
        foreach ((array)$params as $name => $value) {
            if (str_contains((string)$name, 'repeatable_') && is_array($value)) {
                $params[$name] = $this->serialize($value);
            }
        }
        return [$type, $params, $asIs];
    }

    /**
     * @param array $value
     * @return string
     */
    public function serialize(array $value): string
    {
        return $this->encoder->encode($value);
    }
}
