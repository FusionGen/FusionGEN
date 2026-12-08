<?php

namespace Modules\Register\Config;

use Config\Authentication;
use Config\Database;
use Config\FusionGen;
use Config\Site;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmDescriptor;
use Modules\Register\Infrastructure\EmulatorAccountRegistrar;
use Modules\Register\Infrastructure\PendingRegistrationRepository;
use Modules\Register\Infrastructure\RegistrationCaptcha;
use Modules\Register\Infrastructure\RegistrationConfiguration;
use Modules\Register\Infrastructure\RegistrationRateLimiter;
use Modules\Register\Services\RegistrationEventDispatcher;
use Modules\Register\Services\RegistrationService;
use Throwable;

final class Services
{
    private static ?RegistrationCaptcha $captcha = null;
    private static ?RegistrationRateLimiter $limiter = null;
    private static ?RegistrationService $registration = null;
    private static ?RegistrationEventDispatcher $registrationEvents = null;

    public static function registrationEvents(
        bool $getShared = true,
    ): RegistrationEventDispatcher {
        if ($getShared && self::$registrationEvents !== null) {
            return self::$registrationEvents;
        }

        $events = new RegistrationEventDispatcher();
        if ($getShared) {
            self::$registrationEvents = $events;
        }

        return $events;
    }

    public static function captcha(bool $getShared = true): RegistrationCaptcha
    {
        if ($getShared && self::$captcha !== null) {
            return self::$captcha;
        }

        $captcha = new RegistrationCaptcha(service('session'));
        if ($getShared) {
            self::$captcha = $captcha;
        }

        return $captcha;
    }

    public static function limiter(bool $getShared = true): RegistrationRateLimiter
    {
        if ($getShared && self::$limiter !== null) {
            return self::$limiter;
        }

        $configuration = self::configuration();
        $limiter = new RegistrationRateLimiter(
            Database::connect(),
            config(FusionGen::class)->loginRateLimitSecret,
            $configuration->requestThreshold,
            $configuration->blockDuration,
        );
        if ($getShared) {
            self::$limiter = $limiter;
        }

        return $limiter;
    }

    public static function registration(
        bool $getShared = true,
    ): RegistrationService {
        if ($getShared && self::$registration !== null) {
            return self::$registration;
        }

        $configuration = self::configuration();
        $realm = self::authenticationRealm();
        $secret = config(FusionGen::class)->loginRateLimitSecret;
        $service = new RegistrationService(
            self::accountRegistrar($configuration, $realm),
            new PendingRegistrationRepository(
                Database::connect(),
                service('encrypter'),
                $secret,
            ),
            service('queuedMailDispatcher'),
            module_service('auth', 'login'),
            $configuration,
            self::registrationEvents(),
            $realm,
            config(Site::class)->maxExpansion,
        );
        if ($getShared) {
            self::$registration = $service;
        }

        return $service;
    }

    private static function configuration(): RegistrationConfiguration
    {
        /** @var array<string, mixed> $values */
        $values = require __DIR__ . DIRECTORY_SEPARATOR . 'Settings.php';

        return new RegistrationConfiguration($values);
    }

    private static function accountRegistrar(
        RegistrationConfiguration $configuration,
        ?RealmDescriptor $realm,
    ): ?EmulatorAccountRegistrar {
        try {
            if ($realm === null) {
                return null;
            }

            return new EmulatorAccountRegistrar(
                Database::connect('account'),
                Database::connect(),
                EmulatorRegistry::for($realm->emulator),
                $configuration->battleNet,
                $configuration->battleNetScheme,
            );
        } catch (Throwable) {
            return null;
        }
    }

    private static function authenticationRealm(): ?RealmDescriptor
    {
        try {
            return service('realmRegistry')->authenticationRealm(
                config(Authentication::class)->realmId,
            );
        } catch (Throwable) {
            return null;
        }
    }
}
