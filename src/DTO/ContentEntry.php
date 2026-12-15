<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\DTO;

use DateTimeInterface;

/**
 * One public document that may appear in llms.txt, llms-full.txt and the sitemap.
 *
 * Only provide values that are true and visible on the public page. The package
 * never invents dates, authors or descriptions.
 */
final readonly class ContentEntry
{
    /**
     * @param  string  $id  Stable identifier from your application (used for logging and de-duplication hints).
     * @param  string  $url  Canonical public URL. Must be http(s) on the configured site host.
     * @param  string  $title  Visible page title.
     * @param  string|null  $description  Short summary. Plain text.
     * @param  string|null  $body  Main content. HTML or text; it is sanitised to plain text before output.
     * @param  string  $type  Grouping label such as "Docs", "Blog" or "Products".
     * @param  string|null  $language  BCP 47 language tag.
     * @param  DateTimeInterface|null  $publishedAt  Only set when the true publication date is known.
     * @param  DateTimeInterface|null  $modifiedAt  Only set when the true modification date is known.
     * @param  bool  $published  False for drafts, scheduled and deleted content.
     * @param  bool  $indexable  False when the page carries noindex or is excluded by policy.
     * @param  bool  $restricted  True for authenticated, private or tenant-scoped content.
     */
    public function __construct(
        public string $id,
        public string $url,
        public string $title,
        public ?string $description = null,
        public ?string $body = null,
        public string $type = 'Pages',
        public ?string $language = null,
        public ?DateTimeInterface $publishedAt = null,
        public ?DateTimeInterface $modifiedAt = null,
        public bool $published = true,
        public bool $indexable = true,
        public bool $restricted = false,
    ) {}
}
