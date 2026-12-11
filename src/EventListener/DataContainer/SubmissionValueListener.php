<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Oneup\ContaoFormBundle\Service\SubmissionData;
use Oneup\ContaoFormBundle\Service\SubmissionValueWriter;

// Submissions saved before the value table existed get their values
// the first time their detail list is opened
#[AsCallback(table: 'tl_oneup_form_submission_value', target: 'config.onload')]
class SubmissionValueListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly SubmissionData $submissionData,
        private readonly SubmissionValueWriter $writer,
    ) {
    }

    public function __invoke(DataContainer $dc): void
    {
        $submissionId = (int) $dc->currentPid;

        if ($this->connection->fetchOne('SELECT COUNT(*) FROM tl_oneup_form_submission_value WHERE pid = ?', [$submissionId])) {
            return;
        }

        $submission = $this->connection->fetchAssociative('SELECT pid, data FROM tl_oneup_form_submission WHERE id = ?', [$submissionId]);

        if (false === $submission) {
            return;
        }

        $this->writer->write($submissionId, (int) $submission['pid'], $this->submissionData->tree($submission));
    }
}
