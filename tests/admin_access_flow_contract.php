<?php

declare(strict_types=1);

use CodeIgniter\Session\SessionInterface;
use FusionGen\Administration\AdminAccessSession;
use FusionGen\Administration\AdminPinRecord;
use FusionGen\Identity\Principal;
use Smarty\Smarty;

require __DIR__ . '/../vendor/autoload.php';

final class InMemoryAdminSession implements SessionInterface
{
    /** @var array<string, mixed> */
    public array $data = [];
    /** @var list<bool> */
    public array $regenerations = [];

    public function regenerate(bool $destroy = false)
    {
        $this->regenerations[] = $destroy;
    }

    public function destroy()
    {
        $this->data = [];
    }

    public function set($data, $value = null)
    {
        foreach (is_array($data) ? $data : [$data => $value] as $key => $item) {
            $this->data[$key] = $item;
        }
    }

    public function get(?string $key = null)
    {
        return $key === null ? $this->data : ($this->data[$key] ?? null);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function remove($key)
    {
        foreach (is_array($key) ? $key : [$key] as $item) {
            unset($this->data[$item]);
        }
    }

    public function setFlashdata($data, $value = null)
    {
        $this->set($data, $value);
    }

    public function getFlashdata(?string $key = null)
    {
        return $this->get($key);
    }

    public function keepFlashdata($key)
    {
    }

    public function markAsFlashdata($key)
    {
        return true;
    }

    public function unmarkFlashdata($key)
    {
    }

    public function getFlashKeys(): array
    {
        return [];
    }

    public function setTempdata($data, $value = null, int $ttl = 300)
    {
        $this->set($data, $value);
    }

    public function getTempdata(?string $key = null)
    {
        return $this->get($key);
    }

    public function removeTempdata(string $key)
    {
        $this->remove($key);
    }

    public function markAsTempdata($key, int $ttl = 300)
    {
        return true;
    }

    public function unmarkTempdata($key)
    {
    }

    public function getTempKeys(): array
    {
        return [];
    }
}

$session = new InMemoryAdminSession();
$access = new AdminAccessSession($session, 300, 1800);
$principal = new Principal(7, 'OWNER', 'Owner', 'en');
$pin = new AdminPinRecord('hash', 3);

$access->remember('admin.view_dashboard', '/admin?section=overview');
if ($access->pending() !== [
    'permission' => 'admin.view_dashboard',
    'return_path' => '/admin?section=overview',
]) {
    throw new RuntimeException('The authorized ACP return target was not retained.');
}

$access->grant($principal, 1, 3);
if ($session->regenerations !== [true] || !$access->isGranted($principal, 1, $pin)) {
    throw new RuntimeException('Successful PIN verification did not create a bound ACP grant.');
}
if ($access->isGranted(new Principal(8, 'OTHER', 'Other', 'en'), 1, $pin)) {
    throw new RuntimeException('An ACP grant was accepted for a different account.');
}

$access->remember('admin.view_dashboard', "/admin\r\nLocation: /outside");
if (($access->pending()['return_path'] ?? null) !== '/admin') {
    throw new RuntimeException('An unsafe ACP return target was retained.');
}
$session->data['fusiongen.admin_pending']['created_at'] = time() - 901;
if ($access->pending() !== null || $session->has('fusiongen.admin_pending')) {
    throw new RuntimeException('Expired ACP return state was not removed.');
}

$compileDirectory = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-admin-access-'
    . bin2hex(random_bytes(8));
if (!mkdir($compileDirectory, 0775, true) && !is_dir($compileDirectory)) {
    throw new RuntimeException('Temporary Smarty compile directory could not be created.');
}

$smarty = new Smarty();
$smarty->setTemplateDir(dirname(__DIR__) . '/modules/admin/Views');
$smarty->setCompileDir($compileDirectory);
$smarty->setEscapeHtml(true);
$data = [
    'locale' => 'en',
    'title' => 'ACP security',
    'siteTitle' => '<script>alert(1)</script>',
    'faviconUrl' => '',
    'logoUrl' => '',
    'styleUrls' => ['/assets/access.css'],
    'hasErrors' => false,
    'errors' => [],
    'submitUrl' => '/admin/access',
    'tokenUrl' => '/admin/access/token',
    'restartUrl' => '/admin',
    'accountId' => 7,
    'scriptUrl' => '/assets/modules/admin/js/access.js',
    'csrfName' => 'csrf_test',
    'csrfHash' => 'safe-token',
    'pinMinimumLength' => 8,
    'pinMaximumLength' => 128,
    'passwordMaximumLength' => 16,
    'homeUrl' => '/',
    'text' => [
        'adminPinHeading' => 'ACP security PIN',
        'adminPinChallengeDescription' => 'Unlock administration.',
        'adminPinSetupDescription' => 'Create your PIN.',
        'adminPin' => 'PIN',
        'adminPinConfirm' => 'Confirm PIN',
        'currentPassword' => 'Current password',
        'totpCode' => 'TOTP code',
        'adminPinUnlock' => 'Unlock',
        'adminPinCreate' => 'Create',
        'adminPinRequestFailed' => 'Please try again.',
        'adminPinSessionExpired' => 'Session expired.',
        'viewWebsite' => 'View website',
    ],
];

try {
    $smarty->assign($data + ['configured' => false]);
    $setup = $smarty->fetch('access.tpl');
    $smarty->clearAllAssign();
    $smarty->assign(array_replace($data, ['configured' => true, 'pinMinimumLength' => 1]));
    $unlock = $smarty->fetch('access.tpl');
} finally {
    foreach (glob($compileDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($compileDirectory);
}

foreach (['name="current_password"', 'name="pin_confirm"', 'name="code"', 'name="pin"'] as $field) {
    if (!str_contains($setup, $field)) {
        throw new RuntimeException('The first-use ACP PIN form is missing: ' . $field);
    }
}
foreach (['name="current_password"', 'name="pin_confirm"', 'name="code"'] as $field) {
    if (str_contains($unlock, $field)) {
        throw new RuntimeException('The returning ACP PIN form exposes a setup-only field: ' . $field);
    }
}
foreach ([[$setup, 8, 'new-password'], [$unlock, 1, 'current-password']] as [$page, $minimum, $autocomplete]) {
    $document = new DOMDocument();
    @$document->loadHTML($page);
    $xpath = new DOMXPath($document);
    $credential = $xpath->query('//input[@name="pin"]')->item(0);
    if (!$credential instanceof DOMElement || $credential->hasAttribute('pattern')
        || $credential->hasAttribute('inputmode')
        || $credential->getAttribute('minlength') !== (string) $minimum
        || $credential->getAttribute('maxlength') !== '128'
        || $credential->getAttribute('autocomplete') !== $autocomplete) {
        throw new RuntimeException('ACP setup and legacy unlock forms have inconsistent password constraints.');
    }
    foreach (['data-token-url="/admin/access/token"', 'data-account-id="7"',
        'data-access-error', '<script src="/assets/modules/admin/js/access.js" defer>'] as $expected) {
        if (!str_contains($page, $expected)) {
            throw new RuntimeException('Missing protected PIN preflight markup: ' . $expected);
        }
    }
    if (
        str_contains($page, '<script>alert(1)</script>')
        || !str_contains($page, '&lt;script&gt;alert(1)&lt;/script&gt;')
        || str_contains($page, 'sidebar-left')
        || str_contains($page, 'admin-topbar')
        || str_contains($page, 'data-admin-nav-toggle')
    ) {
        throw new RuntimeException('The ACP PIN page leaked shell navigation or unescaped content.');
    }
}

echo 'ACP access flow contract passed.' . PHP_EOL;
