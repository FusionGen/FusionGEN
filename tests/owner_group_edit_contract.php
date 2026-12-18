<?php

declare(strict_types=1);

require __DIR__ . '/../modules/admin/Infrastructure/AdminAclRepository.php';

$class = new ReflectionClass(Modules\Admin\Infrastructure\AdminAclRepository::class);
$repository = $class->newInstanceWithoutConstructor();
foreach ([1, 2, 8, 99] as $groupId) {
    if ($repository->isImmutableGroup($groupId)) {
        throw new RuntimeException('Group ACLs and memberships must not be read-only by system group ID.');
    }
}
(new ReflectionProperty($repository, 'guestGroupId'))->setValue($repository, 1);
(new ReflectionProperty($repository, 'playerGroupId'))->setValue($repository, 2);
foreach ([1, 2, 8] as $groupId) {
    if (!$repository->isProtectedGroup($groupId)) {
        throw new RuntimeException('Editing permissions must not remove system-group deletion protection.');
    }
}
if ($repository->isProtectedGroup(99)) {
    throw new RuntimeException('Ordinary groups must retain normal deletion behavior.');
}
(new ReflectionMethod($repository, 'assertMutableGroup'))->invoke($repository, 8);

echo "Owner group editing passed: editable ACLs and membership, preserved system-group deletion protection.\n";
