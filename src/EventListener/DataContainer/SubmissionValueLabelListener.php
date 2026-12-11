<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\EventListener\DataContainer;

use Contao\Config;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\StringUtil;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SubmissionValueLabelListener
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'contao.upload_path')]
        private readonly string $uploadPath,
    ) {
    }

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
            $this->value($row),
        );
    }

    // Header above the rows of each step; empty for forms without steps
    #[AsCallback(table: 'tl_oneup_form_submission_value', target: 'list.label.group')]
    public function group(string $group, mixed $mode, string $field, array $row): string
    {
        return StringUtil::specialchars((string) $row['stepLabel']);
    }

    private function value(array $row): string
    {
        // A checkbox is stored as "1" (checked) or "" (unchecked)
        if ('checkbox' === $row['type']) {
            return (string) $GLOBALS['TL_LANG']['MSC']['1' === $row['value'] ? 'yes' : 'no'];
        }

        $value = (string) $row['value'];

        if ('' === $value) {
            return '–';
        }

        $text = StringUtil::specialchars($value);

        return match ($row['type']) {
            'email' => \sprintf('<a href="mailto:%s">%s</a>', $text, $text),
            'tel' => \sprintf('<a href="tel:%s">%s</a>', preg_replace('/[^\d+]/', '', $value), $text),
            'url' => preg_match('#^https?://#i', $value) ? \sprintf('<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', $text, $text) : $text,
            'date', 'birthday' => date((string) Config::get('dateFormat'), (int) strtotime($value)),
            'dateTime' => date((string) Config::get('datimFormat'), (int) strtotime($value)),
            'file' => $this->files($value),
            'color' => preg_match('/^#[0-9a-f]{6}$/i', $value) ? \sprintf('<span style="display:inline-block;width:14px;height:14px;margin-right:6px;vertical-align:middle;border:1px solid var(--border);border-radius:3px;background:%s"></span>%s', $text, $text) : $text,
            default => $text,
        };
    }

    private function files(string $value): string
    {
        $links = [];

        foreach (explode(', ', $value) as $path) {
            $name = StringUtil::specialchars(basename($path));

            $links[] = str_starts_with($path, $this->uploadPath . '/')
                ? \sprintf('<a href="%s">%s</a>', StringUtil::specialchars($this->urlGenerator->generate('contao_backend_popup', ['src' => base64_encode($path), 'download' => 1])), $name)
                : StringUtil::specialchars($path);
        }

        return implode(', ', $links);
    }
}
