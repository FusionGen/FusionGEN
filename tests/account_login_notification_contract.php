<?php

declare(strict_types=1);

use App\Filters\AccountDeviceSessionFilter;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use FusionGen\Authentication\AccountDeviceSessionState;
use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Authentication\AccountSessionVersionStore;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Tests\Support\InMemoryIdentitySession;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Filters/AccountDeviceSessionFilter.php';
require __DIR__ . '/Support/InMemoryIdentitySession.php';

function service(string $name): object
{
    return $GLOBALS['loginNoticeServices'][$name];
}

function module_service(string $module, string $name): object
{
    if ($module !== 'ucp' || $name !== 'securityNotifications') {
        throw new RuntimeException('Unexpected notification service');
    }

    return $GLOBALS['loginNoticeMail'];
}

$versions = new class implements AccountSessionVersionStore {
    public int $generation = 0;
    public function version(int $realmId, int $accountId): int { return $this->generation; }
    public function invalidate(int $realmId, int $accountId): bool { $this->generation++; return true; }
};
$guard = new AccountSessionGuard($versions, static fn (): int => 7);
$deviceSessions = new class {
    public AccountDeviceSessionState $state = AccountDeviceSessionState::Created;
    public function touch(int $realm, int $account, int $version): AccountDeviceSessionState { return $this->state; }
};
$GLOBALS['loginNoticeMail'] = new class {
    public array $accounts = [];
    public function newDevice(Principal $principal, string $ip, string $agent): void {
        $this->accounts[] = $principal->accountId;
    }
};
$blockedResponse = new class extends Response { public function __construct() {} };
$GLOBALS['loginNoticeServices'] = [
    'installationState' => new class { public function isInstalled(): bool { return true; } },
    'accountSessionGuard' => $guard,
    'accountDeviceSessions' => $deviceSessions,
    'accountActivityLogger' => new class { public function record(int $account, mixed $event, string $ip): void {} },
    'authenticationRequiredResponder' => new class ($blockedResponse) {
        public function __construct(private Response $response) {}
        public function respond(IncomingRequest $request): Response { return $this->response; }
    },
];
$request = new class extends IncomingRequest {
    public function __construct() {}
    public function getIPAddress(): string { return '192.0.2.10'; }
    public function getHeaderLine(string $name): string { return $name === 'User-Agent' ? 'Contract browser' : ''; }
};
$filter = new AccountDeviceSessionFilter();
$principal = new Principal(42, 'fixture', 'Fixture', 'en');
$session = new InMemoryIdentitySession();
$nextRequest = static function () use ($session, $guard): IdentityService {
    $identity = new IdentityService($session, static fn (): AccountSessionGuard => $guard);
    return $GLOBALS['loginNoticeServices']['identity'] = $identity;
};
$expect = static function (array $accounts): void {
    if ($GLOBALS['loginNoticeMail']->accounts !== $accounts) {
        throw new RuntimeException('Unexpected new-login notifications: ' . json_encode($GLOBALS['loginNoticeMail']->accounts));
    }
};

$identity = $nextRequest();
$filter->before($request);
$expect([]);
$identity->signIn($principal);
$deviceSessions->state = AccountDeviceSessionState::Active;
$filter->before($request); // Registration or Remember Me may have touched the registry already.
$expect([]);
$deviceSessions->state = AccountDeviceSessionState::Created;
$filter->before($request);
$expect([42]);

// CI4 rotates the opaque session ID but keeps server-side session values. The device registry
// may still report a new row for it. It must not be interpreted as a second login.
$session->regenerate(true);
$identity = $nextRequest();
$filter->before($request);
$filter->before($request);
$expect([42]);

$identity->signIn($principal);
$filter->before($request);
$expect([42, 42]);

$guard->invalidate(42);
if (!$identity->resume($principal, 7, 1, notifyNewLogin: false)) {
    throw new RuntimeException('Refreshing a verified security binding must still work');
}
$filter->before($request);
$expect([42, 42]);

$identity->signOut();
if (!$identity->resume($principal, 7, 1)) {
    throw new RuntimeException('A valid remembered login failed');
}
$filter->before($request);
$filter->before($request);
$expect([42, 42, 42]);

$identity->signIn($principal);
$deviceSessions->state = AccountDeviceSessionState::Revoked;
if ($filter->before($request) !== $blockedResponse || $identity->current() !== null) {
    throw new RuntimeException('Device-session revocation must still clear authentication');
}
$deviceSessions->state = AccountDeviceSessionState::Created;
$filter->before($request);
$expect([42, 42, 42]);

$identity->signIn($principal);
unset($session->data['fusiongen.identity.new_login_notice']); // Pre-existing session at deployment.
$session->regenerate(true);
$nextRequest();
$filter->before($request);
$expect([42, 42, 42]);

echo "Login notification contract passed: actual sign-in and remembered login once; normal rotation, existing sessions, security rebinding and revocation silent.\n";
