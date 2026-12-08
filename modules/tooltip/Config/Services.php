<?php

namespace Modules\Tooltip\Config;

use Modules\Tooltip\Infrastructure\TooltipPresenter;

/** Module-local services are discovered by module_service('tooltip', ...). */
final class Services
{
    private static ?TooltipPresenter $presenter = null;

    public static function presenter(bool $getShared = true): TooltipPresenter
    {
        if ($getShared && self::$presenter !== null) {
            return self::$presenter;
        }

        $presenter = new TooltipPresenter(service('realmItemTemplateReader'), service('spellTextReader'));
        if ($getShared) {
            self::$presenter = $presenter;
        }

        return $presenter;
    }
}
