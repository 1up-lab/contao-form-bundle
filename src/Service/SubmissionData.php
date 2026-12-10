<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\Service;

class SubmissionData
{
    public function tree(array $row): array
    {
        try {
            $values = json_decode((string) ($row['data'] ?? ''), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return \is_array($values) ? $values : [];
    }

    // Turns the stored tree into a flat alias => text map, e.g.
    // ['lastname' => 'Muster', 'e-mail' => 'max@example.com']
    public function flat(array $row): array
    {
        return $this->flatten($this->tree($row));
    }

    private function flatten(array $values): array
    {
        $data = [];

        foreach ($values as $value) {
            if (isset($value['children'])) {
                $data = array_replace($data, $this->flatten((array) $value['children']));

                continue;
            }

            $data[(string) $value['name']] = (string) ($value['text'] ?? '');
        }

        return $data;
    }
}
