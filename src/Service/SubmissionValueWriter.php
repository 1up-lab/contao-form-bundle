<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Service;

use Doctrine\DBAL\Connection;

class SubmissionValueWriter
{
    public function __construct(
        private readonly Connection $connection,
        private readonly FieldTypes $fieldTypes,
    ) {
    }

    public function write(int $submissionId, int $formId, array $tree): void
    {
        $isMultistep = (bool) $this->connection->fetchOne('SELECT isMultistep FROM tl_oneup_form WHERE id = ?', [$formId]);

        $rows = $this->buildRows($tree, $isMultistep, $this->fieldTypes->forForm($formId));

        $this->connection->transactional(function () use ($rows, $submissionId): void {
            foreach ($rows as $row) {
                $this->connection->insert('tl_oneup_form_submission_value', ['pid' => $submissionId, 'tstamp' => time(), ...$row]);
            }
        });
    }

    public function buildRows(array $tree, bool $isMultistep, array $types): array
    {
        $rows = [];

        if (!$isMultistep) {
            $this->addRows($rows, $tree, 0, '', $types);

            return $rows;
        }

        foreach (array_values($tree) as $index => $step) {
            $this->addRows($rows, (array) $step['children'], $index + 1, (string) $step['label'], $types);
        }

        return $rows;
    }

    private function addRows(array &$rows, array $entries, int $step, string $stepLabel, array $types): void
    {
        foreach ($entries as $entry) {
            $isGroup = isset($entry['children']);

            $rows[] = [
                'sorting' => \count($rows) + 1,
                'step' => $step,
                'stepLabel' => $stepLabel,
                'label' => (string) $entry['label'],
                'type' => $isGroup ? 'group' : $types[(string) $entry['name']] ?? '',
                'value' => (string) ($entry['text'] ?? ''),
            ];

            // A group gets its own row (a sub-heading), its fields follow
            if ($isGroup) {
                $this->addRows($rows, (array) $entry['children'], $step, $stepLabel, $types);
            }
        }
    }
}
