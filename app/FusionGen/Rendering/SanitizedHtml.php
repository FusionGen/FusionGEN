<?php

namespace FusionGen\Rendering;

/** HTML that has passed the configured CMS purification policy. */
final class SanitizedHtml
{
    public function __construct(public readonly string $content)
    {
    }
}
