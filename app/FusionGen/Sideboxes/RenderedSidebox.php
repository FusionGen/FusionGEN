<?php

namespace FusionGen\Sideboxes;

/** Escaped markup produced by a trusted native SideboxProvider. */
final class RenderedSidebox
{
    public function __construct(
        public readonly int $id,
        public readonly string $type,
        public readonly string $title,
        public readonly string $content,
    ) {
    }
}
