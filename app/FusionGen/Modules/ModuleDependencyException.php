<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use RuntimeException;

final class ModuleDependencyException extends RuntimeException
{
    /** @param list<string> $relatedModules */
    private function __construct(
        public readonly string $reason,
        public readonly string $module,
        public readonly ?string $dependency = null,
        public readonly ?string $constraint = null,
        public readonly ?string $installedVersion = null,
        public readonly array $relatedModules = [],
    ) {
        parent::__construct(self::message(
            $reason,
            $module,
            $dependency,
            $constraint,
            $installedVersion,
            $relatedModules,
        ));
    }

    public static function missing(string $module, string $dependency): self
    {
        return new self('missing', $module, $dependency);
    }

    public static function incompatible(
        string $module,
        string $dependency,
        string $constraint,
        string $installedVersion,
    ): self {
        return new self(
            'incompatible',
            $module,
            $dependency,
            $constraint,
            $installedVersion,
        );
    }

    /** @param list<string> $cycle */
    public static function cycle(string $module, array $cycle): self
    {
        return new self('cycle', $module, relatedModules: $cycle);
    }

    /** @param list<string> $dependents */
    public static function requiredBy(string $module, array $dependents): self
    {
        return new self('required_by', $module, relatedModules: $dependents);
    }

    /** @param list<string> $relatedModules */
    private static function message(
        string $reason,
        string $module,
        ?string $dependency,
        ?string $constraint,
        ?string $installedVersion,
        array $relatedModules,
    ): string {
        return match ($reason) {
            'missing' => sprintf(
                'Module "%s" requires missing module "%s".',
                $module,
                $dependency,
            ),
            'incompatible' => sprintf(
                'Module "%s" requires module "%s" %s; version %s is installed.',
                $module,
                $dependency,
                $constraint,
                $installedVersion,
            ),
            'cycle' => sprintf(
                'Module dependency cycle detected: %s.',
                implode(' -> ', $relatedModules),
            ),
            'required_by' => sprintf(
                'Module "%s" is required by enabled modules: %s.',
                $module,
                implode(', ', $relatedModules),
            ),
            default => 'Module dependency validation failed.',
        };
    }
}
