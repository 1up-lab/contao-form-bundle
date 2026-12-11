<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\EventListener\DataContainer;

use Oneup\ContaoFormBundle\EventListener\DataContainer\SubmissionValueLabelListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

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
            $this->listener()->label($row),
        );
    }

    public static function rowProvider(): iterable
    {
        yield 'text' => [['label' => 'Vorname', 'value' => 'Max'], 'Vorname', 'Max'];
        yield 'empty value' => [[], 'Label', '–'];
        yield 'html label' => [['label' => 'I accept the <a href="/terms">terms</a>'], 'I accept the terms', '–'];
        yield 'escaped' => [['value' => '<b>Bold</b> & co'], 'Label', '&lt;b&gt;Bold&lt;/b&gt; &amp; co'];
        yield 'stored files' => [['type' => 'file', 'value' => 'files/up/a.pdf, files/up/c.pdf'], 'Label', '<a href="/popup/files/up/a.pdf">a.pdf</a>, <a href="/popup/files/up/c.pdf">c.pdf</a>'];
        yield 'file not stored' => [['type' => 'file', 'value' => 'a.pdf'], 'Label', 'a.pdf'];
    }

    public function testRendersAGroupAsSubHeading(): void
    {
        self::assertSame(
            '<div style="background:var(--panel-bg);padding:4px 8px;border-radius:var(--border-radius)"><strong>Adresse</strong></div>',
            $this->listener()->label(['label' => '<b>Adresse</b>', 'type' => 'group', 'value' => '']),
        );
    }

    public function testUsesTheStepLabelAsGroupHeader(): void
    {
        $listener = $this->listener();

        self::assertSame('Schritt &lt;1&gt;', $listener->group('1', 0, 'step', ['stepLabel' => 'Schritt <1>']));
        self::assertSame('', $listener->group('0', 0, 'step', ['stepLabel' => '']));
    }

    private function listener(): SubmissionValueLabelListener
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator
            ->method('generate')
            ->willReturnCallback(static fn (string $route, array $parameters): string => '/popup/' . base64_decode($parameters['src'], true))
        ;

        return new SubmissionValueLabelListener($urlGenerator, 'files');
    }
}
