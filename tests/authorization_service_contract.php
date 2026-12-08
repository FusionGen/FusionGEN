<?php

declare(strict_types=1);

use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Authorization\PermissionDefinition;
use FusionGen\Authorization\PermissionDefinitionReader;
use FusionGen\Authorization\PermissionGrantReader;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Tests\Support\InMemoryIdentitySession;

require __DIR__ . '/../app/FusionGen/Identity/IdentitySession.php';
require __DIR__ . '/../app/FusionGen/Identity/Principal.php';
require __DIR__ . '/../app/FusionGen/Identity/IdentityService.php';
require __DIR__ . '/../app/FusionGen/Authorization/Permission.php';
require __DIR__ . '/../app/FusionGen/Authorization/PermissionDefinition.php';
require __DIR__ . '/../app/FusionGen/Authorization/PermissionDefinitionReader.php';
require __DIR__ . '/../app/FusionGen/Authorization/PermissionGrantReader.php';
require __DIR__ . '/../app/FusionGen/Authorization/AuthorizationService.php';
require __DIR__ . '/Support/InMemoryIdentitySession.php';

$identity = new IdentityService(new InMemoryIdentitySession());
$definitions = new class () implements PermissionDefinitionReader {
    public function find(Permission $permission): ?PermissionDefinition
    {
        return $permission->id() === 'news.view' ? new PermissionDefinition($permission, true) : null;
    }
};
$grants = new class () implements PermissionGrantReader {
    public ?bool $grant = null;

    public function grantFor(int $accountId, Permission $permission): ?bool
    {
        return $this->grant;
    }
};
$authorization = new AuthorizationService($identity, $definitions, $grants);
$newsView = Permission::fromString('news.view');
$legacyCamelCasePermission = Permission::fromString('profile.viewCharInfos');

if ($legacyCamelCasePermission->module !== 'profile' || $legacyCamelCasePermission->slug !== 'viewCharInfos') {
    throw new RuntimeException('Established camelCase permission names must remain compatible with the native ACL tables.');
}

if (!$authorization->isGranted($newsView) || $authorization->isGranted(Permission::fromString('news.add_comment'))) {
    throw new RuntimeException('Manifest defaults must be applied only for known permissions.');
}

$identity->signIn(new Principal(42, 'arthas', 'Arthas', 'en'));
$grants->grant = false;
if ($authorization->isGranted($newsView)) {
    throw new RuntimeException('An explicit account deny must override a manifest default grant.');
}

$grants->grant = true;
if (!$authorization->isGranted($newsView)) {
    throw new RuntimeException('An explicit native grant must be honored.');
}

echo "Authorization service contract passed.\n";
