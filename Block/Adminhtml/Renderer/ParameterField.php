<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Adminhtml\Renderer;

use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Widget\Block\Adminhtml\Widget\Options;

/**
 * A row field as a widget parameter of its own (see Block\WidgetField\Field): a table with one row and one field, so
 * the field types work as in the rows. The field has the name of the parameter, and only its value is posted.
 */
class ParameterField extends Repeatable
{
    /**
     * @var string
     */
    protected $_template = 'MageOS_AdvancedWidget::widget/field/parameter.phtml';

    /**
     * @var string
     */
    protected string $_repeaterTemplate = 'MageOS_AdvancedWidget::widget/field/parameter/row.phtml';

    /**
     * The field of a parameter with its saved value
     *
     * @param AbstractElement $element the parameter in the widget form
     * @param array<string,mixed> $field the field's definition, as in a rows class
     * @return string
     * @throws LocalizedException
     */
    public function renderField(AbstractElement $element, array $field): string
    {
        $this->element = clone $element;
        $name = $this->getParameterName();
        $type = (string)($field['type'] ?? '');
        // the editor of the rows needs the "Edit Row" modal; a parameter uses Block\WidgetField\Wysiwyg
        if ($type === 'wysiwyg' || !in_array($type, array_column($this->customFields, 'type'), true)) {
            throw new LocalizedException(
                __('The widget parameter "%1" can\'t have the field type "%2".', $name, $type)
            );
        }
        $this->setData('rows', [$name => $field]);
        $default = $type === 'colorpicker' ? $this->getDefaultColor($field) : $field['default'] ?? '';
        $value = $this->isNewWidget($element) ? $default : $element->getData('value');
        $this->element->setData('value', [[$name => is_scalar($value) ? (string)$value : '']]);

        return $this->toHtml();
    }

    /**
     * Whether the widget form has no saved values yet; the value of a parameter is '' then, as when it was left empty
     *
     * @param AbstractElement $element
     * @return bool
     */
    private function isNewWidget(AbstractElement $element): bool
    {
        $options = $element->getForm()->getData('parent');

        return $options instanceof Options && !$options->getData('widget_values');
    }

    /**
     * The block of the field type's own form (the product grid of `product`), when it has one
     *
     * @param string $id
     * @param array<int,array<string,mixed>> $components of getRowsConfig()
     * @return string
     * @throws LocalizedException
     */
    public function getFieldFormHtml(string $id, array $components): string
    {
        $html = '';
        foreach ($components as $component) {
            $block = $this->customFields[$component['name']]['mainFormHtmlBlock'] ?? null;
            if ($block !== null && $component['fields'] !== []) {
                $html .= $this->getMainFormHtml($block, $id);
            }
        }

        return $html;
    }

    /**
     * The template of the field, with the name of the parameter instead of the name of a field in a row
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $fields
     * @param string $parameterName
     * @return string
     * @throws LocalizedException
     */
    public function getRepeaterTemplate(AbstractElement $element, array $fields, string $parameterName): string
    {
        $name = (string)$element->getName();

        return str_replace(
            $name . '[<%- data.index %>][' . $parameterName . ']',
            $name,
            parent::getRepeaterTemplate($element, $fields, $parameterName)
        );
    }

    /**
     * There is no "Edit Row" modal
     *
     * @param AbstractElement $element
     * @param array<string,mixed> $fields
     * @param string $parameterName
     * @return string
     */
    public function getRepeaterEditModalTemplate(AbstractElement $element, array $fields, string $parameterName): string
    {
        return '';
    }
}
