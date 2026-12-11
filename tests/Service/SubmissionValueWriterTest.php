<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\Service;

use Doctrine\DBAL\Connection;
use Oneup\ContaoFormBundle\Service\FieldTypes;
use Oneup\ContaoFormBundle\Service\SubmissionValueWriter;
use PHPUnit\Framework\TestCase;

class SubmissionValueWriterTest extends TestCase
{
    public function testBuildsOneRowPerFieldOfAMultistepForm(): void
    {
        $links = [['name' => 'cv.pdf', 'url' => 'https://example.com/cv.pdf']];

        $tree = [
            [
                'name' => 'personal',
                'label' => 'Persönliche Daten',
                'children' => [
                    ['name' => 'lastname', 'label' => 'Nachname', 'text' => 'Muster', 'links' => []],
                    [
                        'name' => 'address',
                        'label' => 'Adresse',
                        'children' => [
                            ['name' => 'city', 'label' => 'Ort', 'text' => 'Bern', 'links' => []],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'files',
                'label' => 'Anhänge',
                'children' => [
                    ['name' => 'cv', 'label' => 'Lebenslauf', 'text' => 'files/cv.pdf', 'links' => $links],
                ],
            ],
        ];

        self::assertSame(
            [
                ['sorting' => 1, 'step' => 1, 'stepLabel' => 'Persönliche Daten', 'label' => 'Nachname', 'type' => 'text', 'value' => 'Muster'],
                ['sorting' => 2, 'step' => 1, 'stepLabel' => 'Persönliche Daten', 'label' => 'Adresse', 'type' => 'group', 'value' => ''],
                ['sorting' => 3, 'step' => 1, 'stepLabel' => 'Persönliche Daten', 'label' => 'Ort', 'type' => 'text', 'value' => 'Bern'],
                ['sorting' => 4, 'step' => 2, 'stepLabel' => 'Anhänge', 'label' => 'Lebenslauf', 'type' => 'file', 'value' => 'files/cv.pdf'],
            ],
            (new SubmissionValueWriter($this->createMock(Connection::class), $this->createMock(FieldTypes::class)))
                ->buildRows($tree, true, ['lastname' => 'text', 'city' => 'text', 'cv' => 'file']),
        );
    }

    public function testPutsAllFieldsOfAFormWithoutStepsIntoStepZero(): void
    {
        $tree = [
            ['name' => 'lastname', 'label' => 'Nachname', 'text' => 'Muster', 'links' => []],
            [
                'name' => 'address',
                'label' => 'Adresse',
                'children' => [
                    [
                        'name' => 'more',
                        'label' => 'Mehr',
                        'children' => [
                            ['name' => 'city', 'label' => 'Ort', 'text' => 'Bern', 'links' => []],
                        ],
                    ],
                ],
            ],
        ];

        self::assertSame(
            [
                ['sorting' => 1, 'step' => 0, 'stepLabel' => '', 'label' => 'Nachname', 'type' => 'text', 'value' => 'Muster'],
                ['sorting' => 2, 'step' => 0, 'stepLabel' => '', 'label' => 'Adresse', 'type' => 'group', 'value' => ''],
                ['sorting' => 3, 'step' => 0, 'stepLabel' => '', 'label' => 'Mehr', 'type' => 'group', 'value' => ''],
                ['sorting' => 4, 'step' => 0, 'stepLabel' => '', 'label' => 'Ort', 'type' => '', 'value' => 'Bern'],
            ],
            (new SubmissionValueWriter($this->createMock(Connection::class), $this->createMock(FieldTypes::class)))
                ->buildRows($tree, false, ['lastname' => 'text']),
        );
    }

    public function testInsertsTheRows(): void
    {
        $tree = [
            ['name' => 'lastname', 'label' => 'Nachname', 'text' => 'Muster', 'links' => []],
            ['name' => 'firstname', 'label' => 'Vorname', 'text' => 'Max', 'links' => []],
        ];

        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->with('SELECT isMultistep FROM tl_oneup_form WHERE id = ?', [10])
            ->willReturn('0')
        ;

        // All rows are written in one transaction
        $connection
            ->expects(self::once())
            ->method('transactional')
            ->willReturnCallback(static fn (\Closure $func): mixed => $func($connection))
        ;

        $inserted = [];

        $connection
            ->expects(self::exactly(2))
            ->method('insert')
            ->willReturnCallback(static function (string $table, array $data) use (&$inserted): int {
                $inserted[] = [$table, $data['pid'], $data['label'], $data['type']];

                return 1;
            })
        ;

        $fieldTypes = $this->createMock(FieldTypes::class);
        $fieldTypes->method('forForm')->with(10)->willReturn(['lastname' => 'text', 'firstname' => 'text']);

        (new SubmissionValueWriter($connection, $fieldTypes))->write(5, 10, $tree);

        self::assertSame(
            [
                ['tl_oneup_form_submission_value', 5, 'Nachname', 'text'],
                ['tl_oneup_form_submission_value', 5, 'Vorname', 'text'],
            ],
            $inserted,
        );
    }
}
