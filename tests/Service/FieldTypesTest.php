<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\Service;

use Doctrine\DBAL\Connection;
use Oneup\ContaoFormBundle\Service\FieldTypes;
use PHPUnit\Framework\TestCase;

class FieldTypesTest extends TestCase
{
    public function testCollectsTheTypesOfAllFieldsOfAForm(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchAllAssociative')
            ->willReturn([
                ['id' => '1', 'pid' => '10', 'ptable' => 'tl_oneup_form', 'alias' => 'step1', 'type' => 'step'],
                ['id' => '2', 'pid' => '1', 'ptable' => 'tl_oneup_form_field', 'alias' => 'email', 'type' => 'email'],
                ['id' => '3', 'pid' => '1', 'ptable' => 'tl_oneup_form_field', 'alias' => 'address', 'type' => 'group'],
                ['id' => '4', 'pid' => '3', 'ptable' => 'tl_oneup_form_field', 'alias' => 'city', 'type' => 'text'],
                ['id' => '5', 'pid' => '99', 'ptable' => 'tl_oneup_form', 'alias' => 'other', 'type' => 'text'],
            ])
        ;

        self::assertSame(
            ['step1' => 'step', 'email' => 'email', 'address' => 'group', 'city' => 'text'],
            (new FieldTypes($connection))->forForm(10),
        );
    }
}
