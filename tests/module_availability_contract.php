<?php

declare(strict_types=1);

use FusionGen\Authorization\{AuthorizationService, Permission, PermissionDefinition, PermissionDefinitionReader, PermissionGrantReader};
use FusionGen\Identity\{IdentityService, Principal};
use FusionGen\Modules\{ModuleAvailability, ModuleDiscovery, ModuleRuntimeRegistry};
use FusionGen\Packages\{PackageInstallationReader, PackageType};

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';
require __DIR__ . '/Support/InMemoryIdentitySession.php';
require __DIR__ . '/Support/render_bootstrap.php';

$private = WRITEPATH . 'fg-availability-' . bin2hex(random_bytes(8));
$root = $private . '/modules';
register_shutdown_function(static function () use ($private): void {
    if (!is_dir($private)) return;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($private, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir() && !$file->isLink()) rmdir($file->getPathname()); else unlink($file->getPathname());
    }
    rmdir($private);
});
mkdir($root . '/vote', 0700, true);
$manifest = $root . '/vote/manifest.json';
file_put_contents($manifest, '{"name":"Vote","version":"1.0.0"}');
$records = new class implements PackageInstallationReader {
    public string $state = 'enabled';
    public function recordsFor(PackageType $type): array { return ['vote' => ['state' => $this->state]]; }
};
$discovery = new ModuleDiscovery($root, new Tests\Support\AcceptingManifestValidator());
$runtime = new ModuleRuntimeRegistry($discovery, $records);
$definitions = new class implements PermissionDefinitionReader {
    public function find(Permission $permission): ?PermissionDefinition {
        return $permission->id() === 'vote.view' ? new PermissionDefinition($permission, true) : null;
    }
};
$grants = new class implements PermissionGrantReader {
    public ?bool $grant = null;
    public function grantFor(int $accountId, Permission $permission): ?bool { return $this->grant; }
};
$identity = new IdentityService(new Tests\Support\InMemoryIdentitySession());
$available = new ModuleAvailability($runtime, new AuthorizationService($identity, $definitions, $grants, 42));
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$check($available->canAccess('vote'), 'Enabled public module must be visible.');
$check(!$available->canAccess('missing') && !$available->canAccess('../vote') && !$available->canAccess('vote', 'unknown'), 'Missing modules and undefined permissions must fail closed.');
$identity->signIn(new Principal(7, 'fixture', 'Fixture', 'en'));
$grants->grant = false;
$check(!$available->canAccess('vote'), 'Explicit deny must hide a link.');
$grants->grant = true;
$check($available->canAccess('vote'), 'Explicit grant must show an enabled link.');
$records->state = 'disabled'; $runtime->clearCache();
$check(!$available->canAccess('vote'), 'Disabled module must stay hidden even with a grant.');
$identity->signIn(new Principal(42, 'owner', 'Owner', 'en'));
$check(!$available->canAccess('vote'), 'Owner bypass must not enable disabled modules.');
$records->state = 'enabled'; unlink($manifest); $runtime->clearCache(); $discovery->clearCache();
$check(!$available->canAccess('vote'), 'Removed module with stale enabled DB record must stay hidden.');
file_put_contents($manifest, '{"name":"Vote","version":"1.0.0"}'); $runtime->clearCache(); $discovery->clearCache();
$check($available->canAccess('vote'), 'Restored module must become available after cache refresh.');

$smarty = new FusionGen\Rendering\SmartyRenderer($private . '/smarty');
$data = ['social' => [], 'account' => ['online' => true, 'nickname' => 'Fixture', 'avatarUrl' => '', 'dp' => 0, 'vp' => 0],
    'text' => array_fill_keys(['welcome','donationPoints','votingPoints','account','vote','donate','store','logout'], 'Fixture'),
    'avatarUrl' => '/ucp/avatar', 'accountUrl' => '/ucp', 'voteUrl' => '/vote', 'donateUrl' => '/donate', 'storeUrl' => '/store',
    'logoutUrl' => '/logout', 'csrfName' => 'csrf', 'csrfHash' => 'test', 'moduleAccess' => ['vote' => false, 'donate' => false, 'store' => false]];
$html = $smarty->render(dirname(__DIR__) . '/themes/default/Views', 'parts/topbar.tpl', $data, false);
$check(!str_contains($html, 'href="/vote"') && !str_contains($html, 'href="/donate"') && !str_contains($html, 'href="/store"'), 'Default theme must omit unavailable optional module links.');
$data['moduleAccess'] = ['vote' => true, 'donate' => true, 'store' => true];
$html = $smarty->render(dirname(__DIR__) . '/themes/default/Views', 'parts/topbar.tpl', $data, false);
$check(str_contains($html, 'href="/vote"') && str_contains($html, 'href="/donate"') && str_contains($html, 'href="/store"'), 'Available optional module links must render.');
echo "Module availability contract passed: missing, disabled, restored, deny/grant, owner and rendered theme.\n";
