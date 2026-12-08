<?php

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Authentication;
use Config\Database;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmConfigurationRepository;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Realms\RealmSchemaDiagnostic;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/** Native CI4 administration for the existing multi-realm CMS configuration. */
final class RealmAdminController extends Controller
{
    private RealmConfigurationRepository $realms;
    private RealmRegistry $realmRegistry;
    private RealmConsoleClient $console;
    private RealmSchemaDiagnostic $schemaDiagnostic;
    private AdminPageRenderer $renderer;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->realms = new RealmConfigurationRepository(
            Database::connect(),
            service('realmCredentialCipher'),
            service('fusionDataCache'),
        );
        $this->realmRegistry = service('realmRegistry');
        $this->console = service('realmConsoleClient');
        $this->schemaDiagnostic = service('realmSchemaDiagnostic');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->renderIndex();
    }

    public function createForm(): string
    {
        return $this->renderForm($this->defaults(), site_url('admin/realms'), $this->text('createRealm'));
    }

    public function create(): ResponseInterface|string
    {
        $input = $this->input();
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $input,
                site_url('admin/realms'),
                $this->text('createRealm'),
                $this->validator->getErrors(),
            ));
        }

        try {
            $this->realms->create($input);
        } catch (RuntimeException $exception) {
            log_message('error', 'Realm creation failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderForm(
                $input,
                site_url('admin/realms'),
                $this->text('createRealm'),
                ['realm' => $this->text('realmSaveFailed')],
            ));
        }

        service('session')->setFlashdata('realm_message', $this->text('realmCreated'));

        return $this->response->redirect(site_url('admin/realms'));
    }

    public function edit(int $id): string
    {
        $realm = $this->realm($id);

        return $this->renderForm($realm, site_url('admin/realms/' . $id), $this->text('editRealm'));
    }

    public function update(int $id): ResponseInterface|string
    {
        $this->realm($id);
        $input = $this->input();
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $input,
                site_url('admin/realms/' . $id),
                $this->text('editRealm'),
                $this->validator->getErrors(),
            ));
        }

        try {
            $this->realms->update($id, $input);
        } catch (RuntimeException $exception) {
            log_message('error', 'Realm update failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderForm(
                $input,
                site_url('admin/realms/' . $id),
                $this->text('editRealm'),
                ['realm' => $this->text('realmSaveFailed')],
            ));
        }

        service('session')->setFlashdata('realm_message', $this->text('realmSaved'));

        return $this->response->redirect(site_url('admin/realms'));
    }

    public function delete(int $id): ResponseInterface
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm'), 'id' => (string) $id],
            ['confirm' => 'required|in_list[delete]', 'id' => 'required|is_natural_no_zero'],
        )) {
            return $this->response->setStatusCode(422);
        }
        $this->realm($id);
        $authenticationRealm = $this->realmRegistry->authenticationRealm(config(Authentication::class)->realmId);
        if ($authenticationRealm?->id === $id) {
            service('session')->setFlashdata('realm_message', $this->text('authenticationRealmCannotDelete'));

            return $this->response->redirect(site_url('admin/realms'));
        }

        try {
            $this->realms->delete($id);
            service('session')->setFlashdata('realm_message', $this->text('realmDeleted'));
        } catch (RuntimeException $exception) {
            log_message('error', 'Realm deletion failed: {message}', ['message' => $exception->getMessage()]);
            service('session')->setFlashdata('realm_message', $this->text('realmDeleteFailed'));
        }

        return $this->response->redirect(site_url('admin/realms'));
    }

    public function testConsole(int $id): ResponseInterface
    {
        if (!$this->validateData(['id' => (string) $id], ['id' => 'required|is_natural_no_zero'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->realm($id);
        $realm = $this->realmRegistry->find($id);
        if ($realm === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $session = service('session');
        $throttleKey = 'realm_console_probe_' . $id;
        if ((int) $session->get($throttleKey) > time() - 5) {
            $session->setFlashdata('realm_message', $this->text('consoleTestRateLimited'));

            return $this->response->redirect(site_url('admin/realms'));
        }
        $session->set($throttleKey, time());

        try {
            $this->console->probe($realm);
            $session->setFlashdata('realm_message', $this->text('consoleTestSucceeded'));
        } catch (Throwable $exception) {
            log_message('error', 'Realm console probe failed for realm {realm}: {message}', [
                'realm' => $id,
                'message' => $exception->getMessage(),
            ]);
            $session->setFlashdata('realm_message', $this->text('consoleTestFailed'));
        }

        return $this->response->redirect(site_url('admin/realms'));
    }

    public function diagnose(int $id): ResponseInterface
    {
        if (!$this->validateData(['id' => (string) $id], ['id' => 'required|is_natural_no_zero'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->realm($id);
        $realm = $this->realmRegistry->find($id);
        if ($realm === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $session = service('session');
        $throttleKey = 'realm_schema_diagnostic_' . $id;
        if ((int) $session->get($throttleKey) > time() - 5) {
            $session->setFlashdata('realm_message', $this->text('schemaDiagnosticRateLimited'));

            return $this->response->redirect(site_url('admin/realms'));
        }
        $session->set($throttleKey, time());

        try {
            $characters = service('realmCharacterDatabase')->connection($realm);
        } catch (Throwable) {
            $characters = null;
        }
        try {
            $world = service('realmWorldDatabase')->connection($realm);
        } catch (Throwable) {
            $world = null;
        }

        $issues = $this->schemaDiagnostic->inspect(
            EmulatorRegistry::for($realm->emulator),
            $characters,
            $world,
        );
        $session->setFlashdata('realm_schema_diagnostics', ['issues' => $issues]);

        return $this->response->redirect(site_url('admin/realms'));
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [];
        foreach (array_keys($this->defaults()) as $field) {
            $value = (string) $this->request->getPost($field);
            $input[$field] = in_array($field, ['char_password', 'world_password', 'console_password'], true)
                ? $value
                : trim($value);
        }

        return $input;
    }

    /** @return array<string, string> */
    private function defaults(): array
    {
        return [
            'realm_name' => '',
            'hostname' => '',
            'char_hostname' => '',
            'char_username' => '',
            'char_password' => '',
            'char_port' => '3306',
            'char_database' => '',
            'world_hostname' => '',
            'world_username' => '',
            'world_password' => '',
            'world_port' => '3306',
            'world_database' => '',
            'cap' => '100',
            'expansion' => '2',
            'console_username' => '',
            'console_password' => '',
            'console_port' => '',
            'emulator' => '',
            'realm_port' => '8085',
        ];
    }

    /** @return array<string, string> */
    private function rules(): array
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

    /** @param array<string, string> $errors */
    private function renderIndex(array $errors = []): string
    {
        $expansionNames = lang('WowExpansions.names');
        $expansionNames = is_array($expansionNames) ? $expansionNames : [];
        $realms = array_map(static fn (array $realm): array => $realm + [
            'expansionName' => is_string($expansionNames[$realm['expansion']] ?? null)
                ? $expansionNames[$realm['expansion']]
                : (string) $realm['expansion'],
            'editUrl' => site_url('admin/realms/' . $realm['id']),
            'deleteUrl' => site_url('admin/realms/' . $realm['id'] . '/delete'),
            'testUrl' => site_url('admin/realms/' . $realm['id'] . '/test-console'),
            'diagnoseUrl' => site_url('admin/realms/' . $realm['id'] . '/diagnose'),
        ], $this->realms->all());
        $message = (string) service('session')->getFlashdata('realm_message');
        $diagnostic = service('session')->getFlashdata('realm_schema_diagnostics');
        $diagnosticRan = is_array($diagnostic)
            && is_array($diagnostic['issues'] ?? null);
        $diagnosticMessages = $diagnosticRan
            ? $this->schemaDiagnosticMessages($diagnostic['issues'])
            : [];

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'realm_index.tpl', [
            'realms' => $realms,
            'hasRealms' => $realms !== [],
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'diagnosticRan' => $diagnosticRan,
            'diagnosticMessages' => $diagnosticMessages,
            'hasDiagnosticIssues' => $diagnosticMessages !== [],
            'createUrl' => site_url('admin/realms/create'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'locale' => $this->request->getLocale(),
        ], title: $this->text('realmTitle'), locale: $this->request->getLocale());
    }

    /**
     * @param list<array{database: string, kind: string, subject: string, detail: string}> $issues
     * @return list<string>
     */
    private function schemaDiagnosticMessages(array $issues): array
    {
        $messages = [];
        foreach ($issues as $issue) {
            if (!is_array($issue)) {
                continue;
            }
            $database = $issue['database'] === 'world'
                ? $this->text('worldDatabase')
                : $this->text('charactersDatabase');
            $subject = (string) ($issue['subject'] ?? '');
            $detail = (string) ($issue['detail'] ?? '');
            $messages[] = match ($issue['kind'] ?? '') {
                'table' => sprintf($this->text('schemaMissingTable'), $database, $subject),
                'column' => sprintf($this->text('schemaMissingColumn'), $database, $subject),
                'query' => sprintf($this->text('schemaQueryFailed'), $database, $subject, $detail),
                default => sprintf($this->text('schemaDatabaseUnavailable'), $database),
            };
        }

        return $messages;
    }

    /**
     * @param array<string, string> $input
     * @param array<string, string> $errors
     */
    private function renderForm(array $input, string $action, string $heading, array $errors = []): string
    {
        // Credentials are write-only: a failed submission must not echo them
        // back into the response, browser history or a captured page source.
        $input['char_password'] = '';
        $input['world_password'] = '';
        $input['console_password'] = '';
        $emulators = array_map(fn (string $slug): array => [
            'slug' => $slug,
            'label' => EmulatorRegistry::for($slug)->displayName,
            'selected' => $input['emulator'] === $slug,
        ], EmulatorRegistry::slugs());
        $expansions = $this->expansions((int) $input['expansion']);

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'realm_form.tpl', [
            'heading' => $heading,
            'input' => $input,
            'emulators' => $emulators,
            'expansions' => $expansions,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'action' => $action,
            'backUrl' => site_url('admin/realms'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'locale' => $this->request->getLocale(),
        ], title: $heading, locale: $this->request->getLocale());
    }

    /** @return array<string, string> */
    private function realm(int $id): array
    {
        $realm = $this->realms->find($id);
        if ($realm === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $realm + ['char_password' => '', 'world_password' => '', 'console_password' => ''];
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    /** @return list<array{id: int, name: string, selected: bool}> */
    private function expansions(int $selected): array
    {
        $names = lang('WowExpansions.names');
        if (!is_array($names)) {
            return [];
        }

        $expansions = [];
        foreach ($names as $id => $name) {
            if (is_int($id) && is_string($name)) {
                $expansions[] = ['id' => $id, 'name' => $name, 'selected' => $id === $selected];
            }
        }

        return $expansions;
    }
}
