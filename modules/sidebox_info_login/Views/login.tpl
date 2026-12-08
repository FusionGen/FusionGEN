<form
    class="sidebox-info-login__form"
    action="{$loginUrl}"
    method="post"
    data-captcha-provider="{$captcha.provider}"
    data-captcha-site-key="{$captcha.siteKey|default:''}"
    data-captcha-action="{$captcha.action|default:'login'}"
    data-captcha-locale="{$captcha.locale|default:'en'}"
    data-captcha-theme="{$captcha.theme|default:'auto'}"
    data-captcha-client-url="{$captcha.clientUrl|default:''}"
    data-unavailable="{lang('unavailable', 'sidebox_info_login')}"
>
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
    <p class="sidebox-info-login__error" role="alert" data-sidebox-login-error hidden></p>
    <label class="sidebox-info-login__field"><span>{lang('username', 'sidebox_info_login')}</span><input name="username" type="text" autocomplete="username" minlength="4" maxlength="32" required></label>
    <label class="sidebox-info-login__field"><span>{lang('password', 'sidebox_info_login')}</span><input type="password" name="password" autocomplete="current-password" minlength="6" maxlength="{$passwordMaximumLength}" required></label>
    {if $rememberAvailable}
        <label class="sidebox-info-login__remember">
            <input name="remember" type="checkbox" value="1">
            <span>{lang('rememberMe', 'sidebox_info_login')}</span>
        </label>
    {/if}
    {if $requiresCaptcha}
        {if $captcha.provider === 'inbuilt'}
            <img class="sidebox-info-login__captcha" data-sidebox-captcha-image src="{$captchaUrl}" alt="{lang('captcha', 'sidebox_info_login')}" width="180" height="56">
            <button type="button" data-sidebox-captcha-refresh>{lang('refreshCaptcha', 'sidebox_info_login')}</button>
            <label class="sidebox-info-login__field"><span>{lang('captcha', 'sidebox_info_login')}</span><input name="captcha" type="text" autocomplete="off" pattern="[A-HJ-NP-Z2-9]{literal}{6}{/literal}" maxlength="6" required></label>
        {elseif $captcha.provider === 'fusion_captcha'}
            <div
                class="fusion-captcha"
                data-fusion-captcha
                data-action="{$captcha.action}"
                data-challenge-url="{$captcha.challengeUrl}"
                data-redeem-url="{$captcha.redeemUrl}"
                data-worker-url="{$captcha.workerUrl}"
                data-working="{$captcha.text.working}"
                data-ready="{$captcha.text.ready}"
                data-failed="{$captcha.text.failed}"
            >
                <input type="hidden" name="fusion-captcha-response" data-fusion-captcha-response>
                <span data-fusion-captcha-status role="status" aria-live="polite">{$captcha.text.working}</span>
                <button type="button" data-fusion-captcha-retry hidden>{$captcha.text.retry}</button>
            </div>
        {elseif $captcha.provider === 'recaptcha_v2'}
            <div data-sidebox-recaptcha-v2></div>
        {elseif $captcha.provider === 'recaptcha_v3'}
            <input type="hidden" name="g-recaptcha-response" data-sidebox-captcha-token>
        {elseif $captcha.provider === 'turnstile'}
            <div data-sidebox-turnstile></div>
        {/if}
    {/if}
    <button class="sidebox-info-login__submit" type="submit">{lang('signIn', 'sidebox_info_login')}</button>
    {if $hasRecovery}<a class="sidebox-info-login__recovery" href="{$recoveryUrl}">{lang('forgotPassword', 'sidebox_info_login')}</a>{/if}
</form>
