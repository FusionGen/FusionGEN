<?php

declare(strict_types=1);

namespace Modules\Register\Config;

use FusionGen\Modules\ModuleConfigurationChoiceProvider;

final class BattleNetSchemeChoices implements ModuleConfigurationChoiceProvider
{
    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'sph' => (string) lang('Register.configBattleNetSchemeSph'),
            'srp6_v1' => (string) lang('Register.configBattleNetSchemeSrp6V1'),
            'srp6_v2' => (string) lang('Register.configBattleNetSchemeSrp6V2'),
        ];
    }
}
