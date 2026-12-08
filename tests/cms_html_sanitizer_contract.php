<?php

declare(strict_types=1);

use CodeIgniter\Cache\CacheInterface;
use FusionGen\Rendering\SanitizedHtml;
use FusionGen\Security\CmsHtmlSanitizer;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/FusionGen/Rendering/SanitizedHtml.php';
require __DIR__ . '/../app/FusionGen/Security/CmsHtmlSanitizer.php';

$cache = new class implements CacheInterface {
    /** @var array<string, mixed> */
    public array $values = [];

    public int $saves = 0;

    public function initialize(): void
    {
    }

    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    public function save(string $key, mixed $value, int $ttl = 60): bool
    {
        $this->values[$key] = $value;
        $this->saves++;

        return true;
    }

    public function remember(string $key, int $ttl, \Closure $callback): mixed
    {
        return $this->values[$key] ??= $callback();
    }

    public function delete(string $key): bool
    {
        unset($this->values[$key]);

        return true;
    }

    public function deleteMatching(string $pattern): int
    {
        return 0;
    }

    public function increment(string $key, int $offset = 1): bool|int
    {
        $this->values[$key] = (int) ($this->values[$key] ?? 0) + $offset;

        return $this->values[$key];
    }

    public function decrement(string $key, int $offset = 1): bool|int
    {
        return $this->increment($key, -$offset);
    }

    public function clean(): bool
    {
        $this->values = [];

        return true;
    }

    public function getCacheInfo(): array|false|object|null
    {
        return $this->values;
    }

    public function getMetaData(string $key): ?array
    {
        return array_key_exists($key, $this->values) ? ['expire' => null] : null;
    }

    public function isSupported(): bool
    {
        return true;
    }
};

$unsafeHtml = '<p class="intro invalid$class" onclick="alert(1)">Über uns</p>'
    . '<script>alert(2)</script>'
    . '<svg><script>alert(2b)</script></svg>'
    . '<a href="javascript:alert(3)" target="_blank">Unsafe</a>'
    . '<a href="../register" target="_blank" rel="opener">Register</a>'
    . '<img src="/safe.png" alt="Safe" loading="lazy" decoding="async">'
    . '<img src="data:text/html,unsafe" onerror="alert(4)" alt="Unsafe">'
    . '<div style="background:url(javascript:alert(5))">Content</div>';
$sanitizer = new CmsHtmlSanitizer($cache);
$html = $sanitizer->sanitize($unsafeHtml);

if (!$html instanceof SanitizedHtml) {
    throw new RuntimeException('CMS sanitizer must return the constrained rendering value object.');
}
foreach (['<script', 'onclick=', 'javascript:', 'onerror=', 'style=', 'data:text/html'] as $unsafe) {
    if (str_contains(strtolower($html->content), $unsafe)) {
        throw new RuntimeException('CMS sanitizer retained unsafe markup: ' . $unsafe);
    }
}
foreach ([
    'Über uns',
    'href="../register"',
    'src="/safe.png"',
    'loading="lazy"',
    'decoding="async"',
] as $safe) {
    if (!str_contains($html->content, $safe)) {
        throw new RuntimeException('CMS sanitizer removed safe content: ' . $safe);
    }
}
$document = new DOMDocument();
@$document->loadHTML($html->content);
foreach ($document->getElementsByTagName('a') as $link) {
    if ($link->getAttribute('target') !== '_blank') {
        continue;
    }
    $rel = preg_split('/\s+/', $link->getAttribute('rel')) ?: [];
    if (!in_array('noopener', $rel, true) || !in_array('noreferrer', $rel, true) || in_array('opener', $rel, true)) {
        throw new RuntimeException('CMS sanitizer must protect blank-target links regardless of attribute order.');
    }
}
if ($sanitizer->sanitize($unsafeHtml)->content !== $html->content || $cache->saves !== 1) {
    throw new RuntimeException('CMS sanitizer did not reuse its versioned cached result.');
}
foreach (array_keys($cache->values) as $cacheKey) {
    if (preg_match('/^[a-z0-9_.]+$/', $cacheKey) !== 1) {
        throw new RuntimeException('CMS sanitizer created a cache key with reserved characters.');
    }
}

echo 'CMS HTML sanitizer contract passed.' . PHP_EOL;
