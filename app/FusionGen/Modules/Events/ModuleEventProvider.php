<?php

namespace FusionGen\Modules\Events;

/** Opt-in convention for enabled modules that subscribe to application events. */
interface ModuleEventProvider
{
    public function register(): void;
}
