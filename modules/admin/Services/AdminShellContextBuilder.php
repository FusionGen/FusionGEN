<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use Config\Site;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\RenderedPage;
use Throwable;

/** Builds the common Smarty context used by the administration shell. */
final class AdminShellContextBuilder
{
    public function __construct(
        private readonly AdminNavigationBuilder $navigation,
        private readonly IdentityService $identity,
        private readonly Site $site,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(
        string $locale,
        string $title,
        RenderedPage $page,
        AdminPageAssets $assets,
    ): array {
        $principal = $this->identity->current();

        return [
            'locale' => $locale,
            'title' => $title,
            'page' => $page,
            'navigation' => $this->navigation->build(),
            'styleUrls' => $assets->styleUrls,
            'scriptUrls' => $assets->scriptUrls,
            'homeUrl' => site_url(),
            'dashboardUrl' => site_url('admin'),
            'logoutUrl' => site_url('logout'),
            'mailQueueUrl' => $this->mailQueueUrl(),
            'mailQueueAdminUrl' => service('authorization')->isGranted(new Permission('admin', 'manage_email'))
                ? site_url('admin/email') . '#mail-queue'
                : '',
            'fusionEditorBaseUrl' => $assets->fusionEditorBaseUrl,
            'fusionEditorVersion' => $assets->fusionEditorVersion,
            'styleNonceEnabled' => $assets->styleNonceEnabled,
            'accountName' => $principal?->nickname ?? '',
            'siteTitle' => $this->site->title,
            'serverName' => $this->site->serverName !== ''
                ? $this->site->serverName
                : $this->site->title,
            'faviconUrl' => $assets->faviconUrl,
            'logoUrl' => $assets->logoUrl,
            'footerLogoUrl' => $assets->footerLogoUrl,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->layoutText(),
        ];
    }

    private function mailQueueUrl(): string
    {
        try {
            return service('mailQueueRepository')->hasPending()
                ? site_url('mail-queue/process')
                : '';
        } catch (Throwable) {
            return '';
        }
    }

    /** @return array<string, string> */
    private function layoutText(): array
    {
        $keys = [
            'administration',
            'navigation',
            'search',
            'openNavigation',
            'closeNavigation',
            'viewWebsite',
            'logout',
            'deleteConfirmTitle',
            'deleteConfirmText',
            'deleteConfirmButton',
            'actionConfirmTitle',
            'actionConfirmText',
            'actionConfirmButton',
            'actionSucceeded',
            'actionFailed',
            'cancel',
            'accountTableLoadFailed',
            'mailQueueRunFailed',
            'mailQueue',
        ];

        $text = array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Admin.' . $key), $keys),
        );
        $text['copyright'] = sprintf((string) lang('Admin.copyright'), gmdate('Y'));

        return $text;
    }
}
