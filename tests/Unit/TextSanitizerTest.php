<?php

use Siberfx\AiSearch\Support\TextSanitizer;

test('removes script, style and comment content entirely', function () {
    $html = '<p>Visible</p><script>alert("x")</script><style>.a{}</style><!-- secret --><p>Also</p>';

    expect(TextSanitizer::plain($html))->toBe("Visible\nAlso");
});

test('decodes entities and strips tags', function () {
    expect(TextSanitizer::plain('<b>Tom &amp; Jerry</b> &lt;3'))->toBe('Tom & Jerry <3');
});

test('removes control characters and zero-width characters', function () {
    expect(TextSanitizer::plain("a\x07b\u{200B}c"))->toBe('abc');
});

test('truncates with an ellipsis and respects multibyte characters', function () {
    expect(TextSanitizer::plain('ğüşıöç', 3))->toBe('ğüş…');
});

test('inline output is one line', function () {
    expect(TextSanitizer::inline("Line one\n\nLine two"))->toBe('Line one Line two');
});

test('markdown text escapes link-breaking characters', function () {
    expect(TextSanitizer::markdownText('Guide [v2] *beta*'))->toBe('Guide \[v2\] \*beta\*');
});

test('invalid UTF-8 does not crash', function () {
    expect(TextSanitizer::plain("ok \xB1 text"))->toBeString();
});
