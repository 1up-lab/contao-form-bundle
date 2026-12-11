<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Service;

use Doctrine\DBAL\Connection;

class FieldTypes
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    // alias => type of all fields of a form, including the fields inside steps and groups
    public function forForm(int $formId): array
    {
        $fields = $this->connection->fetchAllAssociative('SELECT id, pid, ptable, alias, type FROM tl_oneup_form_field');

        return $this->collect($fields, $formId, 'tl_oneup_form');
    }

    private function collect(array $fields, int $pid, string $ptable): array
    {
        $types = [];

        foreach ($fields as $field) {
            if ((int) $field['pid'] !== $pid || $field['ptable'] !== $ptable) {
                continue;
            }

            $types[(string) $field['alias']] = (string) $field['type'];
            $types = array_replace($types, $this->collect($fields, (int) $field['id'], 'tl_oneup_form_field'));
        }

        return $types;
    }
}
