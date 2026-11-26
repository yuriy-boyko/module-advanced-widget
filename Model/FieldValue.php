<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Model;

use HTMLPurifier;
use HTMLPurifier_Config;
use Magento\Framework\Escaper;

/**
 * Prepares stored widget values for output.
 *
 * A value can reach the block HTML-escaped once or more: the Page Builder "CMS Widget" element escapes text parameters
 * before building the directive, and Page Builder stores the directive as text, which escapes it again. A widget inserted
 * another way (editor "Insert Widget", widget instances) arrives with fewer layers. decode() removes all of them.
 *
 * Limitation: an entity the editor typed on purpose (for example the text `&lt;`) is decoded too.
 */
class FieldValue
{
    /**
     * Upper bound of escaping layers that are removed.
     */
    private const MAX_LAYERS = 5;

    /**
     * @var HTMLPurifier|null
     */
    private ?HTMLPurifier $purifier = null;

    /**
     * @param Escaper $escaper
     * @param string $allowedHtml HTMLPurifier "HTML.Allowed" list of the HTML that html() keeps
     * @param string[] $allowedSchemes URI schemes allowed in links and images (relative URLs are always allowed)
     */
    public function __construct(
        protected Escaper $escaper,
        protected string $allowedHtml = 'p,br,div,span,strong,b,em,i,u,s,sub,sup,small,blockquote,pre,code,'
            . 'h1,h2,h3,h4,h5,h6,ul,ol,li,hr,table,thead,tbody,tfoot,tr,th[colspan|rowspan],td[colspan|rowspan],'
            . 'a[href|title|target|rel],img[src|alt|title|width|height],*[class|style]',
        protected array $allowedSchemes = ['http', 'https', 'mailto', 'tel']
    ) {
    }

    /**
     * The value as the editor entered it: every escaping layer removed. Escape it for the output context.
     *
     * @param mixed $value
     * @return string
     */
    public function decode(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = (string)$value;
        for ($i = 0; $i < self::MAX_LAYERS && str_contains($value, '&'); $i++) {
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decoded === $value) {
                break;
            }
            $value = $decoded;
        }

        return $value;
    }

    /**
     * Decoded HTML, sanitized against the allow-list (scripts, event handlers and unsafe URLs are removed).
     *
     * @param mixed $value
     * @param bool $sanitize false returns the decoded HTML as entered (only for trusted content)
     * @return string
     */
    public function html(mixed $value, bool $sanitize = true): string
    {
        $html = $this->decode($value);
        if (!$sanitize || trim($html) === '') {
            return $html;
        }

        return $this->getPurifier()->purify($html);
    }

    /**
     * Decoded plain text, escaped, with line breaks turned into `<br />`.
     *
     * @param mixed $value
     * @return string
     */
    public function textWithBreaks(mixed $value): string
    {
        return nl2br((string)$this->escaper->escapeHtml($this->decode($value)));
    }

    /**
     * @return HTMLPurifier
     */
    private function getPurifier(): HTMLPurifier
    {
        if ($this->purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('HTML.Allowed', $this->allowedHtml);
            $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
            $config->set('Attr.AllowedRel', ['nofollow', 'noopener', 'noreferrer']);
            $config->set('URI.AllowedSchemes', array_fill_keys($this->allowedSchemes, true));
            $this->purifier = new HTMLPurifier($config);
        }

        return $this->purifier;
    }
}
