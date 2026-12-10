<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\Service;

use Oneup\ContaoFormBundle\ExpressionLanguage\SubmissionTitleLanguage;
use Oneup\ContaoFormBundle\File\StoredFiles;
use Oneup\ContaoFormBundle\Service\SubmissionData;
use Oneup\ContaoFormBundle\Service\SubmissionTitle;
use Oneup\ContaoFormBundle\Service\ValueFormatter;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class SubmissionTitleTest extends TestCase
{
    private const DATA = [
        'lastname' => 'Muster',
        'firstname' => 'Max',
        'e-mail' => 'max@example.com',
        'company' => '',
        'courses' => ['Course A', 'Course B'],
        'html' => '<b>Bold</b>',
    ];

    /**
     * @dataProvider expressionProvider
     */
    public function testGeneratesTheTitle(string $expression, string $expected): void
    {
        self::assertSame($expected, $this->createTitle()->generate($expression, self::DATA, new StoredFiles()));
    }

    public static function expressionProvider(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'whitespace' => ['  ', ''];
        yield 'single field' => ['data.lastname', 'Muster'];
        yield 'concatenation' => ['data.firstname ~ " · " ~ data.lastname', 'Max · Muster'];
        yield 'missing fields are empty' => ['data.lastname ~ data.missing ~ data["missing-too"]', 'Muster'];
        yield 'list value' => ['data.courses', 'Course A, Course B'];
        yield 'condition' => ['data.company ? data.company : data.lastname', 'Muster'];
        yield 'invalid expression' => ['data.lastname ~', ''];
        yield 'escaped' => ['data.html', '&lt;b&gt;Bold&lt;/b&gt;'];
    }

    public function testGeneratesTheTitleFromAStoredSubmission(): void
    {
        $values = [
            [
                'name' => 'step1',
                'label' => 'Step 1',
                'children' => [
                    ['name' => 'lastname', 'label' => 'Last name', 'text' => 'Muster', 'links' => []],
                    ['name' => 'firstname', 'label' => 'First name', 'text' => 'Max', 'links' => []],
                ],
            ],
            [
                'name' => 'step2',
                'label' => 'Step 2',
                'children' => [
                    ['name' => 'e-mail', 'label' => 'E-mail', 'text' => 'max@example.com', 'links' => []],
                ],
            ],
        ];

        self::assertSame(
            'Muster Max max@example.com',
            $this->createTitle()->fromSubmission('data.lastname ~ " " ~ data.firstname ~ " " ~ data["e-mail"]', ['data' => json_encode($values)]),
        );
    }

    public function testReturnsAnEmptyTitleForInvalidSubmissionData(): void
    {
        self::assertSame('', $this->createTitle()->fromSubmission('data.lastname', ['data' => '{']));
    }

    private function createTitle(): SubmissionTitle
    {
        return new SubmissionTitle(
            new SubmissionTitleLanguage(),
            new ValueFormatter($this->createMock(TranslatorInterface::class)),
            new SubmissionData(),
        );
    }
}
