<?php

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\AdminSecurity;
use Config\Database;
use Config\Owner;
use FusionGen\Administration\AdminPinRateLimiter;
use FusionGen\Administration\AdminPinService;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\Totp\EmulatorTotpSecrets;
use FusionGen\Authentication\Totp\Totp;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\Principal;
use Modules\Admin\Infrastructure\AdminAccountRepository;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

/** Core-aware account search and safe profile editing. */
final class AccountAdminController extends Controller
{
    private AdminAccountRepository $accounts;
    private AdminPageRenderer $renderer;
    private AdminPinService $pins;
    private AdminPinRateLimiter $pinLimiter;
    private CredentialVerifier $credentials;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private EmulatorTotpSecrets $totpSecrets;
    private Totp $totp;
    private AdminSecurity $adminSecurity;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->accounts = new AdminAccountRepository(
            db_connect(),
            Database::connect('account'),
            service('realmRegistry'),
        );
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->pins = service('adminPinService');
        $this->pinLimiter = service('adminPinRateLimiter');
        $this->credentials = service('credentialVerifier');
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->totpSecrets = module_service('auth', 'totpSecrets');
        $this->totp = new Totp();
        $this->adminSecurity = config(AdminSecurity::class);
    }

    public function index(): ResponseInterface|string
    {
        $input = [
            'search' => trim((string) $this->request->getGet('search')),
            'page' => max(1, (int) $this->request->getGet('page')),
        ];
        if (!$this->validateData($input, [
            'search' => 'permit_empty|max_length[120]',
            'page' => 'required|integer|greater_than[0]|less_than_equal_to[10000]',
        ])) {
            return $this->response->setStatusCode(422)->setBody(
                $this->render($input, $this->validator->getErrors()),
            );
        }

        return $this->render($input);
    }

    public function table(): ResponseInterface
    {
        $input = [
            'search' => trim((string) $this->request->getGet('search')),
            'page' => max(1, (int) $this->request->getGet('page')),
        ];
        if (!$this->validateData($input, [
            'search' => 'permit_empty|max_length[120]',
            'page' => 'required|integer|greater_than[0]|less_than_equal_to[10000]',
        ])) {
            return $this->response
                ->setStatusCode(422)
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($this->renderTable([], $input, $this->validator->getErrors()));
        }
        try {
            $rows = $this->accounts->search(
                $input['search'],
                ($input['page'] - 1) * 50,
                50,
            );
        } catch (Throwable $exception) {
            log_message('error', 'Account administration search failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response
                ->setStatusCode(503)
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($this->renderTable([], $input, [
                    'account' => $this->text('accountDatabaseUnavailable'),
                ]));
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($this->renderTable($rows, $input));
    }

    public function update(int $id): ResponseInterface|string
    {
        if (!$this->canManageAccount($id)) {
            return $this->response->setStatusCode(404);
        }

        $input = [
            'email' => trim((string) $this->request->getPost('email')),
            'expansion' => trim((string) $this->request->getPost('expansion')),
            'nickname' => trim((string) $this->request->getPost('nickname')),
            'language' => trim((string) $this->request->getPost('language')),
            'vp' => trim((string) $this->request->getPost('vp')),
            'dp' => trim((string) $this->request->getPost('dp')),
        ];
        if (!$this->validateData($input, [
            'email' => 'required|valid_email|max_length[254]',
            'expansion' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[11]',
            'nickname' => 'required|max_length[32]',
            'language' => 'required|in_list[en,fr,es,ro,de,english,french,spanish,romanian,german]',
            'vp' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[2147483647]',
            'dp' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[2147483647]',
        ])) {
            return $this->response->setStatusCode(422)->setBody(
                $this->render(
                    ['search' => (string) $id, 'page' => 1],
                    $this->validator->getErrors(),
                ),
            );
        }
        try {
            $this->accounts->update($id, [
                'email' => $input['email'],
                'expansion' => (int) $input['expansion'],
                'nickname' => $input['nickname'],
                'language' => $input['language'],
                'vp' => (int) $input['vp'],
                'dp' => (int) $input['dp'],
            ]);
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Account administration update failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->response->setStatusCode(500)->setBody($this->render(
                ['search' => (string) $id, 'page' => 1],
                ['account' => $this->text('operationFailed')],
            ));
        }
        service('session')->setFlashdata('admin_account_message', $this->text('saved'));

        return $this->response->redirect(site_url('admin/accounts?search=' . $id));
    }

    public function security(int $id): ResponseInterface|string
    {
        $account = $this->account($id);
        if (
            $account === null
            || !$this->canManageAccount($id)
            || !in_array($id, $this->pins->configuredAccountIds([$id]), true)
        ) {
            return $this->response->setStatusCode(404);
        }

        return $this->renderSecurity($account);
    }

    public function resetPin(int $id): ResponseInterface|string
    {
        $actor = service('identity')->current();
        $account = $this->account($id);
        if (
            $actor === null
            || $account === null
            || $actor->accountId === $id
            || !in_array($id, $this->pins->configuredAccountIds([$id]), true)
        ) {
            return $this->response->setStatusCode(404);
        }
        $ownerId = config(Owner::class)->accountId;
        if ($id === $ownerId && $actor->accountId !== $ownerId) {
            return $this->response->setStatusCode(404);
        }
        $input = [
            'current_password' => (string) $this->request->getPost('current_password'),
            'admin_pin' => trim((string) $this->request->getPost('admin_pin')),
            'confirm' => trim((string) $this->request->getPost('confirm')),
            'code' => trim((string) $this->request->getPost('code')),
        ];
        if (!$this->validateData($input, [
            'current_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength() . ']',
            'admin_pin' => 'required|regex_match[/^[0-9]{'
                . $this->adminSecurity->minimumPinLength . ','
                . $this->adminSecurity->maximumPinLength . '}$/D]',
            'confirm' => 'required|in_list[reset]',
            'code' => 'permit_empty|regex_match[/^[0-9]{6}$/D]',
        ])) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderSecurity($account, $this->validator->getErrors()),
            );
        }
        $realmId = $this->pins->realmId();
        $ip = $this->request->getIPAddress();
        $blocked = $this->pinLimiter->secondsBlocked($realmId, $actor->accountId, $ip);
        if ($blocked > 0) {
            $this->response->setHeader('Retry-After', (string) $blocked);

            return $this->response->setStatusCode(429)->setBody(
                $this->renderSecurity($account, [
                    'security' => $this->text('adminPinTooManyAttempts'),
                ]),
            );
        }
        $verified = $this->credentials->verify(
            $actor->username,
            $input['current_password'],
        );
        $totpValid = true;
        try {
            $secret = $this->totpSecrets->supported()
                ? $this->totpSecrets->secret($actor->accountId)
                : null;
            if ($secret !== null) {
                $totpValid = $this->totp->verify($secret, $input['code']);
            }
        } catch (\RuntimeException) {
            $totpValid = false;
        }
        if (
            $verified === null
            || $verified->accountId !== $actor->accountId
            || !$totpValid
            || !$this->pins->verifyAndUnlock($actor, $input['admin_pin'])
        ) {
            $this->pinLimiter->recordFailure($realmId, $actor->accountId, $ip);
            if (
                $this->pinLimiter->secondsBlocked(
                    $realmId,
                    $actor->accountId,
                    $ip,
                ) > 0
            ) {
                $this->notifySecurityEvent(
                    'fusiongen.account.suspiciousAdminPinAttempts',
                    $actor,
                    $ip,
                );
            }

            return $this->response->setStatusCode(422)->setBody(
                $this->renderSecurity($account, [
                    'security' => $this->text('adminPinVerificationFailed'),
                ]),
            );
        }
        if (!$this->pins->resetFor($id)) {
            return $this->response->setStatusCode(503)->setBody(
                $this->renderSecurity($account, [
                    'security' => $this->text('operationFailed'),
                ]),
            );
        }
        $this->pinLimiter->clear($realmId, $actor->accountId, $ip);
        service('accountActivityLogger')->record(
            $id,
            AccountActivityEvent::AdminPinReset,
            $ip,
        );
        $targetUsername = (string) ($account['username'] ?? '');
        if ($targetUsername !== '') {
            $this->notifySecurityEvent(
                'fusiongen.account.adminPinResetByAdministrator',
                $targetUsername,
                $ip,
            );
        }
        service('cmsAuditLogger')->record(
            'admin',
            'security',
            'admin_pin_reset',
            'An administrator invalidated another account ACP PIN.',
            ['target_account_id' => $id],
            userId: $actor->accountId,
            ip: $ip,
        );
        service('session')->setFlashdata(
            'admin_account_message',
            $this->text('adminPinResetComplete'),
        );

        return $this->response->redirect(site_url('admin/accounts?search=' . $id));
    }

    private function notifySecurityEvent(
        string $eventName,
        Principal|string $target,
        string $ipAddress,
    ): void {
        try {
            Events::trigger(
                $eventName,
                $target,
                $ipAddress,
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'ACP security notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }

    /**
     * @param array{search: string, page: int} $input
     * @param array<string, string> $errors
     */
    private function render(array $input, array $errors = []): string
    {
        $message = (string) service('session')->getFlashdata('admin_account_message');

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'account_index.tpl', [
            'search' => $input['search'],
            'searchUrl' => site_url('admin/accounts'),
            'tableUrl' => site_url('admin/accounts/table'),
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'canResetPins' => service('authorization')->isGranted(
                new Permission('admin', 'reset_admin_pins'),
            ),
            'text' => $this->texts(),
        ], title: $this->text('accountsTitle'), locale: $this->request->getLocale());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array{search: string, page: int} $input
     * @param array<string, string> $errors
     */
    private function renderTable(array $rows, array $input, array $errors = []): string
    {
        $configuredPinAccounts = $this->pins->configuredAccountIds(array_map(
            static fn (array $row): int => (int) $row['id'],
            $rows,
        ));
        foreach ($rows as &$row) {
            $row['canManage'] = $this->canManageAccount((int) $row['id']);
            $row['updateUrl'] = site_url('admin/accounts/' . (int) $row['id']);
            $row['securityUrl'] = site_url(
                'admin/accounts/' . (int) $row['id'] . '/security',
            );
            $row['hasAdminPin'] = in_array(
                (int) $row['id'],
                $configuredPinAccounts,
                true,
            );
        }
        unset($row);
        $query = ['search' => $input['search']];

        return service('smartyRenderer')->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'Partials/account_table.tpl',
            [
                'accounts' => $rows,
                'previousUrl' => $input['page'] > 1
                    ? site_url('admin/accounts') . '?' . http_build_query(
                        $query + ['page' => $input['page'] - 1],
                    )
                    : '',
                'nextUrl' => site_url('admin/accounts') . '?' . http_build_query(
                    $query + ['page' => $input['page'] + 1],
                ),
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'canResetPins' => service('authorization')->isGranted(
                    new Permission('admin', 'reset_admin_pins'),
                ),
                'text' => $this->texts(),
            ],
            false,
        );
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'accountsHeading',
            'search',
            'accountId',
            'username',
            'email',
            'expansion',
            'nickname',
            'language',
            'votePoints',
            'donationPoints',
            'save',
            'previous',
            'next',
            'noEntries',
            'adminPinSecurity',
        ];

        return array_combine($keys, array_map(fn (string $key): string => $this->text($key), $keys));
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    /** @return array<string, mixed>|null */
    private function account(int $id): ?array
    {
        foreach ($this->accounts->search((string) $id, 0, 5) as $account) {
            if ((int) ($account['id'] ?? 0) === $id) {
                return $account;
            }
        }

        return null;
    }

    private function canManageAccount(int $accountId): bool
    {
        $actor = service('identity')->current();
        if ($actor === null) {
            return false;
        }

        $ownerId = config(Owner::class)->accountId;

        return $ownerId <= 0
            || $accountId !== $ownerId
            || $actor->accountId === $ownerId;
    }

    /** @param array<string, mixed> $account
     *  @param array<string, string> $errors
     */
    private function renderSecurity(array $account, array $errors = []): string
    {
        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'account_security.tpl',
            [
                'account' => $account,
                'isSelf' => (int) $account['id']
                    === (service('identity')->current()?->accountId ?? 0),
                'resetUrl' => site_url(
                    'admin/accounts/' . (int) $account['id']
                        . '/security/reset-pin',
                ),
                'backUrl' => site_url(
                    'admin/accounts?search=' . (int) $account['id'],
                ),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'passwordMaximumLength' => $this->passwordPolicy
                    ->maximumLength(),
                'adminPinMinimumLength' => $this->adminSecurity
                    ->minimumPinLength,
                'adminPinMaximumLength' => $this->adminSecurity
                    ->maximumPinLength,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'text' => [
                    'heading' => $this->text('adminPinSecurity'),
                    'description' => $this->text('adminPinResetDescription'),
                    'self' => $this->text('adminPinResetSelf'),
                    'currentPassword' => $this->text('currentPassword'),
                    'adminPin' => $this->text('adminPin'),
                    'totpCode' => $this->text('totpCode'),
                    'reset' => $this->text('adminPinReset'),
                    'back' => $this->text('back'),
                ],
            ],
            $this->text('adminPinSecurity'),
            $this->request->getLocale(),
        );
    }
}
