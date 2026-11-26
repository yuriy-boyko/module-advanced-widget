<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Model;

use InvalidArgumentException;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\Data\Wysiwyg\Normalizer;
use Magento\Framework\Escaper;
use Magento\Framework\Filter\Template;
use Magento\Framework\Filter\Template\Tokenizer\Parameter;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Widget\Helper\Conditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RepeatableValueEncoderTest extends TestCase
{
    private Conditions $conditions;
    private RepeatableValueEncoder $encoder;

    protected function setUp(): void
    {
        $this->conditions = new Conditions(new Json(), new Normalizer());
        $this->encoder = new RepeatableValueEncoder($this->conditions, new Normalizer());
    }

    /**
     * Text an editor may type, including every character the Conditions encoding or the directive gives a meaning to.
     */
    public static function values(): array
    {
        return [
            'plain' => ['Plain text'],
            'pipe' => ['a|b'],
            'backtick' => ['a`b'],
            'caret brackets' => ['^[x^]'],
            'braces' => ['{x}'],
            'directive end' => ['a}}b'],
            'directive start' => ['{{media url="x"}}'],
            'double quote' => ['say "hi"'],
            'single quote' => ["it's"],
            'backslash' => ['C:\\path\\n'],
            'percent sequences' => ['100%25 and %41'],
            'html' => ['<p class="x">Hello <strong>bold</strong> &amp; <a href="https://e.x/?a=1&b=2">link</a></p>'],
            'newlines' => ["line one\nline two\r\n"],
            'unicode' => ['✓ é 日本'],
            'all together' => ['a|b `c` ^[d^] {e} }} "q" \'s\' <b>x</b> & y \\ %41 ✓'],
        ];
    }

    #[DataProvider('values')]
    public function testRoundTrip(string $value): void
    {
        $rows = [['title' => $value, 'other' => 'x'], ['title' => 'second']];

        $this->assertSame($rows, $this->encoder->decode($this->encoder->encode($rows)));
    }

    #[DataProvider('values')]
    public function testCoreConditionsDecodeReadsTheNewFormat(string $value): void
    {
        $rows = [['title' => $value]];

        $this->assertSame($rows, $this->conditions->decode($this->encoder->encode($rows)));
    }

    #[DataProvider('values')]
    public function testEncodedValueSurvivesDirectiveHtmlEscapingAndCoreParser(string $value): void
    {
        $rows = [['title' => $value]];
        $encoded = $this->encoder->encode($rows);
        $this->assertDoesNotMatchRegularExpression('/[&<>"\'%]|}}/', $encoded);

        $escaper = new Escaper();
        $directive = '{{widget type="X" repeatable_items="' . $escaper->escapeHtmlAttr($encoded, false) . '"}}';
        // Page Builder stores the directive as element text
        $stored = htmlspecialchars($directive, ENT_NOQUOTES, 'UTF-8', true);
        $this->assertSame(1, preg_match(Template::CONSTRUCTION_PATTERN, $stored, $match));
        $tokenizer = new Parameter();
        $tokenizer->setString($match[2]);
        $params = $tokenizer->tokenize();

        $this->assertSame($rows, $this->encoder->decode($params['repeatable_items']));
    }

    public function testDecodesValuesSavedWithThePreviousEncoding(): void
    {
        $rows = [['title' => 'Old <b>row</b> "quoted"', 'image' => 'wysiwyg/a.jpg']];
        $legacy = str_replace('"', '|', $this->conditions->encode($rows));

        $this->assertSame($rows, $this->encoder->decode($legacy));
    }

    public function testDecodePassesArraysThrough(): void
    {
        $rows = [['title' => 'from a widget instance']];

        $this->assertSame($rows, $this->encoder->decode($rows));
    }

    public function testDecodeOfAnEmptyValueGivesNoRows(): void
    {
        $this->assertSame([], $this->encoder->decode(''));
        $this->assertSame([], $this->encoder->decode(null));
    }

    public function testDecodeOfABrokenValueThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        // a backtick typed into a row before this fix
        $this->encoder->decode('[^[`title`:`tick a`b`^]]');
    }
}
