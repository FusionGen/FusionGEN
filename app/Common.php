<?php

use FusionGen\Localization\ClientLanguageRegistry;

/** Registers a CI4 language phrase for the current response's client-side scripts. */
function clientLang(string $id, string $file = 'Main'): void
{
    /** @var ClientLanguageRegistry $registry */
    $registry = service('clientLanguage');
    $registry->register($id, $file);
}

/** Resolves an opt-in service from modules/<slug>/Config/Services.php. */
function module_service(string $module, string $service, bool $getShared = true): object
{
    return service('moduleServiceRegistry')->get($module, $service, $getShared);
}
