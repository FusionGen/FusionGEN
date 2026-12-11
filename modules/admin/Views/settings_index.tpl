<header class="admin-page-header">
    <div>
        <h1>{lang('settingsHeading', 'admin')}</h1>
    </div>
</header>
{if $hasMessage}
    <p class="alert alert-success admin-status" role="status">{$message}</p>
{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}
            <p>{$error}</p>
        {/foreach}
    </div>
{/if}

<section class="card admin-card mb-3" id="settings-connections">
    <h2>{lang('connectionsProtectionTitle', 'admin')}</h2>
    <p>{lang('connectionsProtectionHelp', 'admin')}</p>
    <form class="admin-form" action="{$connectionsAction}" method="post" data-ajax-refresh="none">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="confirm" value="encrypt">
        <p><label>{lang('totpCode', 'admin')}<input type="text" name="totp_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9][0-9][0-9][0-9][0-9][0-9]" maxlength="6"></label></p>
        <button class="btn btn-primary" type="submit">{lang('connectionsProtectionAction', 'admin')}</button>
    </form>
</section>
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#settings-website" type="button" role="tab">{lang('websiteSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-mail" type="button" role="tab">{lang('smtpSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-performance" type="button" role="tab">{lang('performanceSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-social" type="button" role="tab">{lang('socialSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-cdn" type="button" role="tab">{lang('cdnSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-security" type="button" role="tab">{lang('securitySettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-language" type="button" role="tab">{lang('languageSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-maintenance" type="button" role="tab">{lang('maintenanceSettings', 'admin')}</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings-slider" type="button" role="tab">{lang('sliderSettings', 'admin')}</button></li>
</ul>
<div class="tab-content">
        <section class="card admin-card tab-pane fade show active" id="settings-website" role="tabpanel">
            <h2>{lang('websiteSettings', 'admin')}</h2>
            <form class="admin-form" action="{$websiteAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <label>{lang('siteTitle', 'admin')}
                        <input name="title" type="text" value="{$settings.site.title}" maxlength="255" required>
                    </label>
                </p>
                <p>
                    <label>{lang('siteDescription', 'admin')}
                        <textarea name="description" maxlength="1000">{$settings.site.description}</textarea>
                    </label>
                </p>
                <p>
                    <label>{lang('serverName', 'admin')}
                        <input name="server_name" type="text" value="{$settings.site.serverName}" maxlength="255">
                    </label>
                </p>
                <p>
                    <label>{lang('realmlist', 'admin')}
                        <input name="realmlist" type="text" value="{$settings.site.realmlist}" maxlength="255">
                    </label>
                </p>
                <p>
                    <label>{lang('keywords', 'admin')}
                        <input name="keywords" type="text" value="{$settings.site.keywords}" maxlength="1000">
                    </label>
                </p>
                <p>
                    <label>{lang('analytics', 'admin')}
                        <input name="analytics" type="text" value="{$settings.site.analytics}" maxlength="23" pattern="G-[A-Za-z0-9]{ldelim}6,20{rdelim}" placeholder="G-XXXXXXXXXX">
                    </label>
                    <small>{lang('analyticsConsentHelp', 'admin')}</small>
                </p>
                <p>
                    <label>{lang('voteReminderImage', 'admin')}
                        <input name="vote_reminder_image" type="text" value="{$settings.site.voteReminderImage}" maxlength="2048">
                    </label>
                </p>
                <p>
                    <label>{lang('maxExpansion', 'admin')}
                        <input type="number" name="max_expansion" value="{$settings.site.maxExpansion}" min="0" max="11" required>
                    </label>
                </p>
                <p>
                    <label>{lang('itemDataApi', 'admin')}
                        <input type="url" name="api_item_data" value="{$settings.site.itemDataApi}" maxlength="2048" required>
                    </label>
                </p>
                <p>
                    <label>{lang('reminderIntervalHours', 'admin')}
                        <input type="number" name="reminder_interval" value="{$settings.site.reminderIntervalHours}" min="1" max="8760" required>
                    </label>
                </p>
                <p>
                    <input type="hidden" name="vote_reminder" value="0">
                    <label><input type="checkbox" name="vote_reminder" value="1"{if $settings.site.voteReminder} checked{/if}> {lang('voteReminder', 'admin')}</label>
                </p>
                <p>
                    <input type="hidden" name="has_smtp" value="0">
                    <label><input type="checkbox" name="has_smtp" value="1"{if $settings.site.hasSmtp} checked{/if}> {lang('enableEmail', 'admin')}</label>
                </p>
                <button type="submit">{lang('saveWebsiteSettings', 'admin')}</button>
            </form>
        </section>

        <section class="card admin-card tab-pane fade" id="settings-mail" role="tabpanel">
            <h2>{lang('smtpSettings', 'admin')}</h2>
            <form class="admin-form" action="{$mailAction}" method="post" autocomplete="off" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <input type="hidden" name="use_own_smtp_settings" value="0">
                    <label>
                        <input type="checkbox" name="use_own_smtp_settings" value="1"{if $settings.mail.useOwnSmtpSettings} checked{/if}>
                        {lang('useOwnSmtpSettings', 'admin')}
                    </label>
                </p>
                <p>
                    <label>{lang('smtpSender', 'admin')}
                        <input type="email" name="sender" value="{$settings.mail.sender}" maxlength="254">
                    </label>
                </p>
                <p>
                    <label>{lang('smtpProtocol', 'admin')}
                        <select name="protocol">
                            <option value="mail"{if $settings.mail.protocol === 'mail'} selected{/if}>mail</option>
                            <option value="sendmail"{if $settings.mail.protocol === 'sendmail'} selected{/if}>sendmail</option>
                            <option value="smtp"{if $settings.mail.protocol === 'smtp'} selected{/if}>SMTP</option>
                        </select>
                    </label>
                </p>
                <p>
                    <label>{lang('smtpHost', 'admin')}
                        <input name="host" type="text" value="{$settings.mail.host}" maxlength="253">
                    </label>
                </p>
                <p>
                    <label>{lang('smtpUser', 'admin')}
                        <input name="username" type="text" value="{$settings.mail.username}" maxlength="254">
                    </label>
                </p>
                <p>
                    <label>{lang('smtpPassword', 'admin')}
                        <input type="password" name="password" maxlength="255" autocomplete="new-password">
                    </label>
                    <small>{lang('passwordUnchangedWhenEmpty', 'admin')}</small>
                </p>
                <p>
                    <label>{lang('smtpPort', 'admin')}
                        <input type="number" name="port" value="{$settings.mail.port}" min="1" max="65535" required>
                    </label>
                </p>
                <p>
                    <label>{lang('smtpCrypto', 'admin')}
                        <select name="crypto">
                            <option value=""{if $settings.mail.crypto === ''} selected{/if}>{lang('none', 'admin')}</option>
                            <option value="tls"{if $settings.mail.crypto === 'tls'} selected{/if}>TLS</option>
                            <option value="ssl"{if $settings.mail.crypto === 'ssl'} selected{/if}>SSL</option>
                        </select>
                    </label>
                </p>
                <p>
                    <input type="hidden" name="debug" value="0">
                    <label><input type="checkbox" name="debug" value="1"{if $settings.mail.debug|default:false} checked{/if}> {lang('smtpDebug', 'admin')}</label>
                    <small>{lang('smtpDebugHelp', 'admin')}</small>
                    <a href="{$mailDebugLogsUrl}">{lang('smtpDebugLogs', 'admin')}</a>
                </p>
                <button type="submit">{lang('saveSmtpSettings', 'admin')}</button>
            </form>
            <p class="mt-3">{lang('smtpTestHelp', 'admin')}</p>
            <button type="button" class="btn btn-secondary" data-smtp-test
                data-url="{$mailTestAction}" data-token-url="{$mailTestTokenUrl}"
                data-recipient="{$mailTestRecipient}"
                data-title="{lang('smtpTestTitle', 'admin')}"
                data-label="{lang('smtpTestRecipient', 'admin')}"
                data-send="{lang('smtpTestSend', 'admin')}"
                data-cancel="{lang('cancel', 'admin')}"
                data-invalid="{lang('smtpTestInvalidEmail', 'admin')}"
                data-failed="{lang('smtpTestFailed', 'admin')}"
                data-uncertain="{lang('smtpTestUncertain', 'admin')}"
            >{lang('smtpTestButton', 'admin')}</button>
        </section>

        <section class="card admin-card tab-pane fade" id="settings-performance" role="tabpanel">
            <h2>{lang('performanceSettings', 'admin')}</h2>
            <form class="admin-form" action="{$performanceAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <input type="hidden" name="cache_enabled" value="0">
                    <label><input type="checkbox" name="cache_enabled" value="1"{if $settings.site.cacheEnabled} checked{/if}> {lang('enableCache', 'admin')}</label>
                    <small>{lang('cacheScopeHelp', 'admin')}</small>
                </p>
                <p>
                    <input type="hidden" name="disable_visitor_graph" value="0">
                    <label>
                        <input
                            type="checkbox"
                            name="disable_visitor_graph"
                            value="1"
                            {if $settings.site.disableVisitorGraph}checked{/if}
                        >
                        {lang('disableVisitorGraph', 'admin')}
                    </label>
                </p>
                <p>
                    <input type="hidden" name="minify_css" value="0">
                    <label><input type="checkbox" name="minify_css" value="1"{if $settings.site.minifyCss|default:false} checked{/if}> {lang('enableCssMinify', 'admin')}</label>
                </p>
                <p>
                    <input type="hidden" name="minify_js" value="0">
                    <label><input type="checkbox" name="minify_js" value="1"{if $settings.site.minifyJs|default:false} checked{/if}> {lang('enableJsMinify', 'admin')}</label>
                    <small>{lang('minifyHelp', 'admin')}</small>
                </p>
                <button type="submit">{lang('savePerformanceSettings', 'admin')}</button>
            </form>
        </section>

        <section class="card admin-card tab-pane fade" id="settings-social" role="tabpanel">
            <h2>{lang('socialSettings', 'admin')}</h2>
            <form class="admin-form" action="{$socialAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p><label>{lang('facebookUrl', 'admin')} <input type="url" name="facebook_url" value="{$settings.site.facebookUrl}" maxlength="2048"></label></p>
                <p><label>{lang('twitterUrl', 'admin')} <input type="url" name="twitter_url" value="{$settings.site.twitterUrl}" maxlength="2048"></label></p>
                <p><label>{lang('youtubeUrl', 'admin')} <input type="url" name="youtube_url" value="{$settings.site.youtubeUrl}" maxlength="2048"></label></p>
                <p><label>{lang('discordUrl', 'admin')} <input type="url" name="discord_url" value="{$settings.site.discordUrl}" maxlength="2048"></label></p>
                <p>
                    <label>{lang('instagramUrl', 'admin')} <input type="url" name="instagram_url" value="{$settings.site.instagramUrl}" maxlength="2048" placeholder="https://www.instagram.com/username/"></label>
                    <small>{lang('instagramUrlHelp', 'admin')}</small>
                </p>
                <button type="submit">{lang('saveSocialSettings', 'admin')}</button>
            </form>
        </section>

        <section class="card admin-card tab-pane fade" id="settings-cdn" role="tabpanel">
            <h2>{lang('cdnSettings', 'admin')}</h2>
            <form class="admin-form" action="{$cdnAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <input type="hidden" name="cdn_enabled" value="0">
                    <label><input type="checkbox" name="cdn_enabled" value="1"{if $settings.site.cdnEnabled} checked{/if}> {lang('enableCdn', 'admin')}</label>
                    <small>{lang('cdnScopeHelp', 'admin')}</small>
                </p>
                <p>
                    <label>{lang('cdnUrl', 'admin')}
                        <input type="url" name="cdn_url" value="{$settings.site.cdnUrl}" maxlength="2048">
                    </label>
                </p>
                <button type="submit">{lang('saveCdnSettings', 'admin')}</button>
            </form>
        </section>

        <section class="card admin-card tab-pane fade" id="settings-security" role="tabpanel">
            <h2>{lang('securitySettings', 'admin')}</h2>
            <form class="admin-form" action="{$securityAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <input type="hidden" name="use_captcha" value="0">
                    <label><input type="checkbox" name="use_captcha" value="1"{if $settings.site.useCaptcha} checked{/if}> {lang('useCaptcha', 'admin')}</label>
                </p>
                <p>
                    <label>{lang('captchaProvider', 'admin')}
                        <select name="captcha_provider" data-captcha-provider required>
                            <option value="fusion_captcha"{if $settings.site.captchaProvider === 'fusion_captcha'} selected{/if}>FusionCaptcha</option>
                            <option value="inbuilt"{if $settings.site.captchaProvider === 'inbuilt'} selected{/if}>{lang('captchaProviderInbuilt', 'admin')}</option>
                            <option value="recaptcha_v2"{if $settings.site.captchaProvider === 'recaptcha_v2'} selected{/if}>Google reCAPTCHA v2</option>
                            <option value="recaptcha_v3"{if $settings.site.captchaProvider === 'recaptcha_v3'} selected{/if}>Google reCAPTCHA v3</option>
                            <option value="turnstile"{if $settings.site.captchaProvider === 'turnstile'} selected{/if}>Cloudflare Turnstile</option>
                        </select>
                    </label>
                </p>
                <p data-captcha-providers="fusion_captcha recaptcha_v2 turnstile"{if $settings.site.captchaProvider !== 'fusion_captcha' && $settings.site.captchaProvider !== 'recaptcha_v2' && $settings.site.captchaProvider !== 'turnstile'} hidden{/if}>
                    <label>{lang('captchaTheme', 'admin')}
                        <select name="captcha_theme" required{if $settings.site.captchaProvider !== 'fusion_captcha' && $settings.site.captchaProvider !== 'recaptcha_v2' && $settings.site.captchaProvider !== 'turnstile'} disabled{/if}>
                            <option value="auto"{if $settings.site.captchaTheme === 'auto'} selected{/if}>{lang('automatic', 'admin')}</option>
                            <option value="light"{if $settings.site.captchaTheme === 'light'} selected{/if}>{lang('captchaThemeLight', 'admin')}</option>
                            <option value="dark"{if $settings.site.captchaTheme === 'dark'} selected{/if}>{lang('captchaThemeDark', 'admin')}</option>
                        </select>
                    </label>
                </p>
                <fieldset data-captcha-providers="recaptcha_v2 recaptcha_v3"{if $settings.site.captchaProvider !== 'recaptcha_v2' && $settings.site.captchaProvider !== 'recaptcha_v3'} hidden disabled{/if}>
                    <legend>Google reCAPTCHA</legend>
                    <p><label>{lang('captchaSiteKey', 'admin')} <input name="recaptcha_site_key" type="text" value="{$settings.site.recaptchaSiteKey}" maxlength="255"></label></p>
                    <p>
                        <label>{lang('captchaSecretKey', 'admin')} <input type="password" name="recaptcha_secret_key" maxlength="255" autocomplete="new-password"></label>
                        {if $settings.site.hasRecaptchaSecret}<small>{lang('passwordUnchangedWhenEmpty', 'admin')}</small>{/if}
                    </p>
                    <p data-captcha-providers="recaptcha_v3"{if $settings.site.captchaProvider !== 'recaptcha_v3'} hidden{/if}><label>{lang('recaptchaMinimumScore', 'admin')} <input type="number" name="recaptcha_minimum_score" value="{$settings.site.recaptchaMinimumScore}" min="1" max="100" required{if $settings.site.captchaProvider !== 'recaptcha_v3'} disabled{/if}></label></p>
                </fieldset>
                <fieldset data-captcha-providers="turnstile"{if $settings.site.captchaProvider !== 'turnstile'} hidden disabled{/if}>
                    <legend>Cloudflare Turnstile</legend>
                    <p><label>{lang('captchaSiteKey', 'admin')} <input name="turnstile_site_key" type="text" value="{$settings.site.turnstileSiteKey}" maxlength="255"></label></p>
                    <p>
                        <label>{lang('captchaSecretKey', 'admin')} <input type="password" name="turnstile_secret_key" maxlength="255" autocomplete="new-password"></label>
                        {if $settings.site.hasTurnstileSecret}<small>{lang('passwordUnchangedWhenEmpty', 'admin')}</small>{/if}
                    </p>
                </fieldset>
                <fieldset data-captcha-providers="fusion_captcha"{if $settings.site.captchaProvider !== 'fusion_captcha'} hidden disabled{/if}>
                    <legend>FusionCaptcha</legend>
                    <p><label>{lang('fusionCaptchaDifficulty', 'admin')} <input type="number" name="fusion_captcha_difficulty" value="{$settings.site.fusionCaptchaDifficulty}" min="12" max="24" required></label></p>
                    <p><label>{lang('fusionCaptchaChallengeTtl', 'admin')} <input type="number" name="fusion_captcha_challenge_ttl" value="{$settings.site.fusionCaptchaChallengeTtl}" min="30" max="600" required></label></p>
                    <p><label>{lang('fusionCaptchaTokenTtl', 'admin')} <input type="number" name="fusion_captcha_token_ttl" value="{$settings.site.fusionCaptchaTokenTtl}" min="30" max="600" required></label></p>
                    <p><label>{lang('fusionCaptchaChallengesPerMinute', 'admin')} <input type="number" name="fusion_captcha_challenges_per_minute" value="{$settings.site.fusionCaptchaChallengesPerMinute}" min="1" max="120" required></label></p>
                    <p><label>{lang('fusionCaptchaRedeemsPerMinute', 'admin')} <input type="number" name="fusion_captcha_redeems_per_minute" value="{$settings.site.fusionCaptchaRedeemsPerMinute}" min="1" max="240" required></label></p>
                </fieldset>
                <p>
                    <label>{lang('captchaAttempts', 'admin')}
                        <input type="number" name="captcha_attempts" value="{$settings.site.captchaAttempts}" min="1" max="100" required>
                    </label>
                </p>
                <p>
                    <label>{lang('blockAttempts', 'admin')}
                        <input type="number" name="block_attempts" value="{$settings.site.blockAttempts}" min="1" max="100" required>
                    </label>
                </p>
                <p>
                    <label>{lang('blockDuration', 'admin')}
                        <input type="number" name="block_duration" value="{$settings.site.blockDuration}" min="1" max="10080" required>
                    </label>
                </p>
                <button type="submit">{lang('saveSecuritySettings', 'admin')}</button>
            </form>
        </section>
        <section class="card admin-card tab-pane fade" id="settings-language" role="tabpanel">
            <h2>{lang('languageSettings', 'admin')}</h2>
            <form class="admin-form" action="{$languageAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <label>{lang('defaultLocale', 'admin')}
                        <select name="default_locale">
                            {foreach ['en', 'fr', 'es', 'ro', 'de'] as $locale}
                                <option value="{$locale}"{if $settings.site.defaultLocale === $locale} selected{/if}>{$locale}</option>
                            {/foreach}
                        </select>
                    </label>
                </p>
                <button type="submit">{lang('saveLanguageSettings', 'admin')}</button>
            </form>
        </section>
        <section class="card admin-card tab-pane fade" id="settings-maintenance" role="tabpanel">
            <h2>{lang('maintenanceSettings', 'admin')}</h2>
            <form class="admin-form" action="{$maintenanceAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <input type="hidden" name="maintenance_enabled" value="0">
                    <label>
                        <input
                            type="checkbox"
                            name="maintenance_enabled"
                            value="1"
                            {if $settings.site.maintenanceEnabled}checked{/if}
                        >
                        {lang('maintenanceEnabled', 'admin')}
                    </label>
                </p>
                <p>
                    <label>{lang('maintenanceHeadline', 'admin')}
                        <input name="maintenance_headline" type="text" value="{$settings.site.maintenanceHeadline}" maxlength="120" required>
                    </label>
                </p>
                <p>
                    <label>{lang('maintenanceHeadlineSize', 'admin')}
                        <input type="number" name="maintenance_headline_size" value="{$settings.site.maintenanceHeadlineSize}" min="20" max="120" required>
                    </label>
                </p>
                <p>
                    <label>{lang('maintenanceText', 'admin')}
                        <textarea name="maintenance_text" maxlength="5000" required>{$settings.site.maintenanceText}</textarea>
                    </label>
                </p>
                <button type="submit">{lang('saveMaintenanceSettings', 'admin')}</button>
            </form>
        </section>
        <section class="card admin-card tab-pane fade" id="settings-slider" role="tabpanel">
            <h2>{lang('sliderSettings', 'admin')}</h2>
            <form class="admin-form" action="{$sliderAction}" method="post" data-ajax-refresh="none">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <input type="hidden" name="slider_enabled" value="0">
                    <label><input type="checkbox" name="slider_enabled" value="1"{if $settings.site.sliderEnabled} checked{/if}> {lang('sliderEnabled', 'admin')}</label>
                </p>
                <p>
                    <label>{lang('sliderInterval', 'admin')}
                        <input type="number" name="slider_interval" value="{$settings.site.sliderInterval}" min="1000" max="120000" required>
                    </label>
                </p>
                <button type="submit">{lang('saveSliderSettings', 'admin')}</button>
            </form>
        </section>
</div>
