<?php

namespace Modules\Admin\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get('maintenance/database-backups/ticket', 'Modules\\Admin\\Controllers\\DatabaseBackupWorkerController::ticket');
        $routes->post('maintenance/database-backups/run', 'Modules\\Admin\\Controllers\\DatabaseBackupWorkerController::run');
        $routes->get(
            'admin/access/token',
            'Modules\\Admin\\Controllers\\AdminAccessController::token',
            ['filter' => 'auth', 'as' => 'admin.access.token'],
        );
        $routes->get(
            'admin/access',
            'Modules\\Admin\\Controllers\\AdminAccessController::index',
            ['filter' => 'auth', 'as' => 'admin.access'],
        );
        $routes->post(
            'admin/access',
            'Modules\\Admin\\Controllers\\AdminAccessController::submit',
            ['filter' => 'auth', 'as' => 'admin.access.submit'],
        );
        $dashboardOptions = ['filter' => ['auth', 'permission:admin.view_dashboard', 'audit:admin']];
        $routes->get('admin', 'Modules\\Admin\\Controllers\\OperationsAdminController::dashboard', $dashboardOptions + ['as' => 'admin.dashboard']);

        $options = ['filter' => ['auth', 'permission:admin.manage_theme', 'audit:admin']];
        $routes->get('admin/theme', 'Modules\\Admin\\Controllers\\ThemeAdminController::index', $options + ['as' => 'admin.theme.index']);
        $routes->post('admin/theme', 'Modules\\Admin\\Controllers\\ThemeAdminController::activate', $options + ['as' => 'admin.theme.activate']);
        $moduleOptions = ['filter' => ['auth', 'permission:admin.manage_modules', 'audit:admin']];
        $routes->get('admin/modules', 'Modules\\Admin\\Controllers\\ModuleAdminController::index', $moduleOptions + ['as' => 'admin.modules.index']);
        $routes->post('admin/modules', 'Modules\\Admin\\Controllers\\ModuleAdminController::changeState', $moduleOptions + ['as' => 'admin.modules.change_state']);
        $routes->post('admin/modules/upload', 'Modules\\Admin\\Controllers\\ModuleAdminController::upload', $moduleOptions + ['as' => 'admin.modules.upload']);
        $configOptions = ['filter' => ['auth', 'permission:admin.manage_module_configs', 'audit:admin']];
        $routes->get('admin/modules/(:segment)/config', 'Modules\\Admin\\Controllers\\ModuleConfigurationAdminController::form/$1', $configOptions + ['as' => 'admin.modules.config.form']);
        $routes->post('admin/modules/(:segment)/config', 'Modules\\Admin\\Controllers\\ModuleConfigurationAdminController::save/$1', $configOptions + ['as' => 'admin.modules.config.save']);
        $realmOptions = ['filter' => ['auth', 'permission:admin.manage_realms', 'audit:admin']];
        $routes->get('admin/realms', 'Modules\\Admin\\Controllers\\RealmAdminController::index', $realmOptions + ['as' => 'admin.realms.index']);
        $routes->get('admin/realms/create', 'Modules\\Admin\\Controllers\\RealmAdminController::createForm', $realmOptions + ['as' => 'admin.realms.create_form']);
        $routes->post('admin/realms', 'Modules\\Admin\\Controllers\\RealmAdminController::create', $realmOptions + ['as' => 'admin.realms.create']);
        $routes->get('admin/realms/(:num)', 'Modules\\Admin\\Controllers\\RealmAdminController::edit/$1', $realmOptions + ['as' => 'admin.realms.edit']);
        $routes->post('admin/realms/(:num)', 'Modules\\Admin\\Controllers\\RealmAdminController::update/$1', $realmOptions + ['as' => 'admin.realms.update']);
        $routes->post('admin/realms/(:num)/test-console', 'Modules\\Admin\\Controllers\\RealmAdminController::testConsole/$1', $realmOptions + ['as' => 'admin.realms.test_console']);
        $routes->post('admin/realms/(:num)/diagnose', 'Modules\\Admin\\Controllers\\RealmAdminController::diagnose/$1', $realmOptions + ['as' => 'admin.realms.diagnose']);
        $routes->post('admin/realms/(:num)/delete', 'Modules\\Admin\\Controllers\\RealmAdminController::delete/$1', $realmOptions + ['as' => 'admin.realms.delete']);
        $settingsOptions = ['filter' => ['auth', 'permission:admin.manage_settings', 'audit:admin']];
        $routes->get('admin/settings', 'Modules\\Admin\\Controllers\\SettingsAdminController::index', $settingsOptions + ['as' => 'admin.settings.index']);
        $routes->post('admin/settings/connections/protect', 'Modules\\Admin\\Controllers\\SettingsAdminController::protectConnections', [
            'filter' => ['auth', 'permission:admin.manage_settings', 'audit:admin', 'totpstepup:admin/settings'],
            'as' => 'admin.settings.connections.protect',
        ]);
        $routes->post('admin/settings/website', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveWebsite', $settingsOptions + ['as' => 'admin.settings.website']);
        $routes->post('admin/settings/mail', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveMail', $settingsOptions + ['as' => 'admin.settings.mail']);
        $routes->post('admin/settings/mail/test', 'Modules\\Admin\\Controllers\\SettingsAdminController::testMail', $settingsOptions + ['as' => 'admin.settings.mail.test']);
        $routes->get('admin/settings/mail/test/token', 'Modules\\Admin\\Controllers\\SettingsAdminController::testMailToken', $settingsOptions + ['as' => 'admin.settings.mail.test.token']);
        $routes->post('admin/settings/performance', 'Modules\\Admin\\Controllers\\SettingsAdminController::savePerformance', $settingsOptions + ['as' => 'admin.settings.performance']);
        $routes->post('admin/settings/social', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveSocial', $settingsOptions + ['as' => 'admin.settings.social']);
        $routes->post('admin/settings/cdn', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveCdn', $settingsOptions + ['as' => 'admin.settings.cdn']);
        $routes->post('admin/settings/security', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveSecurity', $settingsOptions + ['as' => 'admin.settings.security']);
        $routes->post('admin/settings/appearance', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveAppearance', $settingsOptions + ['as' => 'admin.settings.appearance']);
        $routes->post('admin/settings/language', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveLanguage', $settingsOptions + ['as' => 'admin.settings.language']);
        $routes->post('admin/settings/maintenance', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveMaintenance', $settingsOptions + ['as' => 'admin.settings.maintenance']);
        $routes->post('admin/settings/slider', 'Modules\\Admin\\Controllers\\SettingsAdminController::saveSlider', $settingsOptions + ['as' => 'admin.settings.slider']);

        $aclOptions = ['filter' => ['auth', 'permission:admin.manage_acl', 'audit:admin']];
        $routes->get('admin/acl', 'Modules\\Admin\\Controllers\\AclAdminController::index', $aclOptions + ['as' => 'admin.acl.index']);
        $routes->get('admin/acl/groups/new', 'Modules\\Admin\\Controllers\\AclAdminController::newGroup', $aclOptions + ['as' => 'admin.acl.groups.new']);
        $routes->get('admin/acl/groups/(:num)/edit', 'Modules\\Admin\\Controllers\\AclAdminController::editGroup/$1', $aclOptions + ['as' => 'admin.acl.groups.edit']);
        $routes->post('admin/acl/groups', 'Modules\\Admin\\Controllers\\AclAdminController::saveGroup', $aclOptions + ['as' => 'admin.acl.groups.save']);
        $routes->post('admin/acl/groups/(:num)/delete', 'Modules\\Admin\\Controllers\\AclAdminController::deleteGroup/$1', $aclOptions + ['as' => 'admin.acl.groups.delete']);
        $routes->post('admin/acl/groups/(:num)/permissions', 'Modules\\Admin\\Controllers\\AclAdminController::savePermissions/$1', $aclOptions + ['as' => 'admin.acl.groups.permissions']);
        $routes->post('admin/acl/groups/(:num)/members', 'Modules\\Admin\\Controllers\\AclAdminController::addMember/$1', $aclOptions + ['as' => 'admin.acl.groups.members.add']);
        $routes->post('admin/acl/groups/(:num)/members/(:num)/delete', 'Modules\\Admin\\Controllers\\AclAdminController::removeMember/$1/$2', $aclOptions + ['as' => 'admin.acl.groups.members.delete']);

        $accountOptions = ['filter' => ['auth', 'permission:admin.manage_accounts', 'audit:admin']];
        $routes->get('admin/accounts', 'Modules\\Admin\\Controllers\\AccountAdminController::index', $accountOptions + ['as' => 'admin.accounts.index']);
        $routes->get('admin/accounts/table', 'Modules\\Admin\\Controllers\\AccountAdminController::table', $accountOptions + ['as' => 'admin.accounts.table']);
        $routes->post('admin/accounts/(:num)', 'Modules\\Admin\\Controllers\\AccountAdminController::update/$1', $accountOptions + ['as' => 'admin.accounts.update']);
        $pinResetOptions = ['filter' => ['auth', 'permission:admin.reset_admin_pins', 'audit:admin']];
        $routes->get('admin/accounts/(:num)/security', 'Modules\\Admin\\Controllers\\AccountAdminController::security/$1', $pinResetOptions + ['as' => 'admin.accounts.security']);
        $routes->post('admin/accounts/(:num)/security/reset-pin', 'Modules\\Admin\\Controllers\\AccountAdminController::resetPin/$1', $pinResetOptions + ['as' => 'admin.accounts.reset_pin']);

        $contentSections = [
            'menu' => ['filter' => 'permission:admin.manage_menu', 'new' => 'newMenu', 'edit' => 'editMenu', 'save' => 'saveMenu', 'delete' => 'deleteMenu'],
            'sideboxes' => ['filter' => 'permission:admin.manage_sideboxes', 'new' => 'newSidebox', 'edit' => 'editSidebox', 'save' => 'saveSidebox', 'delete' => 'deleteSidebox'],
            'slides' => ['filter' => 'permission:admin.manage_slider', 'new' => 'newSlide', 'edit' => 'editSlide', 'save' => 'saveSlide', 'delete' => 'deleteSlide'],
        ];
        foreach ($contentSections as $section => $definition) {
            $contentOptions = ['filter' => ['auth', $definition['filter'], 'audit:admin']];
            $routes->get('admin/' . $section, 'Modules\\Admin\\Controllers\\ContentAdminController::' . $section, $contentOptions + ['as' => 'admin.' . $section . '.index']);
            $routes->get('admin/' . $section . '/new', 'Modules\\Admin\\Controllers\\ContentAdminController::' . $definition['new'], $contentOptions + ['as' => 'admin.' . $section . '.new']);
            $routes->get('admin/' . $section . '/(:num)/edit', 'Modules\\Admin\\Controllers\\ContentAdminController::' . $definition['edit'] . '/$1', $contentOptions + ['as' => 'admin.' . $section . '.edit']);
            $routes->post('admin/' . $section, 'Modules\\Admin\\Controllers\\ContentAdminController::' . $definition['save'], $contentOptions + ['as' => 'admin.' . $section . '.save']);
            $routes->post('admin/' . $section . '/(:num)/delete', 'Modules\\Admin\\Controllers\\ContentAdminController::' . $definition['delete'] . '/$1', $contentOptions + ['as' => 'admin.' . $section . '.delete']);
            $routes->post('admin/' . $section . '/(:num)/move', 'Modules\\Admin\\Controllers\\ContentAdminController::move/' . $section . '/$1', $contentOptions + ['as' => 'admin.' . $section . '.move']);
        }

        $logOptions = ['filter' => ['auth', 'permission:admin.view_logs', 'audit:admin']];
        $routes->get('admin/logs', 'Modules\\Admin\\Controllers\\OperationsAdminController::logs', $logOptions + ['as' => 'admin.logs.index']);
        $emailOptions = ['filter' => ['auth', 'permission:admin.manage_email', 'audit:admin']];
        $routes->get(
            'admin/email',
            'Modules\\Admin\\Controllers\\OperationsAdminController::email',
            $emailOptions + ['as' => 'admin.email.index'],
        );
        $routes->post(
            'admin/email/templates/(:num)',
            'Modules\\Admin\\Controllers\\OperationsAdminController::saveEmailTemplate/$1',
            $emailOptions + ['as' => 'admin.email.templates.save'],
        );
        $routes->post(
            'admin/email/queue/(:num)/retry',
            'Modules\\Admin\\Controllers\\OperationsAdminController::retryQueuedEmail/$1',
            $emailOptions + ['as' => 'admin.email.queue.retry'],
        );
        $routes->post(
            'admin/email/queue/(:num)/discard',
            'Modules\\Admin\\Controllers\\OperationsAdminController::discardQueuedEmail/$1',
            $emailOptions + ['as' => 'admin.email.queue.discard'],
        );
        $cacheOptions = ['filter' => ['auth', 'permission:admin.manage_cache', 'audit:admin']];
        $routes->get('admin/cache', 'Modules\\Admin\\Controllers\\OperationsAdminController::cache', $cacheOptions + ['as' => 'admin.cache.index']);
        $routes->post('admin/cache/clear', 'Modules\\Admin\\Controllers\\OperationsAdminController::clearCache', $cacheOptions + ['as' => 'admin.cache.clear']);
        $sessionOptions = ['filter' => ['auth', 'permission:admin.view_sessions', 'audit:admin']];
        $routes->get('admin/sessions', 'Modules\\Admin\\Controllers\\OperationsAdminController::sessions', $sessionOptions + ['as' => 'admin.sessions.index']);
        $routes->post('admin/sessions/purge', 'Modules\\Admin\\Controllers\\OperationsAdminController::purgeSessions', $sessionOptions + ['as' => 'admin.sessions.purge']);
        $backupOptions = ['filter' => ['auth', 'permission:admin.manage_backups', 'audit:admin']];
        $routes->post('admin/backups/settings', 'Modules\\Admin\\Controllers\\DatabaseBackupAdminController::save', $backupOptions);
        $routes->post('admin/backups/queue/(:segment)', 'Modules\\Admin\\Controllers\\DatabaseBackupAdminController::queue/$1', $backupOptions);
        $routes->get('admin/backups/database/(:segment)/(:segment)', 'Modules\\Admin\\Controllers\\DatabaseBackupAdminController::download/$1/$2', $backupOptions);
        $routes->get('admin/backups', 'Modules\\Admin\\Controllers\\OperationsAdminController::backups', $backupOptions + ['as' => 'admin.backups.index']);
        $routes->post('admin/backups', 'Modules\\Admin\\Controllers\\OperationsAdminController::createBackup', $backupOptions + ['as' => 'admin.backups.create']);
        $routes->get('admin/backups/(:num)/download', 'Modules\\Admin\\Controllers\\OperationsAdminController::downloadBackup/$1', $backupOptions + ['as' => 'admin.backups.download']);
        $routes->post('admin/backups/(:num)/restore', 'Modules\\Admin\\Controllers\\OperationsAdminController::restoreBackup/$1', $backupOptions + ['as' => 'admin.backups.restore']);
        $routes->post('admin/backups/(:num)/delete', 'Modules\\Admin\\Controllers\\OperationsAdminController::deleteBackup/$1', $backupOptions + ['as' => 'admin.backups.delete']);
        $updateOptions = [
            'filter' => [
                'auth',
                'permission:admin.manage_updates',
                'audit:admin',
            ],
        ];
        $routes->get(
            'admin/updates',
            'Modules\\Admin\\Controllers\\UpdateAdminController::index',
            $updateOptions + ['as' => 'admin.updates.index'],
        );
        $routes->get(
            'admin/updates/preflight',
            'Modules\\Admin\\Controllers\\UpdateAdminController::preflight',
            $updateOptions + ['as' => 'admin.updates.preflight'],
        );
        $routes->post(
            'admin/updates/check',
            'Modules\\Admin\\Controllers\\UpdateAdminController::check',
            $updateOptions + ['as' => 'admin.updates.check'],
        );
        $routes->post(
            'admin/updates/dashboard',
            'Modules\\Admin\\Controllers\\UpdateAdminController::dashboardStatus',
            $updateOptions + ['as' => 'admin.updates.dashboard_status'],
        );
        $routes->post(
            'admin/updates/install',
            'Modules\\Admin\\Controllers\\UpdateAdminController::install',
            $updateOptions + ['as' => 'admin.updates.install'],
        );
    }
}
