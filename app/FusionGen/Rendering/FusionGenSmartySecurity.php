<?php

namespace FusionGen\Rendering;

use Smarty\Security;

/** Minimal Smarty policy for FusionGEN-owned template roots. */
final class FusionGenSmartySecurity extends Security
{
    public $static_classes = null;
    public $trusted_static_methods = null;
    public $trusted_static_properties = null;
    public $allowed_tags = [
        'assign',
        'else',
        'elseif',
        'foreach',
        'foreachclose',
        'foreachelse',
        'if',
        'ifclose',
        'include',
        'lang',
        'minify',
        'ldelim',
        'literal',
        'literalclose',
        'page_content',
        'rdelim',
        'sanitized_html',
        'sidebox_content',
        't',
    ];
    public $allowed_modifiers = [
        'array',
        'cat',
        'count',
        'date_format',
        'default',
        'upper',
    ];
    public $streams = null;
    public $allow_constants = false;
    public $allow_super_globals = false;
    public $disabled_tags = [
        'call',
        'eval',
        'fetch',
        'function',
        'php',
    ];
    public $max_template_nesting = 20;

    public function isTrustedTag($tagName, $compiler): bool
    {
        if (in_array(strtolower((string) $tagName), $this->disabled_tags, true)) {
            $compiler->trigger_template_error(
                'tag \'' . $tagName . '\' disabled by security setting',
                null,
                true,
            );

            return false;
        }

        return parent::isTrustedTag($tagName, $compiler);
    }
}
