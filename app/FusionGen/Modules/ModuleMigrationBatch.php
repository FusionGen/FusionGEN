<?php

declare(strict_types=1);

namespace FusionGen\Modules;

/** Records only migrations newly applied during one activation attempt. */
final class ModuleMigrationBatch
{
    /** @param list<string> $appliedPaths */
    public function __construct(
        public readonly string $slug,
        public readonly string $modulePath,
        public readonly string $namespace,
        public readonly array $appliedPaths,
    ) {
    }

    public function count(): int
    {
        return count($this->appliedPaths);
    }
}
