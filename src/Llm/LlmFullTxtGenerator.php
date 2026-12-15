<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Llm;

use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Support\TextSanitizer;

/**
 * Generates /llms-full.txt: selected public content as plain text in Markdown sections.
 *
 * Bodies are sanitised (scripts, styles and comments removed; tags stripped)
 * and truncated per entry. The whole document is capped at $maxChars; when the
 * cap is reached a notice is appended so consumers know the output is partial.
 * Only enable this when the site's content is meant to be public.
 */
final class LlmFullTxtGenerator
{
    /**
     * @param  array{name: ?string, description: ?string}  $site
     */
    public function __construct(
        private readonly ContentRegistry $registry,
        private readonly array $site,
        private readonly int $maxChars,
        private readonly int $entryMaxChars,
    ) {}

    public function render(): string
    {
        $name = TextSanitizer::inline($this->site['name'] ?? '') ?: 'Website';
        $out = '# '.$name."\n\n";

        $description = TextSanitizer::inline($this->site['description'] ?? '', 500);

        if ($description !== '') {
            $out .= '> '.$description."\n\n";
        }

        $truncated = false;

        foreach ($this->registry->entries() as $entry) {
            $section = $this->section($entry);

            if (mb_strlen($out.$section) > $this->maxChars) {
                $truncated = true;

                break;
            }

            $out .= $section;
        }

        if ($truncated) {
            $out .= "> Output stopped at the configured size limit. See llms.txt for the complete index.\n";
        }

        return $out;
    }

    private function section(ContentEntry $entry): string
    {
        $lines = [
            '## '.TextSanitizer::inline($entry->title, 200),
            '',
            'URL: '.$entry->url,
            'Type: '.TextSanitizer::inline($entry->type, 80),
        ];

        if ($entry->language !== null && $entry->language !== '') {
            $lines[] = 'Language: '.TextSanitizer::inline($entry->language, 35);
        }

        $updated = $entry->modifiedAt ?? $entry->publishedAt;

        if ($updated !== null) {
            $lines[] = 'Updated: '.$updated->format(DATE_ATOM);
        }

        $body = TextSanitizer::plain($entry->body ?? $entry->description ?? '', $this->entryMaxChars);

        return implode("\n", $lines)."\n\n".($body !== '' ? $body."\n" : '')."\n---\n\n";
    }
}
