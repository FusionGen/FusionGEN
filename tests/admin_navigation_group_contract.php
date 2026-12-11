<?php

declare(strict_types=1);

namespace FusionGen\Modules {
    final class ModuleRuntimeRegistry
    {
        public function __construct(private array $modules) {}
        public function enabled(): array { return $this->modules; }
    }
}
namespace FusionGen\Authorization {
    final class AuthorizationService
    {
        public function __construct(private array $denied = []) {}
        public function isGranted(Permission $permission): bool
        {
            return !in_array($permission->id(), $this->denied, true);
        }
    }
}
namespace CodeIgniter\Router {
    final class Router
    {
        public function getMatchedRoute(): array { return ['page/admin/index/edit/(.*)']; }
    }
}
namespace {
    use FusionGen\Authorization\AuthorizationService;
    use FusionGen\Modules\ModuleRuntimeRegistry;
    use Modules\Admin\Services\AdminNavigationBuilder;

    function lang(string $key): string { return $key === 'Admin.websiteSection' || str_ends_with($key, '.adminSection') ? 'Website' : $key; }
    function route_to(string $route): string { return str_replace('.', '/', $route); }
    function site_url(string $path): string { return 'https://example.test/' . $path; }

    $root = dirname(__DIR__);
    require $root . '/app/FusionGen/Authorization/Permission.php';
    require $root . '/modules/admin/Services/AdminNavigationBuilder.php';
    require $root . '/app/FusionGen/Packages/ManifestValidator.php';
    require $root . '/app/FusionGen/Packages/Ci4ManifestValidator.php';

    $modules = [];
    foreach (['admin', 'changelog', 'news', 'page', 'sidebox_spotlight'] as $slug) {
        $manifest = json_decode(file_get_contents($root . '/modules/' . $slug . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $modules[] = ['slug' => $slug, 'manifest' => $manifest];
    }
    // Same translated label without explicit grouping must remain independent.
    $modules[] = ['slug' => 'example', 'manifest' => ['admin' => [[
        'label' => 'Admin.websiteSection', 'icon' => 'layout',
        'links' => [['label' => 'Example.title', 'icon' => 'file', 'route' => 'example.index', 'permission' => 'manage']],
    ]]]];
    $builder = new AdminNavigationBuilder(new ModuleRuntimeRegistry($modules), new AuthorizationService(['news.manage']), new CodeIgniter\Router\Router());
    $sections = $builder->build();
    $websites = array_values(array_filter($sections, fn ($section) => $section['label'] === 'Website'));
    if (count($websites) !== 2 || count($websites[0]['links']) !== 6 || count($websites[1]['links']) !== 1) {
        throw new RuntimeException('Only explicitly grouped authorized sections may merge.');
    }
    $paths = array_column($websites[0]['links'], 'path');
    foreach (['admin/menu/index', 'admin/sideboxes/index', 'admin/slides/index', 'changelog/admin/index', 'page/admin/index', 'sidebox_spotlight/admin/index'] as $path) {
        if (!in_array($path, $paths, true)) throw new RuntimeException('Website group lost a permitted link: ' . $path);
    }
    if (in_array('news/admin/index', $paths, true) || !$websites[0]['active']) {
        throw new RuntimeException('Grouping must preserve permission filtering and active child state.');
    }
    if (count(array_filter($websites[0]['links'], fn ($link) => $link['active'])) !== 1 || !$sections[0]['direct']) {
        throw new RuntimeException('Only the most specific child may be active; dashboard must stay direct.');
    }
    if (count(array_unique(array_column($sections, 'id'))) !== count($sections)) {
        throw new RuntimeException('Navigation IDs must stay unique.');
    }
    $denied = new AdminNavigationBuilder(new ModuleRuntimeRegistry([$modules[2]]), new AuthorizationService(['news.manage']), new CodeIgniter\Router\Router());
    if ($denied->build() !== []) throw new RuntimeException('Empty groups must not appear.');
    $all = new AdminNavigationBuilder(new ModuleRuntimeRegistry(array_slice($modules, 0, 5)), new AuthorizationService(), new CodeIgniter\Router\Router());
    $allWebsites = array_values(array_filter($all->build(), fn ($section) => $section['label'] === 'Website'));
    if (count($allWebsites) !== 1 || count($allWebsites[0]['links']) !== 7) throw new RuntimeException('Full Website menu must contain seven native links.');

    $reflection = new ReflectionClass(FusionGen\Packages\Ci4ManifestValidator::class);
    $validator = $reflection->newInstanceWithoutConstructor();
    $method = $reflection->getMethod('validateAdminMetadata');
    $manifest = $modules[2]['manifest'];
    foreach (['website', 'custom_group-2', str_repeat('a', 64)] as $valid) {
        $manifest['admin'][0]['group'] = $valid;
        $method->invoke($validator, 'news', $manifest);
    }
    foreach (['', null, [], 123, 'Website', 'a b', str_repeat('a', 65)] as $invalid) {
        $manifest['admin'][0]['group'] = $invalid;
        try {
            $method->invoke($validator, 'news', $manifest);
            throw new RuntimeException('Invalid menu group was accepted.');
        } catch (InvalidArgumentException) {}
    }
    echo "Admin navigation grouping contract passed.\n";
}
