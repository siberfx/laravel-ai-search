<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Tests\Fixtures;

use Siberfx\AiSearch\Contracts\ContentProvider;
use Siberfx\AiSearch\DTO\ContentEntry;

/**
 * Test provider. Its entries are injected by tests; by default it contains a
 * public page, a draft, a noindex page and a restricted page so exclusion is always exercised.
 */
final class ArrayContentProvider implements ContentProvider
{
    /** @var list<ContentEntry>|null */
    public static ?array $entries = null;

    public function entries(): iterable
    {
        return self::$entries ?? self::defaults();
    }

    public static function reset(): void
    {
        self::$entries = null;
    }

    /**
     * @return list<ContentEntry>
     */
    public static function defaults(): array
    {
        return [
            new ContentEntry(
                id: 'home',
                url: 'https://example.com/',
                title: 'Example Home',
                description: 'Welcome page.',
                body: '<h1>Welcome</h1><script>alert(1)</script><p>Hello & welcome.</p>',
                type: 'Pages',
                language: 'en',
            ),
            new ContentEntry(
                id: 'guide',
                url: 'https://example.com/docs/guide',
                title: 'Guide [v2]',
                description: 'How to use the product.',
                body: '<p>Step one.</p><p>Step two.</p>',
                type: 'Docs',
            ),
            new ContentEntry(id: 'draft', url: 'https://example.com/draft', title: 'Draft', published: false),
            new ContentEntry(id: 'private', url: 'https://example.com/noindex', title: 'Hidden', indexable: false),
            new ContentEntry(id: 'account', url: 'https://example.com/account', title: 'Account', restricted: true),
        ];
    }
}
