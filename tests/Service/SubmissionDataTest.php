<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\Service;

use Oneup\ContaoFormBundle\Service\SubmissionData;
use PHPUnit\Framework\TestCase;

class SubmissionDataTest extends TestCase
{
    /**
     * @dataProvider invalidDataProvider
     */
    public function testReturnsNothingForInvalidData(array $row): void
    {
        self::assertSame([], (new SubmissionData())->flat($row));
    }

    public static function invalidDataProvider(): iterable
    {
        yield 'missing' => [[]];
        yield 'invalid json' => [['data' => '{']];
        yield 'scalar' => [['data' => '"text"']];
    }

    public function testDecodesTheTree(): void
    {
        $values = [['name' => 'lastname', 'label' => 'Nachname', 'text' => 'Muster', 'links' => []]];

        self::assertSame($values, (new SubmissionData())->tree(['data' => json_encode($values)]));
        self::assertSame([], (new SubmissionData())->tree(['data' => '{']));
    }

    public function testFlattensStepsAndGroups(): void
    {
        $values = [
            [
                'name' => 'step1',
                'label' => 'Step 1',
                'children' => [
                    ['name' => 'lastname', 'label' => 'Last name', 'text' => 'Muster', 'links' => []],
                    [
                        'name' => 'contact',
                        'label' => 'Contact',
                        'children' => [
                            ['name' => 'e-mail', 'label' => 'E-mail', 'text' => 'max@example.com', 'links' => []],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'step2',
                'label' => 'Step 2',
                'children' => [
                    ['name' => '2026', 'label' => 'Numeric alias', 'text' => 'yes', 'links' => []],
                    ['name' => 'remarks', 'label' => 'Remarks', 'text' => '', 'links' => []],
                ],
            ],
        ];

        self::assertSame(
            [
                'lastname' => 'Muster',
                'e-mail' => 'max@example.com',
                2026 => 'yes',
                'remarks' => '',
            ],
            (new SubmissionData())->flat(['data' => json_encode($values)]),
        );
    }

    public function testLastValueWinsOnDuplicateAliases(): void
    {
        $values = [
            ['name' => 'a', 'label' => 'A', 'children' => [['name' => 'email', 'label' => 'E-mail', 'text' => 'first@example.com']]],
            ['name' => 'b', 'label' => 'B', 'children' => [['name' => 'email', 'label' => 'E-mail', 'text' => 'second@example.com']]],
        ];

        self::assertSame(['email' => 'second@example.com'], (new SubmissionData())->flat(['data' => json_encode($values)]));
    }
}
