<?php

namespace MageOS\AdvancedWidget\Block\WidgetField;

use MageOS\AdvancedWidget\Model\WidgetFieldRequest;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Cms\Model\Wysiwyg\Config;
use Magento\Framework\DataObject;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Factory;

class Wysiwyg extends Template
{
    /**
     * @var Factory
     */
    private Factory $factoryElement;
    /**
     * @var Config
     */
    private Config $wysiwygConfig;

    /**
     * @param Context $context
     * @param Factory $factoryElement
     * @param Config $wysiwygConfig
     * @param array $data
     */
    public function __construct(
        Context $context,
        Factory $factoryElement,
        Config $wysiwygConfig,
        $data = []
    ) {
        $this->factoryElement = $factoryElement;
        $this->wysiwygConfig = $wysiwygConfig;
        parent::__construct($context, $data);
    }

    /**
     * Prepare chooser element HTML
     *
     * @param AbstractElement $element Form Element
     * @return AbstractElement
     */
    public function prepareElementHtml(AbstractElement $element): AbstractElement
    {
        $editor = $this->factoryElement->create('editor', ['data' => $element->getData()])
            ->setLabel('')
            ->setWysiwyg(true)
            ->setConfig($this->getEditorConfig())
            ->setForceLoad(true)
            ->setForm($element->getForm());

        if ($element->getRequired()) {
            $editor->addClass('required-entry');
        }

        $element->setData(
            'after_element_html',
            $this->_getAfterElementHtml() . $editor->getElementHtml()
        );

        return $element;
    }

    /**
     * Editor config whose media gallery inserts images the way a widget parameter can store them.
     *
     * @return DataObject
     */
    protected function getEditorConfig(): DataObject
    {
        $config = $this->wysiwygConfig->getConfig([
            'add_variables' => true,
            'add_widgets' => false,
            'add_images' => true
        ]);
        $browserUrl = (string)$config->getData('files_browser_window_url');
        if (str_contains($browserUrl, '/wysiwyg_images/')) {
            $config->setData('files_browser_window_url', $this->getUrl(
                'cms/wysiwyg_images/index',
                [WidgetFieldRequest::PARAM => WidgetFieldRequest::VALUE]
            ));
        }

        return $config;
    }

    /**
     * @return string
     */
    protected function _getAfterElementHtml(): string
    {
        $html = <<<HTML
            <style>
                .admin__field-control.control .control-value {
                    display: none !important;
                }
            </style>
        HTML;

        return $html;
    }
}
