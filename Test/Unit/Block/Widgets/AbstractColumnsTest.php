<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Test\Unit\Block\Widgets;

use MageOS\AdvancedWidget\Block\Widgets\AbstractColumns;
use MageOS\AdvancedWidget\Model\FieldValue;
use MageOS\AdvancedWidget\Model\RepeatableValueEncoder;
use Magento\Framework\Data\Wysiwyg\Normalizer;
use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Helper\Conditions;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AbstractColumnsTest extends TestCase
{
    private RepeatableValueEncoder $encoder;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $conditions = new Conditions(new Json(), new Normalizer());
        $this->encoder = new RepeatableValueEncoder($conditions, new Normalizer());
        $this->logger = $this->createStub(LoggerInterface::class);
    }

    private function block(array $data): AbstractColumns
    {
        $context = $this->createStub(Context::class);
        $context->method('getLogger')->willReturn($this->logger);
        $context->method('getEscaper')->willReturn(new Escaper());

        return (new ObjectManager($this))->getObject(AbstractColumns::class, [
            'conditionsHelper' => new Conditions(new Json(), new Normalizer()),
            'context' => $context,
            'data' => $data,
            'fieldValue' => new FieldValue(new Escaper()),
            'repeatableValueEncoder' => $this->encoder,
        ]);
    }

    public function testRepeatableFieldDecodesRowsAndEscapingLayers(): void
    {
        $block = $this->block([
            'repeatable_items' => $this->encoder->encode([
                ['title' => 'a|b `c`', 'html' => '&lt;p&gt;Hi&lt;/p&gt;', 'nested' => ['x']],
            ]),
        ]);

        $this->assertSame(
            [['title' => 'a|b `c`', 'html' => '<p>Hi</p>', 'nested' => ['x']]],
            $block->getRepeatableField('repeatable_items')
        );
    }

    public function testRepeatableFieldOfAWidgetInstanceArray(): void
    {
        $block = $this->block(['repeatable_items' => [['title' => 'Tom &amp; Jerry']]]);

        $this->assertSame([['title' => 'Tom & Jerry']], $block->getRepeatableField('repeatable_items'));
    }

    public function testUndecodableRowsAreLoggedAndGiveNoRows(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->logger->expects($this->once())->method('warning');
        $block = $this->block(['repeatable_items' => '[^[`title`:`tick a`b`^]]']);

        $this->assertSame([], $block->getRepeatableField('repeatable_items'));
    }

    public function testTextAndHtmlHelpers(): void
    {
        $block = $this->block([
            'body_textarea' => "Line &amp;lt;b&amp;gt;one&amp;lt;/b&amp;gt;\nline two",
            'body_wysiwyg' => '&amp;lt;p&amp;gt;Hi &amp;lt;strong&amp;gt;you&amp;lt;/strong&amp;gt;&amp;lt;script&amp;gt;x&amp;lt;/script&amp;gt;&amp;lt;/p&amp;gt;',
        ]);

        $this->assertSame("Line <b>one</b>\nline two", $block->getText('body_textarea'));
        $this->assertSame("Line &lt;b&gt;one&lt;/b&gt;<br />\nline two", $block->getTextWithBreaks('body_textarea'));
        $this->assertSame('<p>Hi <strong>you</strong></p>', $block->getHtml('body_wysiwyg'));
        $this->assertSame('', $block->getText('missing'));
    }

    public function testRowHelpers(): void
    {
        $block = $this->block([]);
        $row = ['text' => "a <b>\nb", 'html' => '<p onclick="x()">Hi</p>'];

        $this->assertSame("a &lt;b&gt;<br />\nb", $block->getRowText($row, 'text'));
        $this->assertSame('<p>Hi</p>', $block->getRowHtml($row, 'html'));
        $this->assertSame('', $block->getRowHtml($row, 'missing'));
    }
}
