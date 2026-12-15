<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Facades;

use Illuminate\Support\Facades\Facade;
use Siberfx\AiSearch\AiSearchManager;

/**
 * @method static \Siberfx\AiSearch\Metadata\MetadataBuilder metadata()
 * @method static \Siberfx\AiSearch\Schema\SchemaBuilder schema()
 * @method static \Siberfx\AiSearch\Content\ContentRegistry content()
 * @method static \Siberfx\AiSearch\Support\UrlValidator urls()
 * @method static string robots()
 * @method static ?string sitemap(?int $page = null)
 * @method static string llmsTxt()
 * @method static string llmsFullTxt()
 * @method static void flushCache()
 * @method static bool enabled(string $feature)
 *
 * @see AiSearchManager
 */
final class AiSearch extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AiSearchManager::class;
    }
}
