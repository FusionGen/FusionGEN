<?php

declare(strict_types=1);

namespace Modules\Page\Domain;

/** Keeps legacy mixed-case page URLs compatible with canonical CMS identifiers. */
final class PageIdentifier
{
    public static function normalize(string $identifier): ?string
    {
        $identifier = strtolower($identifier);

        return preg_match('/\\A[a-z0-9]{1,50}\\z/', $identifier) === 1
            ? $identifier
            : null;
    }
}
