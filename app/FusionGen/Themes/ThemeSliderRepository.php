<?php

namespace FusionGen\Themes;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use Throwable;

/** Reads the established multilingual image-slider rows for the native theme. */
final class ThemeSliderRepository
{
    private const CACHE_KEY = 'theme_slider_rows';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array{header: string, body: string, footer: string, link: string}> */
    public function all(string $locale): array
    {
        try {
            $rows = $this->rows();
        } catch (Throwable $exception) {
            log_message('error', 'Theme slider could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        $slides = [];
        foreach ($rows as $row) {
            $slides[] = [
                'header' => $this->localized((string) ($row['header'] ?? ''), $locale),
                'body' => $this->localized((string) ($row['body'] ?? ''), $locale),
                'footer' => $this->localized((string) ($row['footer'] ?? ''), $locale),
                'link' => $this->url((string) ($row['link'] ?? '')),
            ];
        }

        return $slides;
    }

    /** @return list<array<string, mixed>> */
    private function rows(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $rows = $this->database->table('image_slider')
            ->select('header, body, footer, link')
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);

        return $rows;
    }

    private function url(string $value): string
    {
        $value = trim($value);
        if ($value === '' || $value === '#') {
            return '';
        }
        if (preg_match('#^https?://#i', $value) === 1) {
            return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : '';
        }

        $path = ltrim($value, '/');
        if (
            str_contains($path, '..')
            || preg_match('#^[A-Za-z0-9][A-Za-z0-9_/-]*$#', $path) !== 1
        ) {
            return '';
        }

        return site_url($path);
    }

    private function localized(string $value, string $locale): string
    {
        return JsonTranslations::value($value, $locale);
    }
}
