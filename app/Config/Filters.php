<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use App\Filters\FormCsrfFilter;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use App\Filters\AuthenticatedFilter;
use App\Filters\AdminPinFilter;
use App\Filters\FusionGenSecureHeaders;
use App\Filters\PermissionFilter;
use App\Filters\LocaleFilter;
use App\Filters\MaintenanceFilter;
use App\Filters\MutationAuditFilter;
use App\Filters\RememberMeFilter;
use App\Filters\AccountDeviceSessionFilter;
use App\Filters\TotpStepUpFilter;

class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf' => FormCsrfFilter::class,
        'toolbar' => DebugToolbar::class,
        'honeypot' => Honeypot::class,
        'invalidchars' => InvalidChars::class,
        'secureheaders' => FusionGenSecureHeaders::class,
        'cors' => Cors::class,
        'forcehttps' => ForceHTTPS::class,
        'pagecache' => PageCache::class,
        'performance' => PerformanceMetrics::class,
        'auth' => AuthenticatedFilter::class,
        'adminarea' => AdminPinFilter::class,
        'permission' => PermissionFilter::class,
        'locale' => LocaleFilter::class,
        'maintenance' => MaintenanceFilter::class,
        'audit' => MutationAuditFilter::class,
        'rememberme' => RememberMeFilter::class,
        'accountsessions' => AccountDeviceSessionFilter::class,
        'totpstepup' => TotpStepUpFilter::class,
    ];

    public array $required = [
        'before' => [
            'forcehttps',
        ],
        'after' => [
            'performance',
            'toolbar',
        ],
    ];

    public array $globals = [
        'before' => [
            'rememberme',
            'accountsessions',
            'locale',
            'maintenance',
            'adminarea',
            'csrf' => ['except' => [
                // Only the signed, expiring, one-use maintenance capability may authorize this worker.
                'maintenance/database-backups/run',
                'donate/paypal/webhook',
                'donate/stripe/webhook',
                'donate/sellapp/webhook',
                'vote/callback/*',
            ]],
        ],
        'after' => ['adminarea', 'secureheaders'],
    ];
    public array $methods = [];
    public array $filters = [];
}
