<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;

/** Returns a bounded maintenance response while leaving installer and administration reachable. */
final class MaintenanceFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!service('installationState')->isInstalled()) {
            return null;
        }
        $site = config(Site::class);
        $updateMaintenance = service('updateMaintenanceMode')->isEnabled();
        if (!$site->maintenanceEnabled && !$updateMaintenance) {
            return null;
        }
        $path = trim($request->getUri()->getPath(), '/');
        $allowedPaths = $updateMaintenance
            ? ['admin/updates', 'login', 'logout', 'assets', 'health']
            : ['admin', 'install', 'login', 'logout', 'assets'];
        foreach ($allowedPaths as $allowed) {
            if ($path === $allowed || str_starts_with($path, $allowed . '/')) {
                return null;
            }
        }
        $headline = $updateMaintenance
            ? (string) lang('Admin.updateMaintenanceHeadline')
            : $site->maintenanceHeadline;
        $message = $updateMaintenance
            ? (string) lang('Admin.updateMaintenanceText')
            : $site->maintenanceText;
        $body = service('smartyRenderer')->render(
            ROOTPATH . 'modules' . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'PublicViews',
            'maintenance.tpl',
            [
                'locale' => $request->getLocale(),
                'siteTitle' => $site->title,
                'headline' => $headline,
                'headlineSize' => $site->maintenanceHeadlineSize,
                'message' => $message,
                'loginUrl' => site_url('login'),
                'loginLabel' => (string) lang('Admin.maintenanceLogin'),
            ],
            false,
        );

        return service('response')->setStatusCode(503)->setHeader('Retry-After', '3600')->setBody($body);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
