<?php

namespace Modules\Donate\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $public = ['filter' => ['auth', 'permission:donate.view']];
        $routes->get(
            'donate',
            'Modules\\Donate\\Controllers\\DonateController::index',
            $public + ['as' => 'donate.index'],
        );
        $routes->post(
            'donate/checkout',
            'Modules\\Donate\\Controllers\\DonateController::checkout',
            $public + ['as' => 'donate.checkout'],
        );
        $routes->get(
            'donate/return/(:segment)',
            'Modules\\Donate\\Controllers\\DonateController::gatewayReturn/$1',
            $public + ['as' => 'donate.gateway.return'],
        );
        $routes->get(
            'donate/cancel/(:segment)',
            'Modules\\Donate\\Controllers\\DonateController::gatewayCancel/$1',
            $public + ['as' => 'donate.gateway.cancel'],
        );

        // Machine-to-machine endpoint: PayPal signatures are verified before any state change.
        $routes->post(
            'donate/paypal/webhook',
            'Modules\\Donate\\Controllers\\PayPalWebhookController::receive',
            ['as' => 'donate.paypal.webhook'],
        );
        $routes->post(
            'donate/stripe/webhook',
            'Modules\\Donate\\Controllers\\StripeWebhookController::receive',
            ['as' => 'donate.stripe.webhook'],
        );
        $routes->post(
            'donate/sellapp/webhook',
            'Modules\\Donate\\Controllers\\SellAppWebhookController::receive',
            ['as' => 'donate.sellapp.webhook'],
        );

        $routes->get(
            'donate/admin',
            'Modules\\Donate\\Controllers\\DonateAdminController::index',
            [
                'filter' => ['auth', 'permission:donate.view_admin'],
                'as' => 'donate.admin.index',
            ],
        );
        $routes->get(
            'donate/admin/packages',
            'Modules\\Donate\\Controllers\\DonateAdminController::packages',
            [
                'filter' => ['auth', 'permission:donate.manage_packages'],
                'as' => 'donate.admin.packages',
            ],
        );
        $routes->get(
            'donate/admin/packages/new',
            'Modules\\Donate\\Controllers\\DonateAdminController::packageCreateForm',
            [
                'filter' => ['auth', 'permission:donate.manage_packages'],
                'as' => 'donate.admin.packages.new',
            ],
        );
        $routes->get(
            'donate/admin/packages/(:num)/edit',
            'Modules\\Donate\\Controllers\\DonateAdminController::packageEditForm/$1',
            [
                'filter' => ['auth', 'permission:donate.manage_packages'],
                'as' => 'donate.admin.packages.edit',
            ],
        );
        $routes->post(
            'donate/admin/packages',
            'Modules\\Donate\\Controllers\\DonateAdminController::createPackage',
            [
                'filter' => ['auth', 'permission:donate.manage_packages'],
                'as' => 'donate.admin.packages.create',
            ],
        );
        $routes->post(
            'donate/admin/packages/(:num)',
            'Modules\\Donate\\Controllers\\DonateAdminController::updatePackage/$1',
            [
                'filter' => ['auth', 'permission:donate.manage_packages'],
                'as' => 'donate.admin.packages.update',
            ],
        );
        $routes->post(
            'donate/admin/packages/(:num)/delete',
            'Modules\\Donate\\Controllers\\DonateAdminController::deletePackage/$1',
            [
                'filter' => ['auth', 'permission:donate.manage_packages'],
                'as' => 'donate.admin.packages.delete',
            ],
        );
        $routes->post(
            'donate/admin/transactions/(:num)/complete',
            'Modules\\Donate\\Controllers\\DonateAdminController::complete/$1',
            [
                'filter' => ['auth', 'permission:donate.complete_manually'],
                'as' => 'donate.admin.transactions.complete',
            ],
        );
    }
}
