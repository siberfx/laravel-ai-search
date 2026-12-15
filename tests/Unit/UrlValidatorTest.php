<?php

use Siberfx\AiSearch\Support\UrlValidator;

beforeEach(fn () => $this->urls = new UrlValidator('https://example.com'));

test('accepts same-host https URLs and strips fragments', function () {
    expect($this->urls->normalize('https://example.com/a?b=1#section'))
        ->toBe('https://example.com/a?b=1');
});

test('rejects other hosts when same-host checking is on', function () {
    expect($this->urls->normalize('https://evil.test/a'))->toBeNull();
});

test('allows other hosts when same-host checking is off (for image/logo URLs)', function () {
    expect($this->urls->normalize('https://cdn.example.net/logo.png', sameHostOnly: false))
        ->toBe('https://cdn.example.net/logo.png');
});

test('rejects non-http schemes', function (string $url) {
    expect($this->urls->normalize($url, sameHostOnly: false))->toBeNull();
})->with([
    'javascript:alert(1)',
    'data:text/html,<script>',
    'file:///etc/passwd',
    'ftp://example.com/x',
    '//example.com/relative',
]);

test('rejects credentials, whitespace and control characters', function (string $url) {
    expect($this->urls->normalize($url))->toBeNull();
})->with([
    'https://user:pass@example.com/',
    'https://example.com/a b',
    "https://example.com/a\r\nSet-Cookie: x",
    "https://example.com/\x00",
]);

test('rejects the wrong scheme for the site origin', function () {
    expect($this->urls->normalize('http://example.com/page'))->toBeNull();
});

test('an invalid site URL reports itself', function () {
    expect((new UrlValidator('not a url'))->isValidSiteUrl())->toBeFalse();
    expect($this->urls->isValidSiteUrl())->toBeTrue();
});
