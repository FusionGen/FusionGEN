<?php

declare(strict_types=1);

use App\Filters\AdminAccessCsrfFilter;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Security\Security;
use CodeIgniter\Session\Session;
use CodeIgniter\Superglobals;

define('ENVIRONMENT', 'testing');
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Config/Security.php';
require __DIR__ . '/../app/Filters/AdminAccessCsrfFilter.php';

/** Only fixture services; no HTTP, DB, cookies or on-disk session. */
function service(string $name): object
{
    return $GLOBALS['pinTestServices'][$name];
}
function lang(string $key): string
{
    return $key;
}
function site_url(string $path): string
{
    return 'http://localhost/' . $path;
}
function log_message(string $level, string $message): void
{
}

final class PinCsrfRequest extends IncomingRequest
{
    public function __construct(bool $ajax = true)
    {
        $this->setMethod('POST');
        if ($ajax) {
            $this->setHeader('X-Requested-With', 'XMLHttpRequest');
        }
    }
    public function getPost($index = null, $filter = null, $flags = null)
    {
        return $index === null ? $_POST : ($_POST[$index] ?? null);
    }
}
final class PinCsrfResponse extends Response
{
    public function __construct()
    {
    }
    public function setJSON($body, bool $unencoded = false)
    {
        return $this->setBody(json_encode($body, JSON_THROW_ON_ERROR));
    }
    public function redirect(string $uri, string $method = 'auto', ?int $code = null)
    {
        return $this->setStatusCode($code ?? 302)->setHeader('Location', $uri);
    }
}

$config = (new ReflectionClass(Config\Security::class))->newInstanceWithoutConstructor();
$securityReflection = new ReflectionClass(Security::class);
$security = $securityReflection->newInstanceWithoutConstructor();
$session = (new ReflectionClass(Session::class))->newInstanceWithoutConstructor();
$securityReflection->getProperty('config')->setValue($security, $config);
$securityReflection->getProperty('session')->setValue($security, $session);
$router = new class {
    public string $controller = 'Modules\\Admin\\Controllers\\AdminAccessController';
    public string $method = 'submit';
    public function controllerName(): string { return $this->controller; }
    public function methodName(): string { return $this->method; }
};
$identity = new class {
    public bool $signedIn = true;
    public function current(): ?object { return $this->signedIn ? (object) ['accountId' => 7] : null; }
};
$GLOBALS['pinTestServices'] = [
    'security' => $security, 'session' => $session, 'router' => $router, 'identity' => $identity,
    'superglobals' => new Superglobals(), 'response' => new PinCsrfResponse(),
    'authenticationRequiredResponder' => new class {
        public function respond($request): Response {
            return (new PinCsrfResponse())->setStatusCode(401)->setJSON(['redirect' => site_url('login')]);
        }
    },
];
$_SESSION = [];
$_POST = [];
$filter = new AdminAccessCsrfFilter();
$security->generateHash();
$openFormToken = $security->getHash();

// Another accepted POST (e.g. mail queue or another tab) rotates the native session token.
$_POST = [$config->tokenName => $openFormToken];
if ($filter->before(new PinCsrfRequest()) !== null) {
    throw new RuntimeException('Native CSRF rejected a valid request.');
}
foreach ([false, true] as $productionRedirect) {
    $config->redirect = $productionRedirect;
    $_POST = [$config->tokenName => $openFormToken];
    $result = $filter->before(new PinCsrfRequest());
    $payload = json_decode($result->getBody(), true, flags: JSON_THROW_ON_ERROR);
    if ($result->getStatusCode() !== 403 || $payload['status'] !== 'csrf_expired') {
        throw new RuntimeException('Stale PIN request must be rejected before controller in either environment.');
    }
    if (isset($payload['csrfHash']) || !str_contains($result->getHeaderLine('Cache-Control'), 'no-store')) {
        throw new RuntimeException('Recovery must be uncached and require a separate authorized preflight.');
    }
}
$_POST = [$config->tokenName => $security->getHash()];
if ($filter->before(new PinCsrfRequest()) !== null) {
    throw new RuntimeException('Refreshed token was not accepted by native verification.');
}

// No JavaScript: discard credentials, redirect to a new form with a safe flash message.
$_POST = [$config->tokenName => $openFormToken];
$result = $filter->before(new PinCsrfRequest(false));
if ($result->getStatusCode() !== 302 || $result->getHeaderLine('Location') !== site_url('admin/access')
    || $session->getFlashdata('fusiongen.admin_access_csrf_expired') !== true) {
    throw new RuntimeException('No-JS PIN recovery failed.');
}
$identity->signedIn = false;
$result = $filter->before(new PinCsrfRequest());
if ($result->getStatusCode() !== 401) {
    throw new RuntimeException('Lost session must require login, not PIN replay.');
}

// The wrapper does not change CSRF failure semantics on unrelated modules.
$config->redirect = false;
$router->controller = 'Modules\\Ucp\\Controllers\\UcpController';
try {
    $filter->before(new PinCsrfRequest());
    throw new RuntimeException('Non-PIN mutation unexpectedly bypassed native CSRF.');
} catch (SecurityException $exception) {
    if ($exception->getCode() !== 403) {
        throw $exception;
    }
}
$router->controller = 'Modules\\Admin\\Controllers\\AdminAccessController';
foreach ([[], [$config->tokenName => ['invalid']]] as $invalidPost) {
    $identity->signedIn = true;
    $_POST = $invalidPost;
    if ($filter->before(new PinCsrfRequest())->getStatusCode() !== 403) {
        throw new RuntimeException('Missing or malformed tokens must remain rejected.');
    }
}
// Static guards complement native-filter execution without connecting to a real account.
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/modules/admin/Controllers/AdminAccessController.php');
$routes = file_get_contents($root . '/modules/admin/Config/Routes.php');
foreach (["'admin/access/token'", "'filter' => 'auth'", 'AdminAccessController::token'] as $needle) {
    if (!str_contains($routes, $needle)) { throw new RuntimeException('Missing authenticated token route.'); }
}
if (!str_contains($controller, "'accountId' => \$context['principal']->accountId")
    || !str_contains($controller, 'private function expired()')
    || !str_contains($controller, "'configured' => \$this->pins->isConfigured")) {
    throw new RuntimeException('Preflight must check current identity, pending access and setup state.');
}
foreach (['en', 'de', 'fr', 'es', 'ro'] as $locale) {
    $translation = require $root . '/modules/admin/Language/' . $locale . '/Admin.php';
    foreach (['adminPinCsrfExpired', 'adminPinSessionExpired', 'adminPinRequestFailed'] as $key) {
        if (!is_string($translation[$key] ?? null) || $translation[$key] === '') {
            throw new RuntimeException('Missing PIN recovery translation: ' . $locale . '.' . $key);
        }
    }
}
echo "ACP native CSRF recovery contract passed.\n";
