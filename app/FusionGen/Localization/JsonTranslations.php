<?php

namespace FusionGen\Localization;

use JsonException;

/** Canonical JSON translation documents shared by modules, controllers and themes. */
final class JsonTranslations
{
    private const LEGACY_LOCALES = [
        'english' => 'en',
        'french' => 'fr',
        'spanish' => 'es',
        'romanian' => 'ro',
        'german' => 'de',
    ];

    /** @return array<string, string> */
    public static function decode(string $document): array
    {
        try {
            $decoded = json_decode($document, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return trim($document) === '' ? [] : ['en' => $document];
        }
        if (!is_array($decoded)) {
            return [];
        }

        $translations = [];
        foreach ($decoded as $locale => $value) {
            if (!is_string($locale) || !is_string($value)) {
                continue;
            }
            $locale = self::LEGACY_LOCALES[strtolower($locale)] ?? strtolower($locale);
            if (preg_match('/^[a-z]{2}$/', $locale) === 1 && trim($value) !== '') {
                $translations[$locale] = $value;
            }
        }

        return $translations;
    }

    public static function value(string $document, string $locale): string
    {
        $translations = self::decode($document);
        $locale = strtolower(substr($locale, 0, 2));
        $value = $translations[$locale] ?? $translations['en'] ?? reset($translations);

        return is_string($value) ? trim($value) : '';
    }

    /** @param array<string, string> $translations */
    public static function encode(array $translations): string
    {
        $validated = [];
        foreach ($translations as $locale => $value) {
            $locale = strtolower($locale);
            if (preg_match('/^[a-z]{2}$/', $locale) === 1 && trim($value) !== '') {
                $validated[$locale] = $value;
            }
        }

        return json_encode($validated, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function normalize(string $document): string
    {
        return self::encode(self::decode($document));
    }
}
