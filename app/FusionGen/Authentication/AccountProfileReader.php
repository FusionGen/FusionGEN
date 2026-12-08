<?php

namespace FusionGen\Authentication;

use FusionGen\Identity\Principal;

interface AccountProfileReader
{
    public function principalFor(int $accountId, string $username): Principal;
}
