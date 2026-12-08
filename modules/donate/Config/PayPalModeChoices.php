<?php

declare(strict_types=1);

namespace Modules\Donate\Config;

use FusionGen\Modules\ModuleConfigurationChoiceProvider;

final class PayPalModeChoices implements ModuleConfigurationChoiceProvider
{
    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'sandbox' => (string) lang('Donate.configPayPalModeSandbox'),
            'live' => (string) lang('Donate.configPayPalModeLive'),
        ];
    }
}
