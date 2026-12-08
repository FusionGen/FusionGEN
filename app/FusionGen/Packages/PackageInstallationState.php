<?php

namespace FusionGen\Packages;

enum PackageInstallationState: string
{
    case Discovered = 'discovered';
    case Enabled = 'enabled';
    case Disabled = 'disabled';
    case Orphaned = 'orphaned';
    case Uninstalled = 'uninstalled';
}
