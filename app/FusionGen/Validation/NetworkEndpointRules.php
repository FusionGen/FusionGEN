<?php

declare(strict_types=1);

namespace FusionGen\Validation;

use FusionGen\Http\NetworkEndpointPolicy;

/** CI4 validation rules for intentionally operator-managed network endpoints. */
final class NetworkEndpointRules
{
    public function networkHostname(?string $value, ?string &$error = null): bool
    {
        if ($value !== null && NetworkEndpointPolicy::isValidHostname($value)) {
            return true;
        }

        $error = (string) lang('FusionGenValidation.networkHostname');

        return false;
    }
}
