<?php

namespace Modules\Ucp\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $view = ['filter' => ['auth', 'permission:ucp.view']];
        $settings = [
            'filter' => ['auth', 'permission:ucp.update_account'],
        ];
        $sensitiveSettings = [
            'filter' => [
                'auth',
                'permission:ucp.update_account',
                'totpstepup:ucp/settings',
            ],
        ];
        $sensitiveSecurity = [
            'filter' => [
                'auth',
                'permission:ucp.update_account',
                'totpstepup:ucp/security',
            ],
        ];
        $expansion = [
            'filter' => ['auth', 'permission:ucp.change_expansion'],
        ];
        $menuAdmin = [
            'filter' => ['auth', 'permission:ucp.manage_menu', 'audit:admin'],
        ];

        $routes->get(
            'ucp',
            'Modules\\Ucp\\Controllers\\UcpController::index',
            $view + ['as' => 'ucp.index'],
        );
        $routes->get(
            'ucp/settings',
            'Modules\\Ucp\\Controllers\\SettingsController::index',
            $settings + ['as' => 'ucp.settings'],
        );
        $routes->post(
            'ucp/settings/profile',
            'Modules\\Ucp\\Controllers\\SettingsController::updateProfile',
            $settings + ['as' => 'ucp.settings.profile'],
        );
        $routes->post(
            'ucp/settings/password',
            'Modules\\Ucp\\Controllers\\SettingsController::updatePassword',
            $sensitiveSettings + ['as' => 'ucp.settings.password'],
        );
        $routes->post(
            'ucp/settings/export',
            'Modules\\Ucp\\Controllers\\SettingsController::exportAccountData',
            $sensitiveSettings + ['as' => 'ucp.settings.export'],
        );
        $routes->post(
            'ucp/settings/delete',
            'Modules\\Ucp\\Controllers\\SettingsController::deleteAccount',
            $sensitiveSettings + ['as' => 'ucp.settings.delete'],
        );
        $routes->get(
            'ucp/security',
            'Modules\\Ucp\\Controllers\\SecurityController::index',
            $settings + ['as' => 'ucp.security'],
        );
        $routes->post(
            'ucp/security/emails',
            'Modules\\Ucp\\Controllers\\SecurityController::saveEmails',
            $sensitiveSecurity + ['as' => 'ucp.security.emails'],
        );
        $routes->get(
            'ucp/security/totp-qr',
            'Modules\\Ucp\\Controllers\\SecurityController::totpQrCode',
            $settings + ['as' => 'ucp.security.totp_qr'],
        );
        $routes->post(
            'ucp/security/enable',
            'Modules\\Ucp\\Controllers\\SecurityController::enable',
            $settings + ['as' => 'ucp.security.enable'],
        );
        $routes->post(
            'ucp/security/disable',
            'Modules\\Ucp\\Controllers\\SecurityController::disable',
            $settings + ['as' => 'ucp.security.disable'],
        );
        $routes->get(
            'ucp/security/recovery-codes',
            'Modules\\Ucp\\Controllers\\SecurityController::recoveryCodes',
            $settings + ['as' => 'ucp.security.recovery_codes'],
        );
        $routes->post(
            'ucp/security/recovery-codes/regenerate',
            'Modules\\Ucp\\Controllers\\SecurityController::regenerateRecoveryCodes',
            $settings + ['as' => 'ucp.security.recovery_codes.regenerate'],
        );
        $routes->post(
            'ucp/security/admin-pin',
            'Modules\\Ucp\\Controllers\\SecurityController::changeAdminPin',
            $settings + ['as' => 'ucp.security.admin_pin'],
        );
        $routes->post(
            'ucp/security/admin-pin/reset',
            'Modules\\Ucp\\Controllers\\SecurityController::resetAdminPin',
            $settings + ['as' => 'ucp.security.admin_pin_reset'],
        );
        $routes->post(
            'ucp/security/sessions/(:segment)/revoke',
            'Modules\\Ucp\\Controllers\\SecurityController::revokeSession/$1',
            $sensitiveSecurity + ['as' => 'ucp.security.sessions.revoke'],
        );
        $routes->post(
            'ucp/security/sessions/revoke-others',
            'Modules\\Ucp\\Controllers\\SecurityController::revokeOtherSessions',
            $sensitiveSecurity + ['as' => 'ucp.security.sessions.revoke_others'],
        );
        $routes->get(
            'ucp/avatar',
            'Modules\\Ucp\\Controllers\\AvatarController::index',
            $view + ['as' => 'ucp.avatar'],
        );
        $routes->post(
            'ucp/avatar',
            'Modules\\Ucp\\Controllers\\AvatarController::change',
            $view + ['as' => 'ucp.avatar.change'],
        );
        $routes->get(
            'ucp/expansion',
            'Modules\\Ucp\\Controllers\\ExpansionController::index',
            $expansion + ['as' => 'ucp.expansion'],
        );
        $routes->post(
            'ucp/expansion',
            'Modules\\Ucp\\Controllers\\ExpansionController::update',
            $expansion + ['as' => 'ucp.expansion.update'],
        );
        $routes->get(
            'admin/ucp-menu',
            'Modules\\Ucp\\Controllers\\UcpMenuAdminController::index',
            $menuAdmin + ['as' => 'ucp.admin.menu.index'],
        );
        $routes->get(
            'admin/ucp-menu/new',
            'Modules\\Ucp\\Controllers\\UcpMenuAdminController::createForm',
            $menuAdmin + ['as' => 'ucp.admin.menu.new'],
        );
        $routes->get(
            'admin/ucp-menu/(:num)/edit',
            'Modules\\Ucp\\Controllers\\UcpMenuAdminController::editForm/$1',
            $menuAdmin + ['as' => 'ucp.admin.menu.edit'],
        );
        $routes->post(
            'admin/ucp-menu',
            'Modules\\Ucp\\Controllers\\UcpMenuAdminController::save',
            $menuAdmin + ['as' => 'ucp.admin.menu.save'],
        );
        $routes->post(
            'admin/ucp-menu/(:num)/delete',
            'Modules\\Ucp\\Controllers\\UcpMenuAdminController::delete/$1',
            $menuAdmin + ['as' => 'ucp.admin.menu.delete'],
        );
        $routes->post(
            'admin/ucp-menu/(:num)/move',
            'Modules\\Ucp\\Controllers\\UcpMenuAdminController::move/$1',
            $menuAdmin + ['as' => 'ucp.admin.menu.move'],
        );
    }
}
