<?php

declare(strict_types=1);

namespace Modules\SideboxStatus;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxStatus\Infrastructure\StatusView;

/** Native realm-status sidebox backed by cached per-emulator population queries. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return $this->view()->sidebox($sidebox->id);
    }

    private function view(): StatusView
    {
        return module_service('sidebox_status', 'view');
    }
}
