<div class="container">
    <div class="row">
        <div class="page-subbody mt-0">
            <div class="col-12 col-md-10 col-lg-7 col-xl-6 mx-auto">
                <div class="card-body">
                    {if $hasErrors}
                        <ul class="auth-errors alert alert-danger" role="alert">
                            {foreach $errors as $error}<li>{$error}</li>{/foreach}
                        </ul>
                    {/if}
                    {if $message}
                        <p class="alert alert-success" role="status">{$message}</p>
                    {/if}
                    <p
                        id="auth-login-status"
                        class="auth-field-status text-center"
                        role="alert"
                        aria-live="polite"
                    ></p>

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

                        <div class="input-group p-0 flex-row mb-3">
                            <label class="input-group-text auth-input-label" for="auth-username">
                                {$text.username}
                            </label>
                            <input
                                class="form-control"
                                id="auth-username"
                                name="username"
                                type="text"
                                value="{$username}"
                                autocomplete="username"
                                minlength="4"
                                maxlength="32"
                                required
                            >
                        </div>

                        <div class="input-group p-0 flex-row mb-3">
                            <label class="input-group-text auth-input-label" for="auth-password">
                                {$text.password}
                            </label>
                            <input
                                class="form-control"
                                id="auth-password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                minlength="6"
                                maxlength="{$passwordMaximumLength}"
                                required
                            >
                        </div>

                        {if $rememberAvailable}
                            <div class="form-check auth-remember mb-3">
                                <input
                                    class="form-check-input"
                                    id="auth-remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    {if $remember}checked{/if}
                                >
                                <label class="form-check-label" for="auth-remember">
                                    {$text.rememberMe}
                                </label>
                            </div>
                        {/if}

                        {if $captcha.required && $captcha.provider === 'inbuilt'}
                            <div class="input-group mt-3 auth-captcha">
                                <span class="input-group-text w-100 text-center d-block">
                                    <img
                                        id="auth-captcha-image"
                                        class="img-fluid pe-none user-select-none"
                                        src="{$captchaUrl}"
                                        alt="{$text.captcha}"
                                        width="180"
                                        height="56"
                                    >
                                </span>
                                <div class="input-group p-0 flex-row ms-0 flex-grow-1">
                                    <button
                                        id="auth-captcha-refresh"
                                        class="input-group-text auth-captcha-refresh"
                                        type="button"
                                    >{$text.refreshCaptcha}</button>
                                    <input
                                        class="form-control captcha-input border-0"
                                        id="auth-captcha"
                                        name="captcha"
                                        type="text"
                                        autocomplete="off"
                                        placeholder="{$text.captcha}"
                                        pattern="[A-HJ-NP-Z2-9]{literal}{6}{/literal}"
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
                        {if $hasRecovery}
                            <p class="text-center mt-3 mb-0">
                                <a href="{$recoveryUrl}">{$text.forgotPassword}</a>
                            </p>
                        {/if}
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
