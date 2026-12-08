<?php

namespace FusionGen\Sideboxes;

/** Conventional provider implemented by a native sidebox module. */
interface SideboxProvider
{
    public function render(SideboxInstance $sidebox): string;
}
