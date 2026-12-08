<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

/** Immutable asset and theme context for one administration page. */
final class AdminPageAssets
{
    /**
     * @param list<string> $styleUrls
     * @param list<string> $scriptUrls
     */
    public function __construct(
        public readonly string $themePath,
        public readonly array $styleUrls,
        public readonly array $scriptUrls,
        public readonly string $fusionEditorBaseUrl,
        public readonly string $fusionEditorVersion,
        public readonly bool $styleNonceEnabled,
        public readonly string $faviconUrl,
        public readonly string $logoUrl,
        public readonly string $footerLogoUrl,
    ) {
    }
}
