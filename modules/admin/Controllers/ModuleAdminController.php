<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\ModuleArchiveInstaller;
use FusionGen\Modules\ModuleConfigurationManager;
use FusionGen\Modules\ModuleDependencyException;
use FusionGen\Modules\EssentialModules;
use FusionGen\Modules\ModuleManager;
use FusionGen\Packages\PlatformRequirementException;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use RuntimeException;

/** Native CI4 administration for discovered module activation states. */
final class ModuleAdminController extends Controller
{
    private ModuleManager $modules;
    private ModuleArchiveInstaller $archiveInstaller;
    private ModuleConfigurationManager $configuration;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->modules = service('moduleManager');
        $this->archiveInstaller = service('moduleArchiveInstaller');
        $this->configuration = service('moduleConfiguration');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->renderIndex();
    }

    public function changeState(): ResponseInterface|string
    {
        $input = [
            'module' => trim((string) $this->request->getPost('module')),
            'action' => (string) $this->request->getPost('action'),
            'confirm' => (string) $this->request->getPost('confirm'),
        ];
        if (!$this->validateData($input, [
            'module' => 'required|regex_match[/^[a-z][a-z0-9_-]*$/]|max_length[80]',
            'action' => 'required|in_list[enable,disable,uninstall]',
            'confirm' => 'permit_empty|in_list[delete]',
        ])) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex($this->validator->getErrors()));
        }

        $modules = $this->modules();
        $selected = null;
        foreach ($modules as $module) {
            if ($module['slug'] === $input['module']) {
                $selected = $module;
                break;
            }
        }
        if ($selected === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->text('moduleUnavailable'),
            ]));
        }
        if (
            EssentialModules::contains($selected['slug'])
            && in_array($input['action'], ['disable', 'uninstall'], true)
        ) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->text('adminModuleCannotDisable'),
            ]));
        }
        if ($selected['state'] === 'enabled' && $input['action'] === 'uninstall') {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->text('moduleDisableBeforeUninstall'),
            ]));
        }
        if (
            $input['action'] === 'uninstall'
            && !hash_equals('delete', $input['confirm'])
        ) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->text('moduleUninstallConfirmationRequired'),
            ]));
        }

        try {
            if ($input['action'] === 'enable') {
                $this->modules->enable($selected['slug']);
                $message = lang('Admin.moduleEnabled', [$selected['name']]);
            } elseif ($input['action'] === 'disable') {
                $this->modules->disable($selected['slug']);
                $message = lang('Admin.moduleDisabled', [$selected['name']]);
            } else {
                $result = $this->modules->uninstall($selected['slug']);
                $message = lang('Admin.moduleUninstalled', [
                    $selected['name'],
                    $result['migrations'],
                ]);
            }
        } catch (ModuleDependencyException $exception) {
            log_message('warning', 'Module dependency operation rejected: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->dependencyError($exception),
            ]));
        } catch (PlatformRequirementException $exception) {
            log_message('warning', 'Module platform requirement rejected: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->platformError($exception),
            ]));
        } catch (RuntimeException $exception) {
            log_message('error', 'Module state change failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderIndex([
                'module' => $this->text('moduleStateChangeFailed'),
            ]));
        }

        service('session')->setFlashdata('module_message', $message);

        return $this->response->redirect(site_url('admin/modules'));
    }

    public function upload(): ResponseInterface|string
    {
        if (!$this->validate([
            'module' => 'uploaded[module]|max_size[module,51200]|ext_in[module,zip]',
        ])) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex($this->validator->getErrors()));
        }

        $file = $this->request->getFile('module');
        if (!$file instanceof UploadedFile) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->text('uploadFailed'),
            ]));
        }
        try {
            $slug = $this->archiveInstaller->install($file->getTempName());
        } catch (PlatformRequirementException $exception) {
            log_message('warning', 'Module upload rejected: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->platformError($exception),
            ]));
        } catch (RuntimeException $exception) {
            log_message('error', 'Module upload failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(422)->setBody($this->renderIndex([
                'module' => $this->text('uploadFailed'),
            ]));
        }

        service('moduleDiscovery')->clearCache();
        $this->modules->reconcile();
        service('session')->setFlashdata('module_message', lang('Admin.moduleUploaded', [$slug]));

        return $this->response->redirect(site_url('admin/modules'));
    }

    /** @param array<string, string> $errors */
    private function renderIndex(array $errors = []): string
    {
        $modules = array_map(function (array $module): array {
            $module['isEnabled'] = $module['state'] === 'enabled';
            $module['isUninstalled'] = $module['state'] === 'uninstalled';
            $dependents = $module['required_by'];
            $module['isEssential'] = EssentialModules::contains($module['slug']);
            $module['canDisable'] = !$module['isEssential'] && $dependents === [];
            $module['requiredBy'] = implode(', ', $dependents);
            $module['hasRequiredBy'] = $dependents !== [];
            $module['requiredByText'] = (string) lang(
                'Admin.requiredByModules',
                [$module['requiredBy']],
            );
            $module['dependencies'] = array_map(function (array $dependency): array {
                $dependency['statusText'] = $this->text(
                    'dependencyStatus.' . $dependency['status'],
                );
                $dependency['satisfied'] = $dependency['status'] === 'enabled';

                return $dependency;
            }, $module['requires']);
            $module['hasDependencies'] = $module['dependencies'] !== [];
            $module['migrationSummary'] = (string) lang('Admin.moduleMigrationSummary', [
                $module['migrations']['applied'],
                $module['migrations']['available'],
            ]);
            $module['hasPendingMigrations'] = $module['migrations']['pending'] > 0;
            $module['hasMissingMigrations'] = $module['migrations']['missing'] > 0;
            $module['hasMigrations'] = $module['migrations']['available'] > 0
                || $module['migrations']['missing'] > 0;
            $module['hasConfiguration'] = $this->configuration->hasConfiguration($module['slug']);
            $module['platformCompatible'] = $module['platform_failures'] === [];
            $module['platformStatus'] = $module['platformCompatible']
                ? $this->text('modulePlatformCompatible')
                : implode(' ', array_map(
                    fn (array $failure): string => (string) lang('Admin.modulePlatformFailure', [
                        $failure['component'],
                        $failure['required'],
                        $failure['installed'],
                    ]),
                    $module['platform_failures'],
                ));
            $module['configurationUrl'] = site_url('admin/modules/' . $module['slug'] . '/config');
            $module['status'] = $this->text('status.' . $module['state']);

            return $module;
        }, $this->modules());
        $message = (string) service('session')->getFlashdata('module_message');

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'module_index.tpl', [
            'modules' => $modules,
            'hasModules' => $modules !== [],
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'action' => site_url('admin/modules'),
            'uploadAction' => site_url('admin/modules/upload'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'locale' => $this->request->getLocale(),
        ], title: $this->text('moduleTitle'), locale: $this->request->getLocale());
    }

    /** @return list<array<string, mixed>> */
    private function modules(): array
    {
        $this->modules->reconcile();

        return $this->modules->available($this->request->getLocale());
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    private function dependencyError(ModuleDependencyException $exception): string
    {
        return match ($exception->reason) {
            'missing' => (string) lang('Admin.moduleDependencyMissing', [
                $exception->module,
                $exception->dependency,
            ]),
            'incompatible' => (string) lang('Admin.moduleDependencyIncompatible', [
                $exception->module,
                $exception->dependency,
                $exception->constraint,
                $exception->installedVersion,
            ]),
            'cycle' => (string) lang('Admin.moduleDependencyCycle', [
                implode(' → ', $exception->relatedModules),
            ]),
            'required_by' => (string) lang('Admin.moduleDependencyRequiredBy', [
                $exception->module,
                implode(', ', $exception->relatedModules),
            ]),
            default => $this->text('moduleStateChangeFailed'),
        };
    }

    private function platformError(PlatformRequirementException $exception): string
    {
        return implode(' ', array_map(
            static fn (array $failure): string => (string) lang('Admin.modulePlatformFailure', [
                $failure['component'],
                $failure['required'],
                $failure['installed'],
            ]),
            $exception->failures,
        ));
    }
}
