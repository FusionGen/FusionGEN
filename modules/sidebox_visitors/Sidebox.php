<?php

declare(strict_types=1);

namespace Modules\SideboxVisitors;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;

/** Conventional provider discovered for a `visitors` sidebox placement. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return module_service('sidebox_visitors', 'view')->sidebox($sidebox->id);
    }
}
