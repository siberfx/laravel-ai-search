<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Support;

/**
 * Converts untrusted HTML or text into safe plain text for generated resources.
 *
 * Script, style and comment blocks are removed entirely (not just their tags),
 * block-level tags become line breaks, control characters are stripped and
 * whitespace is normalised.
 */
final class TextSanitizer
{
    public static function plain(?string $input, int $maxLength = 0): string
    {
        if ($input === null || $input === '') {
            return '';
        }

        $text = mb_scrub($input, 'UTF-8');

        $text = (string) preg_replace('#<(script|style|noscript|template|iframe|object)\b[^>]*>.*?</\1\s*>#is', ' ', $text);
        $text = (string) preg_replace('#<!--.*?-->#s', ' ', $text);
        $text = (string) preg_replace('#<br\s*/?>|</(p|div|li|h[1-6]|tr|section|article|blockquote|pre)\s*>#i', "\n", $text);

        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $text = (string) preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{200B}\x{FEFF}]/u', '', $text);
        $text = (string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);
        $text = (string) preg_replace('/ *\n */', "\n", $text);
        $text = (string) preg_replace('/\n{3,}/', "\n\n", $text);
        $text = trim($text);

        if ($maxLength > 0 && mb_strlen($text) > $maxLength) {
            $text = rtrim(mb_substr($text, 0, $maxLength)).'…';
        }

        return $text;
    }

    /**
     * Single line, safe for use inside a Markdown list item or link text.
     */
    public static function inline(?string $input, int $maxLength = 0): string
    {
        $text = (string) preg_replace('/\s+/u', ' ', self::plain($input));
        $text = trim($text);

        if ($maxLength > 0 && mb_strlen($text) > $maxLength) {
            $text = rtrim(mb_substr($text, 0, $maxLength)).'…';
        }

        return $text;
    }

    /**
     * Escapes characters that would change the meaning of Markdown link text.
     */
    public static function markdownText(string $input): string
    {
        return (string) preg_replace('/([\\\\`*_\[\]])/', '\\\\$1', $input);
    }
}
