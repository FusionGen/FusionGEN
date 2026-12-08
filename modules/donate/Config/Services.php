<?php

namespace Modules\Donate\Config;

use CodeIgniter\Database\Config as Database;
use Config\Authentication;
use Config\Services as AppServices;
use FusionGen\Authentication\RecoveryAccountRepository;
use Modules\Donate\Gateways\GatewayDiscovery;
use Modules\Donate\Gateways\GatewayRegistry;
use Modules\Donate\Gateways\PayPalGateway;
use Modules\Donate\Gateways\SellAppGateway;
use Modules\Donate\Gateways\StripeGateway;
use Modules\Donate\Infrastructure\DonationPackageRepository;
use Modules\Donate\Infrastructure\DonationRepository;
use Modules\Donate\Infrastructure\DonationWebhookRepository;
use Modules\Donate\Infrastructure\PayPalApiClient;
use Modules\Donate\Infrastructure\SellAppApiClient;
use Modules\Donate\Infrastructure\StripeApiClient;
use Modules\Donate\Services\DonationService;

final class Services
{
    public static function donationService(bool $getShared = true): DonationService
    {
        return new DonationService(
            module_service('donate', 'donationRepository'),
            module_service('donate', 'packages'),
            module_service('donate', 'gateways'),
            new RecoveryAccountRepository(
                Database::connect('account'),
                AppServices::realmRegistry(),
                config(Authentication::class),
            ),
        );
    }

    public static function donationRepository(bool $getShared = true): DonationRepository
    {
        return new DonationRepository(db_connect(), service('fusionDataCache'));
    }

    public static function packages(bool $getShared = true): DonationPackageRepository
    {
        return new DonationPackageRepository(db_connect(), service('fusionDataCache'));
    }

    public static function webhookRepository(bool $getShared = true): DonationWebhookRepository
    {
        return new DonationWebhookRepository(db_connect());
    }

    public static function gateways(bool $getShared = true): GatewayRegistry
    {
        return new GatewayRegistry([
            module_service('donate', 'paypalGateway'),
            module_service('donate', 'stripeGateway'),
            module_service('donate', 'sellAppGateway'),
            ...module_service('donate', 'gatewayDiscovery')->discover(),
        ]);
    }

    public static function gatewayDiscovery(bool $getShared = true): GatewayDiscovery
    {
        return new GatewayDiscovery(
            AppServices::moduleRuntimeRegistry(),
            AppServices::moduleServiceRegistry(),
        );
    }

    public static function paypalGateway(bool $getShared = true): PayPalGateway
    {
        /** @var array<string, mixed> $configuration */
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'PayPal.php';

        return new PayPalGateway(new PayPalApiClient(
            AppServices::boundedCurlRequest(false),
            service('cache'),
            $configuration,
        ));
    }

    public static function stripeGateway(bool $getShared = true): StripeGateway
    {
        /** @var array<string, mixed> $configuration */
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Stripe.php';

        return new StripeGateway(new StripeApiClient(
            AppServices::boundedCurlRequest(false),
            $configuration,
        ));
    }

    public static function sellAppGateway(bool $getShared = true): SellAppGateway
    {
        /** @var array<string, mixed> $configuration */
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'SellApp.php';

        return new SellAppGateway(new SellAppApiClient(
            AppServices::boundedCurlRequest(false),
            $configuration,
            site_url('donate/sellapp/webhook'),
        ));
    }
}
