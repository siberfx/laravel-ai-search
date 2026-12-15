<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Llm;

use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\Support\TextSanitizer;

/**
 * Generates /llms.txt following the llmstxt.org layout:
 * H1 site name, blockquote summary, then H2 sections of Markdown links.
 *
 * Platform support for this convention varies. The file is an index, not a
 * promise that any AI system reads or uses it.
 */
final class LlmTxtGenerator
{
    /**
     * @param  array{name: ?string, description: ?string, language: ?string, url: ?string}  $site
     */
    public function __construct(
        private readonly ContentRegistry $registry,
        private readonly array $site,
        private readonly int $maxEntries,
    ) {}

    public function render(): string
    {
        $name = TextSanitizer::inline($this->site['name'] ?? '') ?: 'Website';
        $lines = ['# '.$name, ''];

        $description = TextSanitizer::inline($this->site['description'] ?? '', 500);

        if ($description !== '') {
            $lines[] = '> '.$description;
            $lines[] = '';
        }

        $sections = [];
        $count = 0;

        foreach ($this->registry->entries() as $entry) {
            if ($count >= $this->maxEntries) {
                break;
            }

            $title = TextSanitizer::markdownText(TextSanitizer::inline($entry->title, 200));
            $line = "- [{$title}]({$entry->url})";
            $summary = TextSanitizer::inline($entry->description ?? '', 300);

            if ($summary !== '') {
                $line .= ': '.$summary;
            }

            $sections[$entry->type][] = $line;
            $count++;
        }

        foreach ($sections as $type => $items) {
            $lines[] = '## '.TextSanitizer::inline((string) $type, 80);
            $lines[] = '';
            array_push($lines, ...$items);
            $lines[] = '';
        }

        if ($this->site['language'] ?? null) {
            $lines[] = 'Language: '.TextSanitizer::inline((string) $this->site['language'], 35);
            $lines[] = '';
        }

        return rtrim(implode("\n", $lines))."\n";
    }
}
