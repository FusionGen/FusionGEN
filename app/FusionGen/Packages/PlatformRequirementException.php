<?php

declare(strict_types=1);

namespace FusionGen\Packages;

use RuntimeException;

final class PlatformRequirementException extends RuntimeException
{
    /**
     * @param list<array{component: string, required: string, installed: string}> $failures
     */
    public function __construct(
        public readonly string $module,
        public readonly array $failures,
    ) {
        parent::__construct(sprintf(
            'Module "%s" is incompatible with the current platform: %s.',
            $module,
            implode(', ', array_map(
                static fn (array $failure): string => sprintf(
                    '%s %s required, %s installed',
                    $failure['component'],
                    $failure['required'],
                    $failure['installed'],
                ),
                $failures,
            )),
        ));
    }
}
