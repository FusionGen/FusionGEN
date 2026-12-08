<?php

declare(strict_types=1);

namespace FusionGen\Modules;

/** Supplies bounded select options for one declarative module configuration field. */
interface ModuleConfigurationChoiceProvider
{
    /** @return array<string, string> Option value to already-localized label. */
    public static function options(): array;
}
