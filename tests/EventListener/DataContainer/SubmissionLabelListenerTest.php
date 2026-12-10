<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Tests\EventListener\DataContainer;

use Doctrine\DBAL\Connection;
use Oneup\ContaoFormBundle\EventListener\DataContainer\SubmissionLabelListener;
use Oneup\ContaoFormBundle\ExpressionLanguage\SubmissionTitleLanguage;
use Oneup\ContaoFormBundle\Service\SubmissionData;
use Oneup\ContaoFormBundle\Service\SubmissionTitle;
use Oneup\ContaoFormBundle\Service\ValueFormatter;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class SubmissionLabelListenerTest extends TestCase
{
    public function testBuildsTheLabelFromTheFormsExpression(): void
    {
        $listener = $this->createListener(['1' => 'data.lastname ~ " " ~ data.firstname ~ " " ~ data["e-mail"]']);

        self::assertSame(
            'Muster Max max@example.com',
            $this->label($listener, $this->row(1, 'Stored title')),
        );
    }

    public function testFallsBackToTheStoredTitle(): void
    {
        $listener = $this->createListener(['1' => '']);

        self::assertSame(
            'Stored title',
            $this->label($listener, $this->row(1, 'Stored title')),
        );
    }

    public function testFallsBackToTheStoredTitleForADeletedForm(): void
    {
        $listener = $this->createListener([]);

        self::assertSame(
            'Stored title',
            $this->label($listener, $this->row(1, 'Stored title')),
        );
    }

    public function testFallsBackWhenNoReferencedFieldHasAValue(): void
    {
        $listener = $this->createListener(['1' => 'data.missing']);

        self::assertSame(
            'Stored title',
            $this->label($listener, $this->row(1, 'Stored title')),
        );
    }

    /**
     * @param array<string, string> $expressions form id => submissionTitle
     */
    private function createListener(array $expressions): SubmissionLabelListener
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchOne')
            ->willReturnCallback(static fn (string $query, array $params): string|false => $expressions[(string) $params[0]] ?? false)
        ;

        return new SubmissionLabelListener($connection, $this->createTitle());
    }

    private function createTitle(): SubmissionTitle
    {
        return new SubmissionTitle(
            new SubmissionTitleLanguage(),
            new ValueFormatter($this->createMock(TranslatorInterface::class)),
            new SubmissionData(),
        );
    }

    private function row(int $pid, string $title): array
    {
        $values = [
            [
                'name' => 'step1',
                'label' => 'Step 1',
                'children' => [
                    ['name' => 'lastname', 'label' => 'Last name', 'text' => 'Muster', 'links' => []],
                    ['name' => 'firstname', 'label' => 'First name', 'text' => 'Max', 'links' => []],
                    ['name' => 'e-mail', 'label' => 'E-mail', 'text' => 'max@example.com', 'links' => []],
                ],
            ],
        ];

        return ['id' => 42, 'pid' => $pid, 'title' => $title, 'data' => json_encode($values)];
    }

    private function label(SubmissionLabelListener $listener, array $row): string
    {
        // Contao passes its default label, i.e. the stored title
        return $listener($row, $row['title']);
    }
}
