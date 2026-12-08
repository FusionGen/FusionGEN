<div class="auth-recovery">
    {if $hasMessage}
        <p role="status">{$message}</p>
    {/if}
    {if $hasErrors}
        <ul role="alert">
            {foreach $errors as $error}<li>{$error}</li>{/foreach}
        </ul>
    {/if}
    <p id="recovery-status" role="alert" aria-live="polite"></p>
    <form
        id="recovery-form"
        action="{$actionUrl}"
        method="post"
        data-unavailable="{$text.unavailable}"
        data-captcha-provider="{$captcha.provider}"
        data-captcha-site-key="{$captcha.siteKey}"
        data-captcha-action="{$captcha.action}"
    >
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <label>{lang('email', 'recovery')} <input type="email" name="email" value="{$email}" maxlength="254" autocomplete="email" required></label>
        {if $captcha.required}
            {if $captcha.provider === 'inbuilt'}
                <img id="recovery-captcha-image" src="{$captchaUrl}" alt="{$text.captcha}" width="180" height="56">
                <button id="recovery-captcha-refresh" type="button">{$text.refreshCaptcha}</button>
                <label for="recovery-captcha">{$text.captcha}</label>
                <input id="recovery-captcha" name="captcha" type="text" autocomplete="off" pattern="[A-HJ-NP-Z2-9]{literal}{6}{/literal}" maxlength="6" required>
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
                <script src="{$captcha.clientUrl}" defer></script>
            {elseif $captcha.provider === 'recaptcha_v2'}
                <div class="g-recaptcha" data-sitekey="{$captcha.siteKey}" data-theme="{$captcha.theme}"></div>
                <script src="https://www.google.com/recaptcha/api.js?hl={$captcha.locale}" async defer></script>
            {elseif $captcha.provider === 'recaptcha_v3'}
                <input type="hidden" name="g-recaptcha-response" data-captcha-token>
                <script src="https://www.google.com/recaptcha/api.js?render={$captcha.siteKey}&amp;hl={$captcha.locale}" async defer></script>
            {elseif $captcha.provider === 'turnstile'}
                <div class="cf-turnstile" data-sitekey="{$captcha.siteKey}" data-theme="{$captcha.theme}" data-action="{$captcha.action}" data-language="{$captcha.locale}"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            {/if}
        {/if}
        <button type="submit">{lang('requestReset', 'recovery')}</button>
    </form>
</div>
