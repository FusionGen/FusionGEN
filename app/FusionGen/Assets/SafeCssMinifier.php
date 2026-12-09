<?php

declare(strict_types=1);

namespace FusionGen\Assets;

use MatthiasMullie\Minify\CSS;

/** Preserve imports instead of letting the compressor read arbitrary dependencies. */
final class SafeCssMinifier extends CSS
{
    public function addSource(string $path, string $code): self
    {
        $this->data[$path] = $code;
        return $this;
    }

    protected function combineImports($source, $content, $parents)
    {
        return $content;
    }

    protected function importFiles($source, $content)
    {
        return $content;
    }

    protected function moveImportsToTop($content)
    {
        return $content;
    }
}
