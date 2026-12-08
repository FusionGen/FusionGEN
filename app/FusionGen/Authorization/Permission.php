<?php

namespace FusionGen\Authorization;

use InvalidArgumentException;

final class Permission
{
    public function __construct(
        public readonly string $module,
        public readonly string $slug,
    ) {
        if (!self::isModuleSlug($module) || !self::isPermissionSlug($slug)) {
            throw new InvalidArgumentException('Permission identifier is invalid.');
        }
    }

    public static function fromString(string $value): self
    {
        $parts = explode('.', $value);
        if (count($parts) !== 2) {
            throw new InvalidArgumentException('Permission identifier must be module.permission.');
        }

        return new self($parts[0], $parts[1]);
    }

    public function id(): string
    {
        return $this->module . '.' . $this->slug;
    }

    private static function isModuleSlug(string $value): bool
    {
        return preg_match('/^[a-z][a-z0-9_-]*$/', $value) === 1;
    }

    private static function isPermissionSlug(string $value): bool
    {
        return preg_match('/^[a-z][A-Za-z0-9_-]*$/', $value) === 1;
    }
}
