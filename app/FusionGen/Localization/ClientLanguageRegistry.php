<?php

namespace FusionGen\Localization;

/** Collects controller-requested phrases for safe use by client-side scripts. */
final class ClientLanguageRegistry
{
    /** @var array<string, array<string, string>> */
    private array $phrases = [];

    public function register(string $id, string $file = 'Main'): void
    {
        $key = LanguagePhrase::key($id, $file);
        [$normalizedFile] = explode('.', $key, 2);
        $this->phrases[$normalizedFile][$id] = (string) lang($key);
    }

    public function json(): string
    {
        return json_encode($this->phrases, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
