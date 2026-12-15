<?php

use Siberfx\AiSearch\Exceptions\InvalidConfigurationException;
use Siberfx\AiSearch\Robots\RobotsRenderer;
use Siberfx\AiSearch\Support\UrlValidator;

function robots(array $groups, array $sitemaps = [], ?string $own = 'https://example.com/sitemap.xml'): RobotsRenderer
{
    return new RobotsRenderer(new UrlValidator('https://example.com'), $groups, $sitemaps, $own);
}

test('renders groups, the disclaimer and sitemap lines', function () {
    $output = robots([['user_agent' => '*', 'disallow' => ['/admin'], 'allow' => ['/admin/public']]])->render();

    expect($output)
        ->toContain('# robots.txt is a crawler request policy. It is not access control')
        ->toContain("User-agent: *\nAllow: /admin/public\nDisallow: /admin")
        ->toContain('Sitemap: https://example.com/sitemap.xml');
});

test('rejects malformed user agents', function (string $agent) {
    robots([['user_agent' => $agent, 'disallow' => ['/']]])->render();
})->with(["Googlebot\nDisallow: /", 'bot name', ''])
    ->throws(InvalidConfigurationException::class);

test('rejects paths that could inject directives', function (string $path) {
    robots([['user_agent' => '*', 'disallow' => [$path]]])->render();
})->with(["/a\nAllow: /", '/a#comment', 'relative', '/a b'])
    ->throws(InvalidConfigurationException::class);

test('a group without rules is rejected rather than silently allowing everything', function () {
    robots([['user_agent' => 'GPTBot']])->render();
})->throws(InvalidConfigurationException::class);

test('extra sitemaps must be on the site host', function () {
    robots([], ['https://evil.test/sitemap.xml'], null)->render();
})->throws(InvalidConfigurationException::class);

test('sitemap lines are de-duplicated', function () {
    $output = robots([['user_agent' => '*', 'disallow' => ['/x']]], ['https://example.com/sitemap.xml'])->render();

    expect(substr_count($output, 'Sitemap: https://example.com/sitemap.xml'))->toBe(1);
});
