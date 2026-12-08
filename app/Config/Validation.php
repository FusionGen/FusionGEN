<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Validation\StrictRules\CreditCardRules;
use CodeIgniter\Validation\StrictRules\FileRules;
use CodeIgniter\Validation\StrictRules\FormatRules;
use CodeIgniter\Validation\StrictRules\Rules;
use FusionGen\Validation\InternalPathRules;
use FusionGen\Validation\NetworkEndpointRules;
use FusionGen\Validation\SecureUrlRules;

class Validation extends BaseConfig
{
    /** @var list<class-string> */
    public array $ruleSets = [
        Rules::class,
        FormatRules::class,
        FileRules::class,
        CreditCardRules::class,
        InternalPathRules::class,
        NetworkEndpointRules::class,
        SecureUrlRules::class,
    ];

    /** @var array<string, string> */
    public array $templates = [
        'list' => 'CodeIgniter\\Validation\\Views\\list',
        'single' => 'CodeIgniter\\Validation\\Views\\single',
    ];
}
