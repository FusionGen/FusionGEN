<?php

declare(strict_types=1);

use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\LoginFlowResult;
use FusionGen\Authentication\LoginService;
use FusionGen\Authentication\Totp\Base32;
use FusionGen\Authentication\Totp\EmulatorTotpSecretCodec;
use FusionGen\Authentication\Totp\Totp;
use FusionGen\Authentication\Totp\TotpSecretReader;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Modules\Ucp\Infrastructure\TotpQrCode;
use Tests\Support\InMemoryIdentitySession;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../modules/ucp/Infrastructure/TotpQrCode.php';
require __DIR__ . '/Support/InMemoryIdentitySession.php';

$secret = '12345678901234567890';
$base32 = new Base32();
if (
    $base32->encode($secret) !== 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'
    || $base32->decode($base32->encode($secret)) !== $secret
) {
    throw new RuntimeException('TOTP Base32 encoding is not RFC compatible.');
}

$totp = new Totp();
if ($totp->at($secret, 1) !== '287082' || !$totp->verify($secret, '287082', 59, 0)) {
    throw new RuntimeException('TOTP generation is not RFC 6238 compatible.');
}

$azeroth = EmulatorRegistry::for('azerothcore')->accountTotp;
$trinity = EmulatorRegistry::for('trinity')->accountTotp;
if (
    $azeroth === null
    || $azeroth->column !== 'totp_secret'
    || $trinity === null
    || $trinity->column !== 'totp_secret'
) {
    throw new RuntimeException('Core-specific TOTP account mappings are incomplete.');
}
$definitionFiles = glob(__DIR__ . '/../app/FusionGen/Emulators/Definitions/*.php') ?: [];
if (count($definitionFiles) !== count(EmulatorRegistry::slugs())) {
    throw new RuntimeException('The emulator definition count changed unexpectedly.');
}
foreach ($definitionFiles as $definitionFile) {
    $source = (string) file_get_contents($definitionFile);
    if (!str_contains($source, 'accountTotp:')) {
        throw new RuntimeException('Every emulator file must explicitly own its TOTP mapping: ' . $definitionFile);
    }
}

$oldTrinity = EmulatorRegistry::for('trinity_old')->accountTotp;
if ($oldTrinity === null || $oldTrinity->column !== 'token_key') {
    throw new RuntimeException('The old TrinityCore token_key mapping is missing.');
}
$tokenCodec = new EmulatorTotpSecretCodec('');
if ($tokenCodec->decode($tokenCodec->encode($secret, $oldTrinity), $oldTrinity) !== $secret) {
    throw new RuntimeException('token_key TOTP storage does not round-trip.');
}
$encryptedCodec = new EmulatorTotpSecretCodec('00112233445566778899aabbccddeeff');
$stored = $encryptedCodec->encode($secret, $azeroth);
if (strlen($stored) !== 44 || $encryptedCodec->decode($stored, $azeroth) !== $secret) {
    throw new RuntimeException('AzerothCore encrypted TOTP storage does not round-trip.');
}

$credentials = new class () implements CredentialVerifier {
    public function verify(string $username, string $password): ?Principal
    {
        return $username === 'arthas' && $password === 'secret'
            ? new Principal(42, 'arthas', 'Arthas', 'en')
            : null;
    }
};
$reader = new class ($secret) implements TotpSecretReader {
    public function __construct(private readonly string $secret)
    {
    }

    public function secret(int $accountId): ?string
    {
        return $accountId === 42 ? $this->secret : null;
    }
};
$session = new InMemoryIdentitySession();
$identity = new IdentityService($session);
$login = new LoginService($credentials, $identity, $reader, $session, $totp);
if (
    $login->begin('arthas', 'secret') !== LoginFlowResult::TotpRequired
    || $identity->current() !== null
    || $login->pendingTotpPrincipal()?->accountId !== 42
) {
    throw new RuntimeException('Password verification must not create an identity before TOTP.');
}
$currentCode = $totp->at($secret, intdiv(time(), 30));
if (!$login->completeTotp($currentCode) || $identity->current()?->accountId !== 42) {
    throw new RuntimeException('A valid TOTP challenge must complete sign-in.');
}

$provisioningUri = 'otpauth://totp/FusionGEN%3Aarthas'
    . '?secret=GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'
    . '&issuer=FusionGEN&algorithm=SHA1&digits=6&period=30';
$qrCode = (new TotpQrCode())->render($provisioningUri);
if (
    !str_starts_with(ltrim($qrCode), '<svg')
    || str_contains(strtolower($qrCode), '<script')
    || strlen($qrCode) > 250_000
) {
    throw new RuntimeException('TOTP provisioning must produce a bounded, inert SVG QR code.');
}
foreach (['https://example.test', "otpauth://totp/account\nunsafe"] as $invalidUri) {
    try {
        (new TotpQrCode())->render($invalidUri);
        throw new RuntimeException('An invalid TOTP provisioning URI was accepted.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() === 'An invalid TOTP provisioning URI was accepted.') {
            throw $exception;
        }
    }
}

$authController = (string) file_get_contents(__DIR__ . '/../modules/auth/Controllers/AuthController.php');
$ucpController = (string) file_get_contents(__DIR__ . '/../modules/ucp/Controllers/SecurityController.php');
$ucpRoutes = (string) file_get_contents(__DIR__ . '/../modules/ucp/Config/Routes.php');
$ucpTemplate = (string) file_get_contents(__DIR__ . '/../modules/ucp/Views/security.tpl');
$secretRepository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Authentication/Totp/EmulatorTotpSecrets.php');
foreach (['validateData(', 'LoginFlowResult::TotpRequired', 'completeTotp(', 'loginRateLimiter'] as $expected) {
    if (!str_contains($authController, $expected)) {
        throw new RuntimeException('Secure TOTP login flow is missing: ' . $expected);
    }
}
foreach (['validateData(', 'current_password', 'totp->verify(', 'secrets->save(', 'secrets->remove('] as $expected) {
    if (!str_contains($ucpController, $expected)) {
        throw new RuntimeException('Secure TOTP enrollment flow is missing: ' . $expected);
    }
}
foreach ([
    'function totpQrCode()',
    'enrollment->secret($principal->accountId)',
    "setHeader('Content-Type', 'image/svg+xml; charset=UTF-8')",
    "'Content-Security-Policy'",
    "default-src 'none'; style-src 'none'; sandbox",
    "setHeader('X-Content-Type-Options', 'nosniff')",
    "setHeader('Cross-Origin-Resource-Policy', 'same-origin')",
] as $expected) {
    if (!str_contains($ucpController, $expected)) {
        throw new RuntimeException('Secure TOTP QR delivery is missing: ' . $expected);
    }
}
if (
    !str_contains($ucpRoutes, "'ucp/security/totp-qr'")
    || !str_contains($ucpRoutes, 'SecurityController::totpQrCode')
    || !str_contains($ucpTemplate, 'src="{$totpQrCodeUrl}"')
) {
    throw new RuntimeException('TOTP QR route or Smarty integration is missing.');
}
if (!str_contains($secretRepository, "update([\$definition->column => ''])")) {
    throw new RuntimeException('Disabling TOTP must support non-null emulator account columns.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $auth = require __DIR__ . '/../modules/auth/Language/' . $locale . '/Auth.php';
    $ucp = require __DIR__ . '/../modules/ucp/Language/' . $locale . '/Ucp.php';
    foreach (['totpHeading', 'totpInvalid'] as $key) {
        if (!is_string($auth[$key] ?? null) || $auth[$key] === '') {
            throw new RuntimeException('Auth TOTP translation is missing: ' . $locale . '.' . $key);
        }
    }
    foreach ([
        'security',
        'totpEnable',
        'totpDisable',
        'totpVerificationFailed',
        'totpQrCode',
        'totpQrInstructions',
    ] as $key) {
        if (!is_string($ucp[$key] ?? null) || $ucp[$key] === '') {
            throw new RuntimeException('UCP TOTP translation is missing: ' . $locale . '.' . $key);
        }
    }
}

echo 'TOTP contract passed.' . PHP_EOL;
