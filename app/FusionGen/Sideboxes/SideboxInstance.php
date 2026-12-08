<?php

namespace FusionGen\Sideboxes;

use InvalidArgumentException;

/** Immutable placement record read from FusionGEN's existing sideboxes table. */
final class SideboxInstance
{
    public function __construct(
        public readonly int $id,
        public readonly string $type,
        public readonly string $title,
        public readonly ?string $permission,
    ) {
        if ($id <= 0 || preg_match('/^[a-z][a-z0-9_]{0,48}$/', $type) !== 1) {
            throw new InvalidArgumentException('Sidebox placement is invalid.');
        }
    }
}
