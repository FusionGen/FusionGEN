<?php

namespace FusionGen\Emulators;

enum AccountPasswordScheme: string
{
    case ShaPassHash = 'sha_pass_hash';
    case Srp6 = 'srp6';
    case MangosSrp6Hex = 'mangos_srp6_hex';
}
