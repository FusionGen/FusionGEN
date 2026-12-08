<?php

namespace FusionGen\Themes;

enum ThemeArea: string
{
    case Frontend = 'frontend';
    case Admin = 'admin';

    /** @param array<string, mixed> $manifest */
    public static function fromManifest(array $manifest): self
    {
        return self::tryFrom((string) ($manifest['area'] ?? self::Frontend->value))
            ?? self::Frontend;
    }
}
