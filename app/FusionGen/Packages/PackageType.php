<?php

namespace FusionGen\Packages;

enum PackageType: string
{
    case Module = 'module';
    case Theme = 'theme';

    public function publicDirectory(): string
    {
        return $this->value . 's';
    }
}
