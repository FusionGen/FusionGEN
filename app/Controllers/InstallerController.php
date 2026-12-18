<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\AdminSecurity;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Installation\DatabaseConnectionFailure;
use FusionGen\Installation\DatabaseConnectionTester;
use FusionGen\Installation\ConnectionConfigurationWriter;
use FusionGen\Installation\CmsSchemaInstaller;
use FusionGen\Installation\InstallationState;
use FusionGen\Installation\InstallerPreflight;
use FusionGen\Installation\InstallerRealmRepository;
use FusionGen\Installation\OwnerBootstrapper;
use FusionGen\Installation\OwnerConfigurationWriter;
use FusionGen\Installation\FusionConfigurationWriter;
use FusionGen\Installation\InstallationFinalizer;
use FusionGen\Installation\V2UpgradeJob;
use FusionGen\Rendering\SmartyRenderer;
use RuntimeException;
use Throwable;

/** Native CI4 installation entrypoint. It is disabled permanently by its lock. */
final class InstallerController extends Controller
{
    private InstallationState $state;
    private InstallerPreflight $preflight;
    private DatabaseConnectionTester $connectionTester;
    private ConnectionConfigurationWriter $configurationWriter;
    private ?InstallerRealmRepository $realms = null;
    private ?CmsSchemaInstaller $schema = null;
    private ?OwnerBootstrapper $owner = null;
    private ?OwnerConfigurationWriter $ownerWriter = null;
    private ?FusionConfigurationWriter $siteWriter = null;
    private ?InstallationFinalizer $finalizer = null;
    private SmartyRenderer $renderer;

    public function initController($request, $response, $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->state = service('installationState');
        $this->preflight = service('installerPreflight');
        $this->connectionTester = service('installerConnectionTester');
        $this->configurationWriter = service('installerConnectionConfigurationWriter');
        $this->renderer = service('smartyRenderer');
    }

    public function index(): string
    {
        $this->guardNotInstalled();
        $checks = $this->preflight->checks();

        return $this->renderInstaller('index.tpl', 1, (string) lang('Installer.installTitle'), [
            'checks' => $checks,
            'ready' => $this->preflight->passes($checks),
            'passedChecks' => count(array_filter($checks)),
            'totalChecks' => count($checks),
            'checksSummary' => sprintf(
                (string) lang('Installer.checksSummary'),
                count(array_filter($checks)),
                count($checks),
            ),
            'databaseUrl' => site_url('install/database'),
        ]);
    }

    public function databaseForm(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        $checks = $this->preflight->checks();
        if (!$this->preflight->passes($checks)) {
            return $this->response->setStatusCode(503)->setBody($this->renderInstaller(
                'index.tpl',
                1,
                (string) lang('Installer.installTitle'),
                [
                    'checks' => $checks,
                    'ready' => false,
                    'passedChecks' => count(array_filter($checks)),
                    'totalChecks' => count($checks),
                    'checksSummary' => sprintf(
                        (string) lang('Installer.checksSummary'),
                        count(array_filter($checks)),
                        count($checks),
                    ),
                    'databaseUrl' => site_url('install/database'),
                ],
            ));
        }

        return $this->renderDatabase([], array_replace([
            'cms_hostname' => '', 'cms_username' => '', 'cms_password' => '', 'cms_database' => '', 'cms_port' => '3306',
            'account_hostname' => '', 'account_username' => '', 'account_password' => '', 'account_database' => '', 'account_port' => '3306',
        ], $this->recallInput('database')));
    }

    public function database(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        $input = $this->input();
        $this->rememberInput('database', $input);
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderDatabase($this->validator->getErrors(), $input));
        }

        $cms = $this->connection($input, 'cms');
        $account = $this->connection($input, 'account');
        foreach ([
            [(string) lang('Installer.cms'), $cms],
            [(string) lang('Installer.authentication'), $account],
        ] as [$label, $connection]) {
            $result = $this->connectionTester->test($connection);
            if (!$result->connected) {
                return $this->response->setStatusCode(422)->setBody($this->renderDatabase([
                    'database' => $this->connectionFailureMessage($label, $connection['database'], $result->failure),
                ], $input));
            }
        }

        try {
            $this->configurationWriter->write($cms, $account);
        } catch (RuntimeException $exception) {
            log_message('error', 'Installer database configuration write failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderDatabase(['database' => lang('Installer.databaseConfigurationFailed')], $input));
        }

        session()->remove('installer_upgrade_job');

        return $this->response->redirect(site_url('install/schema'));
    }

    public function schema(): string
    {
        $this->guardNotInstalled();

        return $this->renderSchema();
    }

    private function upgradeJobs(): V2UpgradeJob
    {
        return new V2UpgradeJob(WRITEPATH . 'install/upgrades');
    }

    public function upgradeForm(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if (!$this->preflight->passes($this->preflight->checks())) {
            return $this->response->redirect(site_url('install'));
        }
        return $this->renderUpgrade();
    }

    public function startUpgrade(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if (!$this->preflight->passes($this->preflight->checks())) {
            return $this->response->redirect(site_url('install'));
        }
        $input = [];
        $rules = ['confirm' => 'required|in_list[copy-v2]'];
        foreach (['source', 'cms', 'account'] as $group) {
            foreach (['hostname', 'username', 'password', 'database', 'port'] as $field) {
                $value = $this->request->getPost($group . '_' . $field);
                $input[$group . '_' . $field] = is_string($value) ? ($field === 'password' ? $value : trim($value)) : '';
            }
            $rules[$group . '_hostname'] = 'required|max_length[253]|networkHostname';
            $rules[$group . '_username'] = 'required|max_length[128]';
            $rules[$group . '_password'] = 'permit_empty|max_length[255]';
            $rules[$group . '_database'] = 'required|regex_match[/^[a-zA-Z0-9_]{1,64}$/]';
            $rules[$group . '_port'] = 'required|integer|greater_than[0]|less_than_equal_to[65535]';
        }
        $input['confirm'] = $this->request->getPost('confirm');
        if (!$this->validateData($input, $rules)) {
            return $this->response->setStatusCode(422)->setBody($this->renderUpgrade($this->validator->getErrors()));
        }
        try {
            foreach (['source', 'cms', 'account'] as $group) {
                if (!$this->connectionTester->test($this->connection($input, $group))->connected) {
                    throw new RuntimeException('upgradeConnectionFailed');
                }
            }
            $id = $this->upgradeJobs()->start($this->connection($input, 'source'),
                $this->connection($input, 'cms'), $this->connection($input, 'account'));
            service('session')->set('installer_upgrade_job', $id);
        } catch (Throwable $exception) {
            $key = $this->upgradeErrorKey($exception->getMessage());
            return $this->response->setStatusCode(422)->setBody($this->renderUpgrade(['upgrade' => lang('Installer.' . $key)]));
        }
        return $this->response->redirect(site_url('install/upgrade'));
    }

    public function advanceUpgrade(): ResponseInterface
    {
        $this->guardNotInstalled();
        try {
            $id = (string) service('session')->get('installer_upgrade_job');
            $report = $this->upgradeJobs()->advance($id);
            $report['phaseLabel'] = lang('Installer.upgradePhase_' . $report['phase']);
            if (!$this->request->isAJAX()) return $this->response->redirect(site_url('install/upgrade'));
            return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
                'report' => $report, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
                'message' => $report['error'] !== '' ? lang('Installer.' . $this->upgradeErrorKey($report['error'])) : '',
            ]);
        } catch (Throwable $exception) {
            return $this->response->setStatusCode(409)->setHeader('Cache-Control', 'no-store')->setJSON([
                'error' => lang('Installer.' . $this->upgradeErrorKey($exception->getMessage())),
                'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
            ]);
        }
    }

    public function activateUpgrade(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if ($this->request->getPost('confirm') !== 'activate-copy') {
            return $this->response->setStatusCode(422)->setBody($this->renderUpgrade(['upgrade' => lang('Installer.upgradeNotReady')]));
        }
        try {
            $this->upgradeJobs()->activate((string) service('session')->get('installer_upgrade_job'), $this->configurationWriter);
        } catch (Throwable $exception) {
            return $this->response->setStatusCode(409)->setBody($this->renderUpgrade([
                'upgrade' => lang('Installer.' . $this->upgradeErrorKey($exception->getMessage())),
            ]));
        }
        return $this->response->redirect(site_url('install/realms'));
    }

    private function upgradeErrorKey(string $message): string
    {
        return in_array($message, ['upgradeSameDatabase', 'upgradeTargetNotEmpty', 'upgradeUnsupportedIdentifier',
            'upgradeUnsupportedObjects', 'upgradeNotV2', 'upgradeStateFailed', 'upgradeExpired', 'upgradeBusy',
            'upgradeInterrupted', 'upgradeTargetChanged', 'upgradeCopyFailed', 'upgradeSourceChanged',
            'upgradeBalanceMismatch', 'upgradeNotReady', 'upgradeConnectionFailed'], true) ? $message : 'upgradeMigrationFailed';
    }

    private function renderUpgrade(array $errors = []): string
    {
        $id = (string) service('session')->get('installer_upgrade_job');
        $report = [];
        if ($id !== '') {
            try {
                $report = $this->upgradeJobs()->report($id);
                $report['phaseLabel'] = lang('Installer.upgradePhase_' . $report['phase']);
            }
            catch (Throwable) { $errors['upgrade'] = lang('Installer.upgradeExpired'); }
        }
        $this->response->setHeader('Cache-Control', 'no-store');
        return $this->renderInstaller('upgrade.tpl', 2, (string) lang('Installer.upgradeTitle'), [
                'errors' => $errors, 'hasErrors' => $errors !== [], 'hasJob' => $report !== [],
                'report' => $report, 'upgradeStartUrl' => site_url('install/upgrade/start'),
                'upgradeStepUrl' => site_url('install/upgrade/step'), 'upgradeActivateUrl' => site_url('install/upgrade/activate'),
                'upgradeScriptUrl' => base_url('assets/installer/upgrade.js'), 'databaseUrl' => site_url('install/database'),
                'upgradeMessage' => ($report['error'] ?? '') !== '' ? lang('Installer.' . $this->upgradeErrorKey($report['error'])) : '',
                'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
            ]);
    }

    public function initializeSchema(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        $input = ['confirm' => $this->request->getPost('confirm')];
        if (!$this->validateData($input, ['confirm' => 'required|in_list[initialize]'])) {
            return $this->response->setStatusCode(422)->setBody($this->renderSchema($this->validator->getErrors()));
        }
        if (!$this->schemaInstaller()->canInitialize()) {
            return $this->response->setStatusCode(409)->setBody($this->renderSchema(['schema' => lang('Installer.schemaMigrationRequired')]));
        }

        try {
            $this->schemaInstaller()->initialize();
        } catch (RuntimeException $exception) {
            log_message('error', 'Installer CMS schema initialization failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderSchema(['schema' => lang('Installer.schemaInitializationFailed')]));
        }

        return $this->response->redirect(site_url('install/realms'));
    }

    public function realms(): string
    {
        $this->guardNotInstalled();

        return $this->renderRealms([], $this->recallInput('realm'));
    }

    public function detectAuthenticationSchema(): ResponseInterface
    {
        $this->guardNotInstalled();

        try {
            $matches = service('installerAuthenticationSchemaDetector')
                ->detect();
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Installer authentication schema detection failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->authenticationSchemaResponse(503, [
                'status' => 'error',
                'message' => (string) lang(
                    'Installer.authSchemaDetectionFailed',
                ),
                'candidates' => [],
            ]);
        }

        $compatible = array_values(array_filter(
            $matches,
            static fn (array $match): bool => $match['compatible'],
        ));
        $candidates = $compatible !== []
            ? $compatible
            : array_slice($matches, 0, 5);

        return $this->authenticationSchemaResponse(200, [
            'status' => 'success',
            'message' => $compatible !== []
                ? sprintf(
                    (string) lang('Installer.authSchemaMatchesFound'),
                    count($compatible),
                )
                : (string) lang('Installer.authSchemaNoMatch'),
            'candidates' => array_map(
                fn (array $candidate): array => [
                    'slug' => $candidate['slug'],
                    'label' => $candidate['label'],
                    'compatible' => $candidate['compatible'],
                    'coverage' => $candidate['coverage'],
                    'detail' => $candidate['complete']
                        ? (string) lang('Installer.authSchemaComplete')
                        : ($candidate['compatible']
                            ? sprintf(
                                (string) lang(
                                    'Installer.authSchemaOptionalMissing',
                                ),
                                $candidate['missingOptional'],
                            )
                            : sprintf(
                                (string) lang(
                                    'Installer.authSchemaRequiredMissing',
                                ),
                                $candidate['missingRequired'],
                            )),
                ],
                $candidates,
            ),
        ]);
    }

    public function saveRealm(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if (!$this->realmRepository()->isAvailable()) {
            return $this->response->setStatusCode(503)->setBody($this->renderRealms(['realm' => lang('Installer.realmSchemaRequired')]));
        }

        $input = $this->realmInput();
        $this->rememberInput('realm', $input);
        if (!$this->validateData($input, $this->realmRules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderRealms($this->validator->getErrors(), $input));
        }

        try {
            $authMatches = service('installerAuthenticationSchemaDetector')
                ->detect();
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Installer authentication schema validation failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->response->setStatusCode(503)->setBody(
                $this->renderRealms([
                    'realm' => lang('Installer.authSchemaDetectionFailed'),
                ], $input),
            );
        }

        $authMatch = null;
        foreach ($authMatches as $match) {
            if ($match['slug'] === $input['emulator']) {
                $authMatch = $match;

                break;
            }
        }
        if (!is_array($authMatch) || !$authMatch['compatible']) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderRealms([
                    'realm' => lang(
                        'Installer.authSchemaSelectedIncompatible',
                    ),
                ], $input),
            );
        }

        $connections = [
            'characters' => [
                'label' => (string) lang('Installer.charactersDatabase'),
                'configuration' => $this->realmDatabaseConnection($input, 'char'),
            ],
            'world' => [
                'label' => (string) lang('Installer.worldDatabase'),
                'configuration' => $this->realmDatabaseConnection($input, 'world'),
            ],
        ];
        foreach ($connections as $connection) {
            $configuration = $connection['configuration'];
            $result = $this->connectionTester->test($configuration);
            if (!$result->connected) {
                return $this->response->setStatusCode(422)->setBody($this->renderRealms([
                    'realm' => $this->connectionFailureMessage(
                        $connection['label'],
                        $configuration['database'],
                        $result->failure,
                    ),
                ], $input));
            }
        }

        $schemaDiagnostics = service('realmSchemaDiagnostic')->inspectConfiguration(
            EmulatorRegistry::for($input['emulator']),
            $connections['characters']['configuration'],
            $connections['world']['configuration'],
        );

        $consoleProbeFailed = false;
        $consoleValues = [$input['console_username'], $input['console_password'], $input['console_port']];
        if (array_filter($consoleValues, static fn (string $value): bool => $value !== '') !== []) {
            if (count(array_filter($consoleValues, static fn (string $value): bool => $value !== '')) !== 3) {
                return $this->response->setStatusCode(422)->setBody($this->renderRealms([
                    'console' => lang('Installer.consoleConfigurationIncomplete'),
                ], $input));
            }

            try {
                service('realmConsoleTransport')->probe(
                    EmulatorRegistry::for($input['emulator'])->console,
                    $input['hostname'],
                    (int) $input['console_port'],
                    $input['console_username'],
                    $input['console_password'],
                );
            } catch (Throwable $exception) {
                log_message('warning', 'Installer realm console probe failed without blocking realm setup: {type}', [
                    'type' => get_debug_type($exception),
                ]);
                $consoleProbeFailed = true;
            }
        }

        try {
            $this->realmRepository()->add($input);
        } catch (Throwable $exception) {
            log_message('error', 'Installer realm persistence failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setBody($this->renderRealms([
                'realm' => lang('Installer.realmSaveFailed'),
            ], $input));
        }

        if ($consoleProbeFailed) {
            service('session')->setFlashdata(
                'installer_console_warning',
                lang('Installer.consoleConnectionFailed'),
            );
        }
        service('session')->setFlashdata(
            'installer_schema_diagnostics',
            ['issues' => $schemaDiagnostics],
        );

        return $this->response->redirect(site_url('install/realms'));
    }

    public function settings(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if (!$this->hasRealm()) {
            return $this->response->redirect(site_url('install/realms'));
        }

        return $this->renderSettings([], $this->recallInput('settings'));
    }

    public function saveSettings(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if (!$this->hasRealm()) {
            return $this->response->redirect(site_url('install/realms'));
        }

        $input = [];
        foreach (['title', 'description', 'max_expansion'] as $field) {
            $value = $this->request->getPost($field);
            $input[$field] = is_string($value) ? trim($value) : '';
        }
        $this->rememberInput('settings', $input);
        if (!$this->validateData($input, [
            'title' => 'required|max_length[120]',
            'description' => 'permit_empty|max_length[1000]',
            'max_expansion' => 'required|in_list[' . implode(',', range(0, 11)) . ']',
        ], [
            'max_expansion' => [
                'required' => lang('Installer.accountExpansionRequired'),
                'in_list' => lang('Installer.accountExpansionRequired'),
            ],
        ])) {
            return $this->response->setStatusCode(422)->setBody($this->renderSettings($this->validator->getErrors(), $input));
        }

        try {
            $this->fusionConfigurationWriter()->write(
                $input['title'],
                $input['description'],
                config(\Config\App::class)->baseURL,
                (int) $input['max_expansion'],
            );
        } catch (RuntimeException $exception) {
            log_message('error', 'Installer site configuration write failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderSettings(['settings' => lang('Installer.settingsSaveFailed')], $input));
        }

        return $this->response->redirect(site_url('install/owner'));
    }

    public function owner(): string
    {
        $this->guardNotInstalled();

        $recalled = $this->recallInput('owner');

        return $this->renderOwner([], is_string($recalled['username'] ?? null) ? $recalled['username'] : '');
    }

    public function saveOwner(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        if (!$this->hasRealm() || !is_file(APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php')) {
            return $this->response->setStatusCode(409)->setBody($this->renderOwner(['owner' => lang('Installer.settingsBeforeOwner')]));
        }

        $input = [
            'username' => trim((string) $this->request->getPost('username')),
            'admin_pin' => (string) $this->request->getPost('admin_pin'),
            'admin_pin_confirm' => (string) $this->request->getPost('admin_pin_confirm'),
        ];
        $adminSecurity = config(AdminSecurity::class);
        $this->rememberInput('owner', ['username' => $input['username']]);
        if (!$this->validateData($input, [
            'username' => 'required|alpha_numeric|min_length[4]|max_length[32]',
            'admin_pin' => $adminSecurity->credentialRules(),
            'admin_pin_confirm' => 'required|matches[admin_pin]',
        ], [
            'admin_pin' => [
                'required' => (string) lang('Installer.adminPinInvalid'),
                'min_length' => (string) lang('Installer.adminPinInvalid'),
                'max_length' => (string) lang('Installer.adminPinInvalid'),
            ],
            'admin_pin_confirm' => [
                'required' => (string) lang('Installer.adminPinMismatch'),
                'matches' => (string) lang('Installer.adminPinMismatch'),
            ],
        ])) {
            return $this->response->setStatusCode(422)->setBody($this->renderOwner($this->validator->getErrors(), $input['username']));
        }

        $accountId = $this->ownerBootstrapper()->findAccountId($input['username']);
        if ($accountId === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderOwner(['owner' => lang('Installer.accountNotFound')], $input['username']));
        }

        try {
            $this->ownerBootstrapper()->ensureCmsProfile($accountId, $input['username']);
            $this->ownerConfigurationWriter()->write($accountId, $input['username']);
            service('adminPinService')->configureFor($accountId, $input['admin_pin']);
        } catch (RuntimeException $exception) {
            log_message('error', 'Installer owner bootstrap failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderOwner(['owner' => lang('Installer.ownerConfigurationFailed')], $input['username']));
        }

        return $this->response->redirect(site_url('install/finish'));
    }

    public function finish(): string
    {
        $this->guardNotInstalled();

        return $this->renderFinish();
    }

    public function completeInstallation(): ResponseInterface|string
    {
        $this->guardNotInstalled();
        $input = ['confirm' => $this->request->getPost('confirm')];
        if (!$this->validateData($input, ['confirm' => 'required|in_list[finish]'])) {
            return $this->response->setStatusCode(422)->setBody($this->renderFinish($this->validator->getErrors()));
        }
        if (!$this->hasRealm() || !is_file(APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php')) {
            return $this->response->setStatusCode(409)->setBody($this->renderFinish(['finish' => lang('Installer.finishPrerequisitesMissing')]));
        }

        $ownerId = config(\Config\Owner::class)->accountId;
        if ($ownerId <= 0) {
            return $this->response->setStatusCode(409)->setBody($this->renderFinish(['finish' => lang('Installer.ownerRequired')]));
        }

        try {
            $this->installationFinalizer()->finalize($ownerId);
        } catch (Throwable $exception) {
            log_message('error', 'Installer finalization failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderFinish(['finish' => lang('Installer.finalizationFailed')]));
        }

        $this->forgetInput();

        return $this->response->redirect(site_url('/'));
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [];
        foreach (['cms', 'account'] as $group) {
            foreach (['hostname', 'username', 'password', 'database', 'port'] as $field) {
                $value = (string) $this->request->getPost($group . '_' . $field);
                $input[$group . '_' . $field] = $field === 'password' ? $value : trim($value);
            }
        }

        return $input;
    }

    /** @return array<string, string> */
    private function rules(): array
    {
        $rules = [];
        foreach (['cms', 'account'] as $group) {
            $rules[$group . '_hostname'] = 'required|max_length[253]|networkHostname';
            $rules[$group . '_username'] = 'required|max_length[128]';
            $rules[$group . '_password'] = 'permit_empty|max_length[255]';
            $rules[$group . '_database'] = 'required|alpha_numeric_punct|max_length[128]';
            $rules[$group . '_port'] = 'required|integer|greater_than[0]|less_than_equal_to[65535]';
        }

        return $rules;
    }

    /** @param array<string, string> $input
     *  @return array<string, mixed>
     */
    private function connection(array $input, string $group): array
    {
        return [
            'hostname' => $input[$group . '_hostname'],
            'username' => $input[$group . '_username'],
            'password' => $input[$group . '_password'],
            'database' => $input[$group . '_database'],
            'port' => (int) $input[$group . '_port'],
        ];
    }

    /** @param array<string, string> $input
     *  @return array<string, mixed>
     */
    private function realmDatabaseConnection(array $input, string $database): array
    {
        return [
            'hostname' => $input[$database . '_hostname'],
            'username' => $input[$database . '_username'],
            'password' => $input[$database . '_password'],
            'database' => $input[$database . '_database'],
            'port' => (int) $input[$database . '_port'],
        ];
    }

    private function connectionFailureMessage(
        string $label,
        string $database,
        ?DatabaseConnectionFailure $failure,
    ): string {
        $key = match ($failure) {
            DatabaseConnectionFailure::CredentialsRejected => 'connectionCredentialsRejected',
            DatabaseConnectionFailure::DatabaseMissing => 'connectionDatabaseMissing',
            DatabaseConnectionFailure::DatabaseAccessDenied => 'connectionDatabaseAccessDenied',
            DatabaseConnectionFailure::HostNotFound => 'connectionHostNotFound',
            DatabaseConnectionFailure::ServerUnavailable => 'connectionServerUnavailable',
            DatabaseConnectionFailure::ConnectionLimitReached => 'connectionLimitReached',
            default => 'connectionUnknown',
        };

        return sprintf((string) lang('Installer.' . $key), $label, $database);
    }

    /** @param array<string, string> $errors
     *  @param array<string, string> $input
     */
    private function renderDatabase(array $errors = [], array $input = []): string
    {
        return $this->renderInstaller('database.tpl', 2, (string) lang('Installer.databaseTitle'), [
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'connections' => [
                'cms' => [
                    'label' => lang('Installer.cms'),
                    'hostname' => $input['cms_hostname'] ?? '',
                    'port' => $input['cms_port'] ?? '3306',
                    'username' => $input['cms_username'] ?? '',
                    'password' => $input['cms_password'] ?? '',
                    'database' => $input['cms_database'] ?? '',
                ],
                'account' => [
                    'label' => lang('Installer.authentication'),
                    'hostname' => $input['account_hostname'] ?? '',
                    'port' => $input['account_port'] ?? '3306',
                    'username' => $input['account_username'] ?? '',
                    'password' => $input['account_password'] ?? '',
                    'database' => $input['account_database'] ?? '',
                ],
            ],
            'databaseUrl' => site_url('install/database'),
            'upgradeUrl' => site_url('install/upgrade'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @return array<string, string> */
    private function realmInput(): array
    {
        $input = [];
        $fields = [
            'realm_name',
            'hostname',
            'char_hostname',
            'char_username',
            'char_password',
            'char_port',
            'char_database',
            'world_hostname',
            'world_username',
            'world_password',
            'world_port',
            'world_database',
            'cap',
            'expansion',
            'console_username',
            'console_password',
            'console_port',
            'emulator',
            'realm_port',
        ];
        foreach ($fields as $field) {
            $value = (string) $this->request->getPost($field);
            $input[$field] = in_array($field, ['char_password', 'world_password', 'console_password'], true)
                ? $value
                : trim($value);
        }

        return $input;
    }

    /** @return array<string, string> */
    private function realmRules(): array
    {
        return [
            'realm_name' => 'required|max_length[255]',
            'hostname' => 'required|max_length[253]|networkHostname',
            'char_hostname' => 'required|max_length[253]|networkHostname',
            'char_username' => 'required|max_length[128]',
            'char_password' => 'permit_empty|max_length[255]',
            'char_port' => 'required|integer|greater_than[0]|less_than_equal_to[65535]',
            'char_database' => 'required|alpha_numeric_punct|max_length[128]',
            'world_hostname' => 'required|max_length[253]|networkHostname',
            'world_username' => 'required|max_length[128]',
            'world_password' => 'permit_empty|max_length[255]',
            'world_port' => 'required|integer|greater_than[0]|less_than_equal_to[65535]',
            'world_database' => 'required|alpha_numeric_punct|max_length[128]',
            'cap' => 'required|integer|greater_than[0]|less_than_equal_to[10000]',
            'expansion' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[11]',
            'console_username' => 'permit_empty|max_length[128]',
            'console_password' => 'permit_empty|max_length[255]',
            'console_port' => 'permit_empty|integer|greater_than[0]|less_than_equal_to[65535]',
            'emulator' => 'required|in_list[' . implode(',', EmulatorRegistry::slugs()) . ']',
            'realm_port' => 'required|integer|greater_than[0]|less_than_equal_to[65535]',
        ];
    }

    /** @param array<string, string> $errors
     *  @param array<string, string> $input
     */
    private function renderRealms(array $errors = [], array $input = []): string
    {
        $repository = $this->realmRepository();
        $available = $repository->isAvailable();
        $expansions = lang('WowExpansions.names');
        $expansions = is_array($expansions) ? $expansions : [];
        $realms = $available ? array_map(static fn (array $realm): array => $realm + [
            'expansionName' => is_string($expansions[$realm['expansion']] ?? null)
                ? $expansions[$realm['expansion']]
                : (string) $realm['expansion'],
        ], $repository->all()) : [];
        $warning = (string) service('session')->getFlashdata('installer_console_warning');
        $diagnostic = service('session')->getFlashdata('installer_schema_diagnostics');
        $diagnosticRan = is_array($diagnostic)
            && is_array($diagnostic['issues'] ?? null);
        $diagnosticMessages = $diagnosticRan
            ? $this->schemaDiagnosticMessages($diagnostic['issues'], 'Installer')
            : [];
        $input = array_replace([
            'realm_name' => '', 'hostname' => '',
            'char_hostname' => '', 'char_username' => '', 'char_password' => '', 'char_port' => '3306',
            'char_database' => '',
            'world_hostname' => '', 'world_username' => '', 'world_password' => '', 'world_port' => '3306',
            'world_database' => '', 'cap' => '100', 'expansion' => '2', 'console_username' => '',
            'console_password' => '', 'console_port' => '', 'emulator' => '', 'realm_port' => '8085',
        ], $input);

        return $this->renderInstaller('realms.tpl', 4, (string) lang('Installer.realmsTitle'), [
            'available' => $available,
            'realms' => $realms,
            'hasRealms' => $realms !== [],
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'warning' => $warning,
            'hasWarning' => $warning !== '',
            'diagnosticRan' => $diagnosticRan,
            'diagnosticMessages' => $diagnosticMessages,
            'hasDiagnosticIssues' => $diagnosticMessages !== [],
            'input' => $input,
            'realmUrl' => site_url('install/realms'),
            'authSchemaDetectionUrl' => site_url(
                'install/realms/detect-emulator',
            ),
            'settingsUrl' => site_url('install/settings'),
            'emulators' => EmulatorRegistry::labels(),
            'expansions' => $expansions,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * @param list<array{database: string, kind: string, subject: string, detail: string}> $issues
     * @return list<string>
     */
    private function schemaDiagnosticMessages(array $issues, string $languageFile): array
    {
        $messages = [];
        foreach ($issues as $issue) {
            if (!is_array($issue)) {
                continue;
            }
            $database = $issue['database'] === 'world'
                ? (string) lang($languageFile . '.worldDatabase')
                : (string) lang($languageFile . '.charactersDatabase');
            $subject = (string) ($issue['subject'] ?? '');
            $detail = (string) ($issue['detail'] ?? '');
            $messages[] = match ($issue['kind'] ?? '') {
                'table' => sprintf(
                    (string) lang($languageFile . '.schemaMissingTable'),
                    $database,
                    $subject,
                ),
                'column' => sprintf(
                    (string) lang($languageFile . '.schemaMissingColumn'),
                    $database,
                    $subject,
                ),
                'query' => sprintf(
                    (string) lang($languageFile . '.schemaQueryFailed'),
                    $database,
                    $subject,
                    $detail,
                ),
                default => sprintf(
                    (string) lang($languageFile . '.schemaDatabaseUnavailable'),
                    $database,
                ),
            };
        }

        return $messages;
    }

    /** @param array<string, string> $errors */
    private function renderSchema(array $errors = []): string
    {
        return $this->renderInstaller('schema.tpl', 3, (string) lang('Installer.schemaTitle'), [
            'canInitialize' => $this->schemaInstaller()->canInitialize(),
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'schemaUrl' => site_url('install/schema'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @param array<string, string> $errors */
    private function renderOwner(array $errors = [], string $username = ''): string
    {
        return $this->renderInstaller('owner.tpl', 6, (string) lang('Installer.ownerTitle'), [
            'hasRealm' => $this->hasRealm(),
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'username' => $username,
            'adminPinMinimumLength' => config(AdminSecurity::class)
                ->minimumPinLength,
            'adminPinMaximumLength' => config(AdminSecurity::class)
                ->maximumPinLength,
            'ownerUrl' => site_url('install/owner'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @param array<string, string> $errors
     *  @param array<string, string> $input
     */
    private function renderSettings(array $errors = [], array $input = []): string
    {
        $upgrade = $this->hasActivatedUpgrade();
        $input = array_replace([
            'title' => 'FusionGEN',
            'description' => '',
            'max_expansion' => $upgrade ? '' : $this->suggestedAccountExpansion(),
        ], $input);
        $names = lang('WowExpansions.names');
        $options = [];
        foreach (range(0, 11) as $expansion) {
            $options[] = [
                'value' => (string) $expansion,
                'name' => is_string($names[$expansion] ?? null) ? $names[$expansion] : (string) $expansion,
                'selected' => (string) $expansion === $input['max_expansion'],
            ];
        }

        return $this->renderInstaller('settings.tpl', 5, (string) lang('Installer.settingsTitle'), [
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'input' => $input,
            'settingsUrl' => site_url('install/settings'),
            'isV2Upgrade' => $upgrade,
            'accountExpansions' => $options,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function hasActivatedUpgrade(): bool
    {
        $id = session()->get('installer_upgrade_job');
        if (!is_string($id) || $id === '') {
            return false;
        }

        try {
            return $this->upgradeJobs()->report($id)['phase'] === 'activated';
        } catch (RuntimeException) {
            return false;
        }
    }

    private function suggestedAccountExpansion(): string
    {
        $realms = $this->realmRepository()->all();
        $authRealmId = config(\Config\Authentication::class)->realmId;
        $expansion = $realms[0]['expansion'] ?? null;
        foreach ($realms as $realm) {
            if ($realm['id'] === $authRealmId) {
                $expansion = $realm['expansion'];
                break;
            }
        }

        return is_int($expansion) && $expansion >= 0 && $expansion <= 11 ? (string) $expansion : '';
    }

    /** @param array<string, string> $errors */
    private function renderFinish(array $errors = []): string
    {
        $ready = $this->hasRealm()
            && is_file(APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php')
            && config(\Config\Owner::class)->accountId > 0;

        return $this->renderInstaller('finish.tpl', 7, (string) lang('Installer.finishTitle'), [
            'message' => $ready
                ? lang('Installer.finishReadyMessage')
                : lang('Installer.finishNotReadyMessage'),
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'ready' => $ready,
            'finishUrl' => site_url('install/finish'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function renderInstaller(
        string $template,
        int $currentStep,
        string $pageTitle,
        array $data,
    ): string {
        return $this->renderer->render(
            APPPATH . 'Views',
            'install/' . $template,
            array_merge($this->layoutData($currentStep, $pageTitle), $data),
        );
    }

    /** @return array<string, mixed> */
    private function layoutData(int $currentStep, string $pageTitle): array
    {
        return [
            'pageTitle' => $pageTitle,
            'currentStep' => $currentStep,
            'stepCount' => 7,
            'stepCounter' => sprintf(
                (string) lang('Installer.stepCounter'),
                $currentStep,
                7,
            ),
            'locale' => $this->request->getLocale(),
            'bootstrapCssUrl' => base_url(
                'assets/vendor/bootstrap/5.3.8/css/bootstrap.min.css',
            ),
            'bootstrapJsUrl' => base_url(
                'assets/vendor/bootstrap/5.3.8/js/bootstrap.bundle.min.js',
            ),
            'installerCssUrl' => base_url('assets/installer/installer.css'),
            'installerJsUrl' => base_url('assets/installer/installer.js'),
            'languageUrl' => current_url(),
            'languages' => array_map(
                fn (string $code): array => [
                    'code' => $code,
                    'label' => lang('Installer.language_' . $code),
                    'selected' => $code === $this->request->getLocale(),
                ],
                config(\Config\App::class)->supportedLocales,
            ),
            'steps' => [
                ['number' => 1, 'label' => lang('Installer.stepChecks')],
                ['number' => 2, 'label' => lang('Installer.stepDatabases')],
                ['number' => 3, 'label' => lang('Installer.stepSchema')],
                ['number' => 4, 'label' => lang('Installer.stepRealms')],
                ['number' => 5, 'label' => lang('Installer.stepSettings')],
                ['number' => 6, 'label' => lang('Installer.stepOwner')],
                ['number' => 7, 'label' => lang('Installer.stepFinish')],
            ],
        ];
    }

    private function guardNotInstalled(): void
    {
        if ($this->state->isInstalled()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function realmRepository(): InstallerRealmRepository
    {
        return $this->realms ??= service('installerRealmRepository');
    }

    private function schemaInstaller(): CmsSchemaInstaller
    {
        return $this->schema ??= service('installerSchemaInstaller');
    }

    private function ownerBootstrapper(): OwnerBootstrapper
    {
        return $this->owner ??= service('installerOwnerBootstrapper');
    }

    private function ownerConfigurationWriter(): OwnerConfigurationWriter
    {
        return $this->ownerWriter ??= service('installerOwnerConfigurationWriter');
    }

    private function fusionConfigurationWriter(): FusionConfigurationWriter
    {
        return $this->siteWriter ??= service('installerFusionConfigurationWriter');
    }

    private function installationFinalizer(): InstallationFinalizer
    {
        return $this->finalizer ??= service('installationFinalizer');
    }

    /** @param array<string, mixed> $payload */
    private function authenticationSchemaResponse(
        int $status,
        array $payload,
    ): ResponseInterface {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON($payload + ['csrfHash' => csrf_hash()]);
    }

    private function hasRealm(): bool
    {
        $repository = $this->realmRepository();

        return $repository->isAvailable() && $repository->all() !== [];
    }

    /**
     * Keeps previously typed installer values available across page loads
     * (e.g. after fixing a failed connection) until the installation
     * finishes. Passwords remain only in the short-lived server-side installer
     * session and are removed together with all installer input on completion.
     *
     * @param array<string, string> $input
     */
    private function rememberInput(string $step, array $input): void
    {
        $stored = (array) (session()->get('installer_input') ?? []);
        $stored[$step] = $input;
        session()->set('installer_input', $stored);
    }

    /** @return array<string, string> */
    private function recallInput(string $step): array
    {
        $stored = (array) (session()->get('installer_input') ?? []);

        return is_array($stored[$step] ?? null) ? $stored[$step] : [];
    }

    private function forgetInput(): void
    {
        session()->remove(['installer_input', 'installer_upgrade_job']);
    }

}
