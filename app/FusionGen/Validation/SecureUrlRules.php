<?php

declare(strict_types=1);

namespace FusionGen\Validation;

use FusionGen\Assets\CdnUrlPolicy;

/** CI4 validation rules for security-sensitive operator URLs. */
final class SecureUrlRules
{
    public function analyticsMeasurementId(?string $value, ?string &$error = null): bool
    {
        if ($value !== null && ($value === '' || preg_match('/^G-[A-Za-z0-9]{6,20}$/D', $value) === 1)) {
            return true;
        }

        $error = (string) lang('FusionGenValidation.analyticsMeasurementId');

        return false;
    }

    public function secureCdnUrl(?string $value, ?string &$error = null): bool
    {
        if ($value !== null && CdnUrlPolicy::isValid($value)) {
            return true;
        }

        $error = (string) lang('FusionGenValidation.secureCdnUrl');

        return false;
    }

    public function instagramProfileUrl(?string $value, ?string &$error = null): bool
    {
        if ($value !== null && InstagramUrlPolicy::normalize($value) !== null) {
            return true;
        }

        $error = (string) lang('FusionGenValidation.instagramProfileUrl');

        return false;
    }
}
