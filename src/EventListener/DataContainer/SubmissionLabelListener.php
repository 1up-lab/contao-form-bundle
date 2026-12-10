<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Doctrine\DBAL\Connection;
use Oneup\ContaoFormBundle\Service\SubmissionTitle;

#[AsCallback(table: 'tl_oneup_form_submission', target: 'list.label.label')]
class SubmissionLabelListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly SubmissionTitle $submissionTitle,
    ) {
    }

    // Evaluates the form's current "submissionTitle" against the stored data, so changes
    // apply to existing submissions too. Falls back to Contao's default label (the stored title).
    public function __invoke(array $row, string $label): string
    {
        $expression = (string) $this->connection->fetchOne('SELECT submissionTitle FROM tl_oneup_form WHERE id = ?', [$row['pid']]);

        return $this->submissionTitle->fromSubmission($expression, $row) ?: $label;
    }
}
