<?php

declare(strict_types=1);

namespace FusionGen\Rendering;

use FusionGen\Assets\AssetMinifier;
use InvalidArgumentException;

/** Legacy-shaped declaration, backed by the same safe pipeline as native assets. */
final class MinifyTemplatePlugin
{
    public function __construct(private readonly ?AssetMinifier $minifier = null)
    {
    }

    /** @param array<string, mixed> $params */
    public function render(array $params): string
    {
        $files = $params['files'] ?? null;
        $type = $params['type'] ?? null;
        $disabled = $params['disable'] ?? false;
        $hint = $params['output'] ?? '';
        if (!is_array($files) || !array_is_list($files) || count($files) > 64
            || !in_array($type, ['css', 'js'], true) || !is_string($hint)
            || !in_array($disabled, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) {
            throw new InvalidArgumentException('Invalid minify template parameters.');
        }
        $disabled = in_array($disabled, [true, 1, '1', 'true'], true);
        $pipeline = $this->minifier ?? new AssetMinifier('', '', '');
        $urls = $pipeline->bundle($files, $type, $disabled, $hint);
        $html = [];
        foreach ($urls as $url) {
            $escaped = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html[] = $type === 'css'
                ? '<link rel="stylesheet" href="' . $escaped . '">'
                : '<script src="' . $escaped . '"></script>';
        }
        return implode("\n", $html);
    }
}
