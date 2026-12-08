<?php

namespace FusionGen\Themes;

/** Published module assets selected for one themed page response. */
final class ModulePageAssets
{
    /**
     * @param list<string> $styles
     * @param list<string> $scripts
     */
    public function __construct(
        public readonly array $styles,
        public readonly array $scripts,
    ) {
    }
}
