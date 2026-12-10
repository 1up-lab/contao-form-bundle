<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\EventListener\DataContainer;

use Oneup\ContaoFormBundle\EventListener\DataContainer\SubmissionValueLabelListener;
use PHPUnit\Framework\TestCase;

class SubmissionValueLabelListenerTest extends TestCase
{
    /**
     * @dataProvider rowProvider
     */
    public function testRendersTheRow(array $row, string $label, string $value): void
    {
        $row = [...['label' => 'Label', 'type' => 'text', 'value' => ''], ...$row];

        self::assertSame(
            '<div style="display:flex"><span style="width:30%;margin-right:10px"><strong>' . $label . '</strong></span><span>' . $value . '</span></div>',
            (new SubmissionValueLabelListener())->label($row),
        );
    }

    public static function rowProvider(): iterable
    {
        yield 'text' => [['label' => 'Vorname', 'value' => 'Max'], 'Vorname', 'Max'];
        yield 'empty value' => [[], 'Label', '–'];
        yield 'html label' => [['label' => 'I accept the <a href="/terms">terms</a>'], 'I accept the terms', '–'];
        yield 'escaped' => [['value' => '<b>Bold</b> & co'], 'Label', '&lt;b&gt;Bold&lt;/b&gt; &amp; co'];
    }

    public function testRendersAGroupAsSubHeading(): void
    {
        self::assertSame(
            '<div style="background:var(--panel-bg);padding:4px 8px;border-radius:var(--border-radius)"><strong>Adresse</strong></div>',
            (new SubmissionValueLabelListener())->label(['label' => '<b>Adresse</b>', 'type' => 'group', 'value' => '']),
        );
    }

    public function testUsesTheStepLabelAsGroupHeader(): void
    {
        $listener = new SubmissionValueLabelListener();

        self::assertSame('Schritt &lt;1&gt;', $listener->group('1', 0, 'step', ['stepLabel' => 'Schritt <1>']));
        self::assertSame('', $listener->group('0', 0, 'step', ['stepLabel' => '']));
    }
}
