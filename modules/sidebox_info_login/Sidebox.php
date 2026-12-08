<?php

declare(strict_types=1);

namespace Modules\SideboxInfoLogin;

use Config\Site;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\LoginRateLimiter;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Identity\Principal;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxInfoLogin\Infrastructure\AccountInfoReader;

/** Renders a fast shell and the identity-specific account fragment. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'contentUrl' => site_url('sidebox_info_login/content') . '?id=' . $sidebox->id,
                'loading' => (string) lang('SideboxInfoLogin.loading'),
                'unavailable' => (string) lang('SideboxInfoLogin.unavailable'),
            ],
        );
    }

    public function content(): string
    {
        $identity = service('identity');
        $principal = $identity->current();

        return $principal === null
            ? $this->login(service('smartyRenderer'), service('loginRateLimiter'))
            : $this->account(
                service('smartyRenderer'),
                module_service('sidebox_info_login', 'accountInfo'),
                $principal,
            );
    }

    private function login(
        SmartyRenderer $smarty,
        LoginRateLimiter $limiter,
    ): string {
        $site = config(Site::class);
        $requiresCaptcha = $site->useCaptcha
            && $limiter->attempts(service('request')->getIPAddress()) >= $site->captchaAttempts;
        $captcha = service('captchaManager');
        $passwordPolicy = service('authenticationPasswordPolicy');

        return $smarty->render(__DIR__ . DIRECTORY_SEPARATOR . 'Views', 'login.tpl', [
            'loginUrl' => site_url('login'),
            'recoveryUrl' => site_url('password-recovery'),
            'hasRecovery' => $site->hasSmtp,
            'rememberAvailable' => $this->rememberAvailable(),
            'requiresCaptcha' => $requiresCaptcha,
            'captcha' => $captcha instanceof CaptchaManager
                ? $captcha->presentation(
                    $requiresCaptcha,
                    service('request')->getLocale(),
                    'login',
                )
                : ['required' => false, 'provider' => ''],
            'captchaUrl' => $captcha instanceof CaptchaManager
                && $captcha->provider() === CaptchaManager::INBUILT
                    ? site_url('login/captcha')
                    : '',
            'passwordMaximumLength' => $passwordPolicy instanceof AuthenticationPasswordPolicy
                ? $passwordPolicy->maximumLength()
                : 16,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function account(
        SmartyRenderer $smarty,
        AccountInfoReader $accounts,
        Principal $principal,
    ): string {
        $info = $accounts->read($principal);
        $currentIp = service('request')->getIPAddress();

        return $smarty->render(__DIR__ . DIRECTORY_SEPARATOR . 'Views', 'account.tpl', [
            'username' => $principal->nickname,
            'vp' => $info['vp'],
            'dp' => $info['dp'],
            'lastIp' => $info['lastIp'],
            'hasLastIp' => $info['lastIp'] !== '',
            'currentIp' => filter_var($currentIp, FILTER_VALIDATE_IP) ? $currentIp : '',
            'accountUrl' => site_url('ucp'),
            'logoutUrl' => site_url('logout'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function rememberAvailable(): bool
    {
        try {
            $remember = module_service('auth', 'rememberMe');

            return method_exists($remember, 'enabled') && $remember->enabled();
        } catch (\Throwable) {
            return false;
        }
    }
}
