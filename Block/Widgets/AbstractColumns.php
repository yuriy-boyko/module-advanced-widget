<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Widgets;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Model\FieldValue;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;
use Magento\Widget\Helper\Conditions;

class AbstractColumns extends Template implements BlockInterface
{
    /**
     * @var FieldValue
     */
    protected FieldValue $fieldValue;

    /**
     * @var RepeatableValueEncoder
     */
    protected RepeatableValueEncoder $repeatableValueEncoder;

    /**
     * @param Conditions $conditionsHelper
     * @param Context $context
     * @param array $data
     * @param FieldValue|null $fieldValue
     * @param RepeatableValueEncoder|null $repeatableValueEncoder
     */
    public function __construct(
        protected Conditions $conditionsHelper,
        Context $context,
        array $data = [],
        ?FieldValue $fieldValue = null,
        ?RepeatableValueEncoder $repeatableValueEncoder = null
    ) {
        parent::__construct($context, $data);
        $this->fieldValue = $fieldValue ?: ObjectManager::getInstance()->get(FieldValue::class);
        $this->repeatableValueEncoder = $repeatableValueEncoder
            ?: ObjectManager::getInstance()->get(RepeatableValueEncoder::class);
    }

    /**
     * Rows of a repeatable parameter, each an array of `field => value`. String values are decoded (no escaping layers left):
     * escape them for the output context, or use getRowText() / getRowHtml(). A value that can't be decoded gives no rows
     * (logged) instead of breaking the page.
     *
     * @param string $name
     * @return array
     */
    public function getRepeatableField(string $name): array
    {
        try {
            $rows = $this->repeatableValueEncoder->decode($this->getData($name));
        } catch (InvalidArgumentException $e) {
            $this->_logger->warning(
                sprintf('MageOS_AdvancedWidget: the rows of "%s" could not be decoded: %s', $name, $e->getMessage())
            );
            return [];
        }
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                unset($rows[$index]);
                continue;
            }
            foreach ($row as $key => $value) {
                if (is_string($value)) {
                    $rows[$index][$key] = $this->fieldValue->decode($value);
                }
            }
        }
        return $rows;
    }

    /**
     * A text parameter as the editor entered it (TextArea, text): escape it for the output context.
     *
     * @param string $field
     * @return string
     */
    public function getText(string $field): string
    {
        return $this->fieldValue->decode($this->getData($field));
    }

    /**
     * A text parameter escaped for HTML, with its line breaks as `<br />` (TextArea).
     *
     * @param string $field
     * @return string
     */
    public function getTextWithBreaks(string $field): string
    {
        return $this->fieldValue->textWithBreaks($this->getData($field));
    }

    /**
     * An HTML parameter (WYSIWYG) ready to print: decoded and sanitized against the allow-list of FieldValue.
     *
     * @param string $field
     * @param bool $sanitize false returns the decoded HTML without sanitizing (only for trusted content)
     * @return string
     */
    public function getHtml(string $field, bool $sanitize = true): string
    {
        return $this->fieldValue->html($this->getData($field), $sanitize);
    }

    /**
     * A text value of a row from getRepeatableField(), escaped for HTML, with line breaks as `<br />`.
     *
     * @param array $row
     * @param string $key
     * @return string
     */
    public function getRowText(array $row, string $key): string
    {
        return $this->fieldValue->textWithBreaks($row[$key] ?? '');
    }

    /**
     * An HTML value of a row from getRepeatableField() (wysiwyg row field), sanitized and ready to print.
     *
     * @param array $row
     * @param string $key
     * @param bool $sanitize
     * @return string
     */
    public function getRowHtml(array $row, string $key, bool $sanitize = true): string
    {
        return $this->fieldValue->html($row[$key] ?? '', $sanitize);
    }

    /**
     * @param string $name
     * @return array
     * Returns an array of DataObject
     */
    public function getRepeatableFieldAsObject(string $name): array
    {
        $content = $this->getRepeatableField($name);

        if ($content && is_array($content)) {
            return array_map(
                function ($data) {
                    return new DataObject($data);
                },
                $content
            );
        }

        return $content;

    }

    /**
     * @return array
     */
    public function getConditions(): array
    {
        $conditions = $this->getData('conditions_encoded')
            ? $this->getData('conditions_encoded')
            : $this->getData('conditions');

        return $conditions ? $this->conditionsHelper->decode($conditions) : [];
    }

    /**
     * @param string $path
     * @return string
     * @throws NoSuchEntityException
     */
    public function getImageUrlByPath(string $path): string
    {
        return $this->_storeManager
                ->getStore()
                ->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . $path;
    }

    /**
     * @param string $imageField
     * @return string
     * @throws NoSuchEntityException
     */
    public function getImageUrl(string $imageField = 'image'): string
    {
        $url = (string)$this->getData($imageField);
        if (!$url) {
            return '';
        }

        if (!str_starts_with($url, $this->getMediaUrl())) {
            return $this->getMediaUrl() . '/' . $url;
        }

        return $url;
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getMediaUrl(): string
    {
        return $this->_storeManager
            ->getStore()
            ->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
    }

    /**
     * @param $urlLink
     * @return string
     */
    public function getPreparedUrl($urlLink): string
    {
        $urlLink = (string)$urlLink;
        $preparedLink = $urlLink;
        if (!str_contains($urlLink, 'http')) {
            $urlLink = explode('?', $urlLink);
            $preparedLink = $this->getUrl(trim($urlLink[0], '/'));
            if (!empty($urlLink[1])) {
                $preparedLink = rtrim($preparedLink, '/') . '?' . $urlLink[1];
            }
        }
        return $preparedLink;
    }

    /**
     * @param string $descriptionField
     * @return string
     */
    public function getPreparedDescription(string $descriptionField = 'description'): string
    {
        return str_replace('\EOL', '<br />', (string)$this->getData($descriptionField));
    }
}
