<?php

namespace FusionGen\Rendering;

/** Escaped markup produced by a native module view for a theme layout. */
final class RenderedPage
{
    public function __construct(public readonly string $content)
    {
    }
}
