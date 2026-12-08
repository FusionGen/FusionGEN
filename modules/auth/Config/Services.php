<?php

namespace Modules\Auth\Config;

use Config\Authentication;
use Config\Cookie;
use Config\Database;
use Config\Encryption;
use Config\FusionGen;
use FusionGen\Authentication\CmsAccountProfileRepository;
use FusionGen\Authentication\PasswordRecoveryRateLimiter;
use FusionGen\Authentication\PasswordRecoveryRepository;
use FusionGen\Authentication\RecoveryAccountRepository;
use FusionGen\Authentication\LoginService;
use FusionGen\Authentication\Totp\EmulatorTotpSecretCodec;
use FusionGen\Authentication\Totp\EmulatorTotpSecrets;
use FusionGen\Authentication\Totp\TotpEnrollmentSession;
use FusionGen\Authentication\Totp\TotpRecoveryCodes;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Identity\Ci4IdentitySession;
use Modules\Auth\Infrastructure\LoginCaptcha;
use Modules\Auth\Infrastructure\EmulatorRememberedAccountReader;
use Modules\Auth\Infrastructure\PasswordRecoveryService;
use Modules\Auth\Infrastructure\RecoveryCaptcha;
use Modules\Auth\Infrastructure\RememberMeConfiguration;
use Modules\Auth\Infrastructure\RememberMeService;
use Modules\Auth\Infrastructure\RememberTokenRepository;
use Modules\Auth\Infrastructure\RememberTokenStore;
use RuntimeException;

final class Services
{
    private static ?PasswordRecoveryService $passwordRecovery = null;
    private static ?RecoveryCaptcha $recoveryCaptcha = null;
    private static ?LoginCaptcha $loginCaptcha = null;
    private static ?EmulatorTotpSecrets $totpSecrets = null;
    private static ?LoginService $login = null;
    private static ?RememberMeService $rememberMe = null;
    private static ?RememberTokenStore $rememberTokens = null;
    private static ?TotpEnrollmentSession $totpEnrollment = null;
    private static ?TotpRecoveryCodes $totpRecoveryCodes = null;

    public static function totpSecrets(
        bool $getShared = true,
    ): EmulatorTotpSecrets {
        if ($getShared && self::$totpSecrets !== null) {
            return self::$totpSecrets;
        }

        $realm = service('realmRegistry')->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            throw new RuntimeException('The authentication realm is unavailable.');
        }
        /** @var array<string, mixed> $security */
        $security = require __DIR__ . DIRECTORY_SEPARATOR . 'Security.php';
        $masterSecret = $security['totp_master_secret'] ?? null;
        if (!is_string($masterSecret)) {
            throw new RuntimeException('The TOTP security configuration is invalid.');
        }

        $repository = new EmulatorTotpSecrets(
            Database::connect('account'),
            EmulatorRegistry::for($realm->emulator),
            new EmulatorTotpSecretCodec($masterSecret),
        );
        if ($getShared) {
            self::$totpSecrets = $repository;
        }

        return $repository;
    }

    public static function login(bool $getShared = true): LoginService
    {
        if ($getShared && self::$login !== null) {
            return self::$login;
        }

        /** @var array<string, mixed> $security */
        $security = require __DIR__ . DIRECTORY_SEPARATOR . 'Security.php';
        $lifetime = $security['totp_challenge_lifetime'] ?? null;
        if (!is_int($lifetime) || $lifetime < 60 || $lifetime > 900) {
            throw new RuntimeException('The TOTP challenge lifetime is invalid.');
        }
        $session = new Ci4IdentitySession(service('session'));
        $login = new LoginService(
            service('credentialVerifier'),
            service('identity'),
            self::totpSecrets(),
            $session,
            recoveryCodes: self::totpRecoveryCodes(),
            challengeLifetime: $lifetime,
        );
        if ($getShared) {
            self::$login = $login;
        }

        return $login;
    }

    public static function rememberMe(bool $getShared = true): RememberMeService
    {
        if ($getShared && self::$rememberMe !== null) {
            return self::$rememberMe;
        }

        /** @var array<string, mixed> $security */
        $security = require __DIR__ . DIRECTORY_SEPARATOR . 'Security.php';
        $realm = service('realmRegistry')->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            throw new RuntimeException('The authentication realm is unavailable.');
        }

        $service = new RememberMeService(
            self::rememberTokens(),
            new EmulatorRememberedAccountReader(
                Database::connect('account'),
                new CmsAccountProfileRepository(Database::connect()),
                EmulatorRegistry::for($realm->emulator),
            ),
            service('accountSessionGuard'),
            service('identity'),
            self::login(),
            RememberMeConfiguration::fromArray($security),
            config(Cookie::class),
            service('accountDeviceSessions'),
        );
        if ($getShared) {
            self::$rememberMe = $service;
        }

        return $service;
    }

    public static function rememberTokens(
        bool $getShared = true,
    ): RememberTokenStore {
        if ($getShared && self::$rememberTokens !== null) {
            return self::$rememberTokens;
        }

        $repository = new RememberTokenRepository(Database::connect());
        if ($getShared) {
            self::$rememberTokens = $repository;
        }

        return $repository;
    }

    public static function totpEnrollment(
        bool $getShared = true,
    ): TotpEnrollmentSession {
        if ($getShared && self::$totpEnrollment !== null) {
            return self::$totpEnrollment;
        }

        /** @var array<string, mixed> $security */
        $security = require __DIR__ . DIRECTORY_SEPARATOR . 'Security.php';
        $issuer = $security['totp_issuer'] ?? null;
        if (!is_string($issuer) || mb_strlen($issuer) > 64) {
            throw new RuntimeException('The TOTP issuer is invalid.');
        }
        $enrollment = new TotpEnrollmentSession(
            new Ci4IdentitySession(service('session')),
            $issuer,
        );
        if ($getShared) {
            self::$totpEnrollment = $enrollment;
        }

        return $enrollment;
    }

    public static function totpRecoveryCodes(
        bool $getShared = true,
    ): TotpRecoveryCodes {
        if ($getShared && self::$totpRecoveryCodes !== null) {
            return self::$totpRecoveryCodes;
        }

        /** @var array<string, mixed> $security */
        $security = require __DIR__ . DIRECTORY_SEPARATOR . 'Security.php';
        $codeCount = $security['totp_recovery_code_count'] ?? null;
        if (!is_int($codeCount) || $codeCount < 5 || $codeCount > 20) {
            throw new RuntimeException('The TOTP recovery code count is invalid.');
        }

        $recoveryCodes = new TotpRecoveryCodes(
            Database::connect(),
            service('accountSessionGuard'),
            config(Encryption::class)->key,
            $codeCount,
        );
        if ($getShared) {
            self::$totpRecoveryCodes = $recoveryCodes;
        }

        return $recoveryCodes;
    }

    public static function loginCaptcha(bool $getShared = true): LoginCaptcha
    {
        if ($getShared && self::$loginCaptcha !== null) {
            return self::$loginCaptcha;
        }

        $captcha = new LoginCaptcha(service('session'));
        if ($getShared) {
            self::$loginCaptcha = $captcha;
        }

        return $captcha;
    }

    public static function recoveryCaptcha(bool $getShared = true): RecoveryCaptcha
    {
        if ($getShared && self::$recoveryCaptcha !== null) {
            return self::$recoveryCaptcha;
        }

        $captcha = new RecoveryCaptcha(service('session'));
        if ($getShared) {
            self::$recoveryCaptcha = $captcha;
        }

        return $captcha;
    }

    public static function passwordRecovery(
        bool $getShared = true,
    ): PasswordRecoveryService {
        if ($getShared && self::$passwordRecovery !== null) {
            return self::$passwordRecovery;
        }

        $database = Database::connect();
        $configuration = config(FusionGen::class);
        $service = new PasswordRecoveryService(
            new RecoveryAccountRepository(
                Database::connect('account'),
                service('realmRegistry'),
                config(Authentication::class),
            ),
            new PasswordRecoveryRepository($database),
            new PasswordRecoveryRateLimiter(
                $database,
                $configuration->loginRateLimitSecret,
            ),
            service('queuedMailDispatcher'),
            service('credentialVerifier'),
        );

        if ($getShared) {
            self::$passwordRecovery = $service;
        }

        return $service;
    }
}
