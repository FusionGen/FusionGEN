<main class="register-page">
    {if $hasErrors}
        <ul class="register-errors" role="alert">
            {foreach $errors as $error}<li>{$error}</li>{/foreach}
        </ul>
    {/if}
    <p id="register-registration-status" class="register-field-status" role="alert" aria-live="polite"></p>
    <form
        id="register-form"
        action="{$formUrl}"
        method="post"
        data-username-check-url="{$usernameCheckUrl}"
        data-email-check-url="{$emailCheckUrl}"
        data-username-available="{$text.usernameAvailable}"
        data-username-unavailable="{$text.usernameUnavailable}"
        data-email-available="{$text.emailAvailable}"
        data-email-unavailable="{$text.emailUnavailable}"
        data-checking="{$text.checkingAvailability}"
        data-unavailable="{$text.unavailable}"
        data-captcha-provider="{$captcha.provider}"
        data-captcha-site-key="{$captcha.siteKey}"
        data-captcha-action="{$captcha.action}"
    >
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        {if $referrerId !== ''}<input type="hidden" name="referrer_id" value="{$referrerId}">{/if}
        <p>
            <label for="register-username">{$text.username}</label>
            <input
                id="register-username"
                name="username"
                type="text"
                value="{$username}"
                autocomplete="username"
                minlength="4"
                maxlength="24"
                pattern="[A-Za-z0-9]+"
                required
            >
            <span
                id="register-username-status"
                class="register-field-status"
                aria-live="polite"
            ></span>
        </p>
        <p>
            <label for="register-email">{$text.email}</label>
            <input
                id="register-email"
                name="email"
                type="email"
                value="{$email}"
                autocomplete="email"
                maxlength="254"
                required
            >
            <span id="register-email-status" class="register-field-status" aria-live="polite"></span>
        </p>
        <p>
            <label for="register-password">{$text.password}</label>
            <input
                id="register-password"
                name="password"
                type="password"
                autocomplete="new-password"
                minlength="6"
                maxlength="{$passwordMaximumLength}"
                required
            >
        </p>
        <p>
            <label for="register-password-confirm">{$text.confirmPassword}</label>
            <input
                id="register-password-confirm"
                name="password_confirm"
                type="password"
                autocomplete="new-password"
                minlength="6"
                maxlength="{$passwordMaximumLength}"
                required
            >
        </p>
        {if $captcha.required}
            {if $captcha.provider === 'inbuilt'}
                <p><img id="register-captcha-image" src="{$captchaUrl}" alt="{$text.captcha}" width="180" height="56"></p>
                <p>
                    <label for="register-captcha">{$text.captcha}</label>
                    <input id="register-captcha" name="captcha" type="text" autocomplete="off" pattern="[A-HJ-NP-Za-hj-np-z2-9]{literal}{6}{/literal}" maxlength="6" required>
                    <button id="register-captcha-refresh" type="button">{$text.refreshCaptcha}</button>
                </p>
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
    </form>
</main>
