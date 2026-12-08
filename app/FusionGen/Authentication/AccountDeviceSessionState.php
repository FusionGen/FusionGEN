<?php

declare(strict_types=1);

namespace FusionGen\Authentication;

enum AccountDeviceSessionState
{
    case Active;
    case Created;
    case Revoked;
    case Unavailable;
}
