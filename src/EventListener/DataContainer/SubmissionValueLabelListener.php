<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\StringUtil;

class SubmissionValueLabelListener
{
    #[AsCallback(table: 'tl_oneup_form_submission_value', target: 'list.label.label')]
    public function label(array $row): string
    {
        // Labels can contain HTML (labelHtml); show them as plain text
        $label = StringUtil::specialchars(strip_tags((string) $row['label']));

        // A group is a sub-heading below the step header
        if ('group' === $row['type']) {
            return \sprintf('<div style="background:var(--panel-bg);padding:4px 8px;border-radius:var(--border-radius)"><strong>%s</strong></div>', $label);
        }

        return \sprintf(
            '<div style="display:flex"><span style="width:30%%;margin-right:10px"><strong>%s</strong></span><span>%s</span></div>',
            $label,
            '' !== $row['value'] ? StringUtil::specialchars((string) $row['value']) : '–',
        );
    }

    // Header above the rows of each step; empty for forms without steps
    #[AsCallback(table: 'tl_oneup_form_submission_value', target: 'list.label.group')]
    public function group(string $group, mixed $mode, string $field, array $row): string
    {
        return StringUtil::specialchars((string) $row['stepLabel']);
    }
}
