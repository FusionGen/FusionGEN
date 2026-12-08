<?php

declare(strict_types=1);

namespace Modules\SideboxOnlinePlayersExtended;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxOnlinePlayersExtended\Infrastructure\ExtendedStatusView;

/** Conventional provider discovered automatically for an `online_players_extended` sidebox row. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return $this->view()->sidebox($sidebox->id);
    }

    private function view(): ExtendedStatusView
    {
        return module_service('sidebox_online_players_extended', 'view');
    }
}
