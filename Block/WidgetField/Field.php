<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\WidgetField;

use MageOS\AdvancedWidget\Block\Adminhtml\Renderer\ParameterField;
use Magento\Backend\Block\Template;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\LocalizedException;

/**
 * A field type of the repeatable rows as a widget parameter of its own: a link, a colour, several products...
 *
 * The item "field" of the block's data in widget.xml has the keys of a row field (`type`, `multiple`...). The value is
 * stored like in a row.
 */
class Field extends Template
{
    /**
     * Keys that are true or false; widget.xml gives them as text
     */
    private const FLAGS = ['multiple', 'searchable'];

    /**
     * Adds the field to the parameter
     *
     * @param AbstractElement $element
     * @return AbstractElement
     * @throws LocalizedException
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $field = (array)$this->getData('field');
        foreach (array_intersect(self::FLAGS, array_keys($field)) as $flag) {
            $field[$flag] = filter_var($field[$flag], FILTER_VALIDATE_BOOLEAN);
        }
        $field['label'] = (string)$element->getData('label');
        $field['required'] = (bool)$element->getData('required');

        /** @var ParameterField $renderer */
        $renderer = $this->getLayout()->createBlock(ParameterField::class);
        $html = $renderer->renderField($element, $field);
        // the parameter's own field (a label) would show the value as text next to the field
        $element->setValue(null);
        $element->setData('after_element_html', $html);

        return $element;
    }
}
