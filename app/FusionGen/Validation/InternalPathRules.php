<?php

declare(strict_types=1);

namespace FusionGen\Validation;

/** CI4 validation rules for operator-configured public paths. */
final class InternalPathRules
{
    public function internalPublicImage(?string $value, ?string &$error = null): bool
    {
        if (self::isInternalPublicImage($value)) {
            return true;
        }

        $error = (string) lang('FusionGenValidation.internalPublicImage');

        return false;
    }

    public static function isInternalPublicImage(?string $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (
            strlen($value) > 2048
            || preg_match('#^/[A-Za-z0-9][A-Za-z0-9._~/-]*\.(?:avif|gif|jpe?g|png|webp)$#i', $value) !== 1
        ) {
            return false;
        }

        foreach (explode('/', $value) as $segment) {
            if ($segment === '.' || $segment === '..') {
                return false;
            }
        }

        return !str_contains($value, '//');
    }
}
