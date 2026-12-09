<?php

declare(strict_types=1);

namespace FusionGen\Assets;

use Composer\InstalledVersions;
use InvalidArgumentException;
use MatthiasMullie\Minify\JS;
use RuntimeException;
use Throwable;

/** Local-only, content-addressed CSS/JS compression; never downloads template URLs. */
final class AssetMinifier
{
    private const ENGINE = 'fusiongen-minify-v1';
    private const MAX_BYTES = 8388608;
    /** @var array<string, string> */
    private array $memo = [];
    /** @var array<string, string> */
    private array $originals = [];
    /** @var array<string, true> */
    private array $processing = [];

    public function __construct(
        private readonly string $publicRoot,
        private readonly string $baseUrl,
        private readonly string $assetBaseUrl,
        private readonly bool $cssEnabled = false,
        private readonly bool $jsEnabled = false,
    ) {
    }

    public function enabled(string $type): bool
    {
        return match ($type) {
            'css' => $this->cssEnabled,
            'js' => $this->jsEnabled,
            default => throw new InvalidArgumentException('Unsupported minify asset type.'),
        };
    }

    /** Normal registry assets retain their directory (relative JS loaders still work). */
    public function url(string $url): string
    {
        if (isset($this->memo[$url])) {
            return $this->memo[$url];
        }
        $type = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($type, ['css', 'js'], true) || !$this->enabled($type)) {
            return $url;
        }
        $source = $this->resolve($url, $type);
        // Vendor distributions are already optimized; do not break their loader metadata.
        if ($source === null || preg_match('/(?:\.min\.|\/fgmin-)/i', $source['relative'])) {
            return $url;
        }
        if (isset($this->processing[$url]) || count($this->processing) >= 12) {
            return $url;
        }
        $this->processing[$url] = true;
        try {
            if ($type === 'css') {
                $source['code'] = $this->cssImports($source);
            }
            $result = $this->build([$source], $type, false);
            $this->originals[$result] = $url;
            return $this->memo[$url] = $result;
        } catch (Throwable $exception) {
            $this->warn($exception);
            return $this->memo[$url] = $url;
        } finally {
            unset($this->processing[$url]);
        }
    }

    /** @param list<string> $urls
     *  @return list<string>
     */
    public function bundle(array $urls, string $type, bool $disabled = false, string $hint = ''): array
    {
        $enabled = $this->enabled($type) && !$disabled;
        if (count($urls) > 64 || ($hint !== '' && (!preg_match('~^[A-Za-z0-9_./-]+\.' . $type . '$~D', $hint)
            || str_starts_with($hint, '/') || in_array('..', explode('/', $hint), true)))) {
            throw new InvalidArgumentException('Invalid minify bundle declaration.');
        }
        $result = [];
        $batch = [];
        $flush = function () use (&$batch, &$result, $type, $hint): void {
            if ($batch === []) {
                return;
            }
            try {
                $result[] = $this->build($batch, $type, true, $hint);
            } catch (Throwable $exception) {
                $this->warn($exception);
                array_push($result, ...array_column($batch, 'url'));
            }
            $batch = [];
        };
        foreach ($urls as $url) {
            if (!is_string($url) || !$this->safeUrl($url, $type)) {
                throw new InvalidArgumentException('Invalid minify asset URL.');
            }
            $url = $this->originals[$url] ?? $url;
            $source = $enabled ? $this->resolve($url, $type) : null;
            // Imports are ordering boundaries, not files to read or hoist across CSS rules.
            // JS with module/loader-relative dependencies also stays in its own directory.
            $code = $source !== null ? @file_get_contents($source['path']) : false;
            $boundary = is_string($code) && ($type === 'css'
                ? preg_match('/@(?:import|charset)\b/i', $code)
                : preg_match('/\bimport\b|\bexport\s|currentScript|importScripts\s*\(/', $code));
            if ($source === null || $boundary) {
                $flush();
                $result[] = $enabled && $source !== null ? $this->url($url) : $url;
            } else {
                $batch[] = $source;
            }
        }
        $flush();
        return $result;
    }

    /** @return array{path: string, relative: string, url: string}|null */
    private function resolve(string $url, string $type): ?array
    {
        $relative = null;
        foreach (array_unique([$this->baseUrl, $this->assetBaseUrl]) as $base) {
            $prefix = rtrim($base, '/') . '/';
            if (str_starts_with($url, $prefix)) {
                $relative = substr($url, strlen($prefix));
                break;
            }
        }
        if ($relative === null && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $prefix = rtrim((string) parse_url($this->baseUrl, PHP_URL_PATH), '/') . '/';
            if (str_starts_with($url, $prefix)) {
                $relative = substr($url, strlen($prefix));
            }
        }
        if ($relative === null) {
            return null;
        }
        $relative = rawurldecode(explode('?', $relative, 2)[0]);
        if (!preg_match('~^assets/(?:modules|themes)/[a-z][a-z0-9_-]*/.+\.' . $type . '$~D', $relative)
            || str_contains($relative, '\\') || preg_match('/[\x00-\x1f#?]/', $relative)) {
            return null;
        }
        foreach (explode('/', $relative) as $segment) {
            if ($segment === '' || str_starts_with($segment, '.')) {
                return null;
            }
        }
        $root = realpath($this->publicRoot);
        $candidate = rtrim($this->publicRoot, '/\\') . '/' . $relative;
        $path = realpath($candidate);
        if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)
            || is_link($candidate) || !is_file($path) || !is_readable($path)
            || filesize($path) > self::MAX_BYTES) {
            return null;
        }
        return ['path' => $path, 'relative' => $relative, 'url' => $url];
    }

    private function safeUrl(string $url, string $type): bool
    {
        if (preg_match('/[\x00-\x20\\\\]/', $url) || str_starts_with($url, '//')) {
            return false;
        }
        $parts = parse_url($url);
        return is_array($parts) && !isset($parts['user']) && !isset($parts['pass'])
            && (!isset($parts['scheme']) || in_array(strtolower($parts['scheme']), ['http', 'https'], true))
            && strtolower(pathinfo($parts['path'] ?? '', PATHINFO_EXTENSION)) === $type;
    }

    /** Rewrite only local published CSS imports, with bounded recursion and no remote I/O.
     *  @param array{path: string, relative: string, url: string} $source
     */
    private function cssImports(array $source): string
    {
        $code = @file_get_contents($source['path']);
        if (!is_string($code)) {
            throw new RuntimeException('Cannot read stylesheet.');
        }
        return preg_replace_callback(
            '~@import\s+(?:url\(\s*([\'"]?)([^\s\'"()]+)\1\s*\)|([\'"])([^\'"\r\n]+)\3)~i',
            function (array $match) use ($source): string {
                $reference = $match[2] !== '' ? $match[2] : ($match[4] ?? '');
                if (str_starts_with($reference, '/') || preg_match('~^[a-z][a-z0-9+.-]*:~i', $reference)) {
                    $url = $reference;
                } else {
                    $segments = [];
                    foreach (explode('/', dirname($source['relative']) . '/' . $reference) as $segment) {
                        if ($segment === '..') {
                            array_pop($segments);
                        } elseif ($segment !== '.') {
                            $segments[] = $segment;
                        }
                    }
                    $url = rtrim($this->assetBaseUrl, '/') . '/' . implode('/', $segments);
                }
                if (!$this->safeUrl($url, 'css') || $this->resolve($url, 'css') === null) {
                    return $match[0];
                }
                return '@import url("' . $this->url($url) . '")';
            },
            $code,
        ) ?? throw new RuntimeException('Cannot process stylesheet imports.');
    }

    /** @param list<array{path: string, relative: string, url: string, code?: string}> $sources */
    private function build(array $sources, string $type, bool $bundle, string $hint = ''): string
    {
        $identity = [];
        $bytes = 0;
        foreach ($sources as $source) {
            $bytes += (int) filesize($source['path']);
            if ($bytes > self::MAX_BYTES) {
                throw new RuntimeException('Minify input exceeds its size limit.');
            }
            $hash = isset($source['code']) ? hash('sha256', $source['code']) : @hash_file('sha256', $source['path']);
            if ($hash === false) {
                throw new RuntimeException('Unable to fingerprint minify input.');
            }
            $identity[] = [$source['relative'], $hash];
        }
        $engineVersion = InstalledVersions::getVersion('matthiasmullie/minify');
        $hash = substr(hash('sha256', json_encode([self::ENGINE, $engineVersion, $type, $hint, $identity], JSON_THROW_ON_ERROR)), 0, 24);
        $relative = $bundle
            ? 'assets/minify/' . $hash . '.min.' . $type
            : dirname($sources[0]['relative']) . '/fgmin-'
                . substr(hash('sha256', $sources[0]['relative']), 0, 12) . '-' . $hash . '.min.' . $type;
        $directory = dirname(rtrim($this->publicRoot, '/\\') . '/' . $relative);
        $root = realpath($this->publicRoot);
        if ($root === false || (is_link($directory)) || (!is_dir($directory) && !@mkdir($directory, 0755, true))) {
            throw new RuntimeException('Minify cache directory is unavailable.');
        }
        $resolvedDirectory = realpath($directory);
        if ($resolvedDirectory === false || !str_starts_with($resolvedDirectory, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Minify cache escaped the public directory.');
        }
        $target = $directory . '/' . basename($relative);
        if (is_link($target)) {
            throw new RuntimeException('Unsafe minify cache target.');
        }
        if (!is_file($target)) {
            $lockPath = $directory . '/.fusiongen-minify.lock';
            if (is_link($lockPath)) {
                throw new RuntimeException('Unsafe minify lock target.');
            }
            $lock = @fopen($lockPath, 'c');
            if ($lock === false || !flock($lock, LOCK_EX)) {
                if (is_resource($lock)) fclose($lock);
                throw new RuntimeException('Cannot acquire minify cache lock.');
            }
            $temporary = null;
            try {
                if (!is_file($target)) {
                    $minifier = $type === 'css' ? new SafeCssMinifier() : new JS();
                    $licenses = [];
                    foreach ($sources as $source) {
                        if ($minifier instanceof SafeCssMinifier && isset($source['code'])) {
                            $minifier->addSource($source['path'], $source['code']);
                        } else {
                            $minifier->addFile($source['path']);
                        }
                        $code = (string) file_get_contents($source['path']);
                        preg_match_all('~/\*.*?\*/~s', $code, $comments);
                        foreach ($comments[0] as $comment) {
                            if (preg_match('/^\/\*!|@license|@preserve|copyright/i', $comment)) {
                                $licenses[$comment] = true;
                            }
                        }
                    }
                    $code = implode("\n", array_keys($licenses)) . "\n" . $minifier->execute($target) . "\n";
                    $temporary = @tempnam($directory, '.fgmin-');
                    if ($temporary === false || @file_put_contents($temporary, $code, LOCK_EX) === false
                        || !@rename($temporary, $target)) {
                        throw new RuntimeException('Cannot publish minified asset.');
                    }
                    @chmod($target, 0644);
                }
            } finally {
                if (is_string($temporary) && is_file($temporary)) unlink($temporary);
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
        return rtrim($this->assetBaseUrl, '/') . '/' . $relative;
    }

    private function warn(Throwable $exception): void
    {
        if (function_exists('log_message')) {
            log_message('warning', 'Asset minification skipped safely ({type}).', ['type' => get_debug_type($exception)]);
        }
    }
}
