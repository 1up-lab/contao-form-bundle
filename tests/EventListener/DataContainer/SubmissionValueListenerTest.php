<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\EventListener\DataContainer;

use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Oneup\ContaoFormBundle\EventListener\DataContainer\SubmissionValueListener;
use Oneup\ContaoFormBundle\Service\SubmissionData;
use Oneup\ContaoFormBundle\Service\SubmissionValueWriter;
use PHPUnit\Framework\TestCase;

class SubmissionValueListenerTest extends TestCase
{
    public function testWritesTheValuesOfASubmissionWithoutValues(): void
    {
        $tree = [['name' => 'lastname', 'label' => 'Nachname', 'text' => 'Muster', 'links' => []]];

        $connection = $this->createMock(Connection::class);
        $connection->method('fetchOne')->willReturn('0');
        $connection
            ->method('fetchAssociative')
            ->with('SELECT pid, data FROM tl_oneup_form_submission WHERE id = ?', [5])
            ->willReturn(['pid' => '10', 'data' => json_encode($tree)])
        ;

        $writer = $this->createMock(SubmissionValueWriter::class);
        $writer->expects(self::once())->method('write')->with(5, 10, $tree);

        (new SubmissionValueListener($connection, new SubmissionData(), $writer))($this->createDataContainer(5));
    }

    public function testDoesNothingIfTheSubmissionHasValues(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchOne')->willReturn('3');
        $connection->expects(self::never())->method('fetchAssociative');

        $writer = $this->createMock(SubmissionValueWriter::class);
        $writer->expects(self::never())->method('write');

        (new SubmissionValueListener($connection, new SubmissionData(), $writer))($this->createDataContainer(5));
    }

    private function createDataContainer(int $currentPid): DataContainer
    {
        $dc = $this->createMock(DataContainer::class);
        $dc->method('__get')->with('currentPid')->willReturn($currentPid);

        return $dc;
    }
}
