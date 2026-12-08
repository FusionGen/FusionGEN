<div class="container">
    <div class="row">
        <div class="page-subbody mt-0">
                <div class="col-12 col-md-10 col-lg-7 col-xl-6 mx-auto">
                    <div class="card-body">
                        {if $hasErrors}
                            <ul class="register-errors alert alert-danger" role="alert">
                                {foreach $errors as $error}<li>{$error}</li>{/foreach}
                            </ul>
                        {/if}
                        <p
                            id="register-registration-status"
                            class="register-field-status text-center"
                            role="alert"
                            aria-live="polite"
                        ></p>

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

                            <div class="input-group p-0 flex-row mb-3">
                                <label class="input-group-text register-input-label" for="register-username">
                                    {$text.username}
                                </label>
                                <input
                                    class="form-control"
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
                            </div>

                            <div class="input-group p-0 flex-row mb-3">
                                <label class="input-group-text register-input-label" for="register-email">
                                    {$text.email}
                                </label>
                                <input
                                    class="form-control"
                                    id="register-email"
                                    name="email"
                                    type="email"
                                    value="{$email}"
                                    autocomplete="email"
                                    maxlength="254"
                                    required
                                >
                                <span
                                    id="register-email-status"
                                    class="register-field-status"
                                    aria-live="polite"
                                ></span>
                            </div>

                            <div class="input-group p-0 flex-row mb-3">
                                <label class="input-group-text register-input-label" for="register-password">
                                    {$text.password}
                                </label>
                                <input
                                    class="form-control"
                                    id="register-password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    minlength="6"
                                    maxlength="{$passwordMaximumLength}"
                                    required
                                >
                            </div>

                            <div class="input-group p-0 flex-row mb-3">
                                <label class="input-group-text register-input-label" for="register-password-confirm">
                                    {$text.confirmPassword}
                                </label>
                                <input
                                    class="form-control"
                                    id="register-password-confirm"
                                    name="password_confirm"
                                    type="password"
                                    autocomplete="new-password"
                                    minlength="6"
                                    maxlength="{$passwordMaximumLength}"
                                    required
                                >
                            </div>

                            {if $captcha.required && $captcha.provider === 'inbuilt'}
                                <div class="input-group mt-3 register-captcha">
                                    <span class="input-group-text w-100 text-center d-block">
                                        <img
                                            id="register-captcha-image"
                                            class="img-fluid pe-none user-select-none"
                                            src="{$captchaUrl}"
                                            alt="{$text.captcha}"
                                            width="180"
                                            height="56"
                                        >
                                    </span>
                                    <div class="input-group p-0 flex-row ms-0 flex-grow-1">
                                        <button
                                            id="register-captcha-refresh"
                                            class="input-group-text register-captcha-refresh"
                                            type="button"
                                        >{$text.refreshCaptcha}</button>
                                        <input
                                            class="form-control captcha-input border-0"
                                            id="register-captcha"
                                            name="captcha"
                                            type="text"
                                            autocomplete="off"
                                            placeholder="{$text.captcha}"
                                            pattern="[A-HJ-NP-Za-hj-np-z2-9]{literal}{6}{/literal}"
                                            maxlength="6"
                                            required
                                        >
                                    </div>
                                </div>
                            {elseif $captcha.required && $captcha.provider === 'fusion_captcha'}
                                <div
                                    class="fusion-captcha mt-3"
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
                                    <button class="btn btn-link p-0" type="button" data-fusion-captcha-retry hidden>{$captcha.text.retry}</button>
                                </div>
                                <script src="{$captcha.clientUrl}" defer></script>
                            {elseif $captcha.required && $captcha.provider === 'recaptcha_v2'}
                                <div class="g-recaptcha mt-3" data-sitekey="{$captcha.siteKey}" data-theme="{$captcha.theme}"></div>
                                <script src="https://www.google.com/recaptcha/api.js?hl={$captcha.locale}" async defer></script>
                            {elseif $captcha.required && $captcha.provider === 'recaptcha_v3'}
                                <input type="hidden" name="g-recaptcha-response" data-captcha-token>
                                <script src="https://www.google.com/recaptcha/api.js?render={$captcha.siteKey}&amp;hl={$captcha.locale}" async defer></script>
                            {elseif $captcha.required && $captcha.provider === 'turnstile'}
                                <div class="cf-turnstile mt-3" data-sitekey="{$captcha.siteKey}" data-theme="{$captcha.theme}" data-action="{$captcha.action}" data-language="{$captcha.locale}"></div>
                                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                            {/if}

                            <div class="form-group text-center mt-4">
                                <button class="nice_button rounded" type="submit">{$text.submit}</button>
                            </div>
                        </form>
                    </div>
                </div>
        </div>
    </div>
</div>
