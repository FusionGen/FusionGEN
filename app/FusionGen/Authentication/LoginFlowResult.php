<?php

namespace FusionGen\Authentication;

enum LoginFlowResult
{
    case InvalidCredentials;
    case SignedIn;
    case TotpRequired;
}
