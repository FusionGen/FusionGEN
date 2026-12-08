<?php

return [
    // Must match authserver.conf TOTPMasterSecret for AzerothCore.
    // Leave empty only when the selected core also stores the raw 20-byte secret.
    'totp_master_secret' => '',
    'totp_issuer' => 'FusionGEN',
    'totp_challenge_lifetime' => 300,
    'totp_recovery_code_count' => 10,
    'remember_me_enabled' => true,
    'remember_me_cookie' => 'fusiongen_remember',
    'remember_me_lifetime' => 2_592_000,
    'remember_me_max_tokens' => 10,
];
