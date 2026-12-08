<div class="auth-card">
    {if $hasErrors}
        <ul class="auth-errors alert alert-danger" role="alert">
            {foreach $errors as $error}<li>{$error}</li>{/foreach}
        </ul>
    {/if}
    {if $message}<p class="alert alert-success" role="status">{$message}</p>{/if}
    <p id="auth-login-status" class="auth-field-status" role="alert" aria-live="polite"></p>
    <form
        id="auth-login-form"
        action="{$loginUrl}"
        method="post"
        data-unavailable="{$text.unavailable}"
        data-captcha-provider="{$captcha.provider}"
        data-captcha-site-key="{$captcha.siteKey}"
        data-captcha-action="{$captcha.action}"
    >
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <label for="auth-username">{$text.username}</label>
        <input
            id="auth-username"
            name="username"
            type="text"
            value="{$username}"
            autocomplete="username"
            minlength="4"
            maxlength="32"
            required
        >
        <label for="auth-password">{$text.password}</label>
        <input
            id="auth-password"
            name="password"
            type="password"
            autocomplete="current-password"
            minlength="6"
            maxlength="{$passwordMaximumLength}"
            required
        >
        {if $rememberAvailable}
            <label class="auth-remember" for="auth-remember">
                <input
                    id="auth-remember"
                    name="remember"
                    type="checkbox"
                    value="1"
                    {if $remember}checked{/if}
                >
                <span>{$text.rememberMe}</span>
            </label>
        {/if}
        {if $captcha.required}
            {if $captcha.provider === 'inbuilt'}
                <img id="auth-captcha-image" src="{$captchaUrl}" alt="{$text.captcha}" width="180" height="56">
                <button id="auth-captcha-refresh" type="button">{$text.refreshCaptcha}</button>
                <label for="auth-captcha">{$text.captcha}</label>
                <input id="auth-captcha" name="captcha" type="text" autocomplete="off" pattern="[A-HJ-NP-Z2-9]{literal}{6}{/literal}" maxlength="6" required>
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
        <button type="submit">{$text.submit}</button>
        {if $hasRecovery}<a href="{$recoveryUrl}">{$text.forgotPassword}</a>{/if}
    </form>
</div>
