<main class="ucp-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <p id="ucp-security-status" role="status" aria-live="polite">{$message}</p>

            <div class="ucp-security-tabs" role="tablist" aria-label="{$text.security}" hidden></div>
            <div id="security-2fa" data-security-panel="{$text.tabTwoFactor}">
                {if ! $supported}
                    <p role="alert">{$text.totpUnsupported}</p>
                {elseif $enabled}
                    <p>{$text.totpEnabledDescription}</p>
                    <form
                        id="ucp-totp-disable-form"
                        data-totp-form
                        action="{$disableUrl}"
                        method="post"
                        data-unavailable="{$text.unavailable}"
                    >
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <p>
                            <label>
                                {$text.currentPassword}
                                <input
                                    name="current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    minlength="6"
                                    maxlength="{$passwordMaximumLength}"
                                    required
                                >
                            </label>
                        </p>
                        <p>
                            <label>
                                {$text.totpCode}
                                <input
                                    name="code"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    pattern="[0-9]{literal}{6}{/literal}"
                                    maxlength="6"
                                    required
                                >
                            </label>
                        </p>
                        <p id="ucp-security-error" role="alert"></p>
                        <button type="submit">{$text.totpDisable}</button>
                    </form>

                    <section class="ucp-security-section">
                        <h2>{$text.recoveryCodesHeading}</h2>
                        <p>{$text.regenerateRecoveryCodesDescription}</p>
                        {if $remainingRecoveryCodes === null}
                            <p role="alert">{$text.recoveryCodesUnavailable}</p>
                        {else}
                            <p>{$remainingRecoveryCodesText}</p>
                            <form
                                data-totp-form
                                action="{$regenerateRecoveryCodesUrl}"
                                method="post"
                                data-unavailable="{$text.unavailable}"
                            >
                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <p>
                                    <label>
                                        {$text.currentPassword}
                                        <input
                                            name="current_password"
                                            type="password"
                                            autocomplete="current-password"
                                            minlength="6"
                                            maxlength="{$passwordMaximumLength}"
                                            required
                                        >
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        {$text.totpCode}
                                        <input
                                            name="code"
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="one-time-code"
                                            pattern="[0-9]{literal}{6}{/literal}"
                                            maxlength="6"
                                            required
                                        >
                                    </label>
                                </p>
                                <p data-totp-error role="alert"></p>
                                <button type="submit">{$text.regenerateRecoveryCodes}</button>
                            </form>
                        {/if}
                    </section>
                {else}
                    <p>{$text.totpSetupDescription}</p>
                    <p>
                        <strong>{$text.totpManualKey}</strong>
                        <code>{$manualKey}</code>
                    </p>
                    {if $totpQrCodeUrl}
                        <figure class="ucp-totp-qr">
                            <img
                                src="{$totpQrCodeUrl}"
                                alt="{$text.totpQrCode}"
                                width="240"
                                height="240"
                            >
                            <figcaption>{$text.totpQrInstructions}</figcaption>
                        </figure>
                    {/if}
                    <p><a href="{$otpauthUri}">{$text.totpOpenAuthenticator}</a></p>
                    <form
                        id="ucp-totp-enable-form"
                        data-totp-form
                        action="{$enableUrl}"
                        method="post"
                        data-unavailable="{$text.unavailable}"
                    >
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <p>
                            <label>
                                {$text.currentPassword}
                                <input
                                    name="current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    minlength="6"
                                    maxlength="{$passwordMaximumLength}"
                                    required
                                >
                            </label>
                        </p>
                        <p>
                            <label>
                                {$text.totpCode}
                                <input
                                    name="code"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    pattern="[0-9]{literal}{6}{/literal}"
                                    maxlength="6"
                                    required
                                >
                            </label>
                        </p>
                        <p data-totp-error role="alert"></p>
                        <button type="submit">{$text.totpEnable}</button>
                    </form>
                {/if}
            </div>

            {if $emailOptions}
                <section class="ucp-security-section" id="security-emails" data-security-panel="{$text.tabEmails}">
                    <h2>{$text.securityEmails}</h2>
                    <p>{$text.securityEmailsHelp}</p>
                    <form action="{$emailSettingsUrl}" method="post">
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <div class="ucp-email-options">
                            {foreach $emailOptions as $option}
                                <label>
                                    <input type="hidden" name="emails[{$option.key}]" value="0">
                                    <input type="checkbox" name="emails[{$option.key}]" value="1"{if $option.checked} checked{/if}>
                                    <span>{$option.label}</span>
                                </label>
                            {/foreach}
                        </div>
                        <p><label>{$text.currentPassword}<input name="current_password" type="password" maxlength="{$passwordMaximumLength}" autocomplete="current-password" required></label></p>
                        {if $enabled}
                            <p><label>{$text.totpCode}<input name="totp_code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{literal}{6}{/literal}" maxlength="6" required></label></p>
                        {/if}
                        <button type="submit">{$text.save}</button>
                    </form>
                </section>
            {/if}

            <section class="ucp-security-section" id="security-sessions" data-security-panel="{$text.tabSessions}">
                <h2>{$text.activeSessions}</h2>
                <p>{$text.activeSessionsDescription}</p>
                {if $enabled}
                    <p>
                        <label for="ucp-session-totp">{$text.totpCode}</label>
                        <input
                            id="ucp-session-totp"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]{literal}{6}{/literal}"
                            maxlength="6"
                            required
                        >
                        <small>{$text.totpStepUpDescription}</small>
                    </p>
                {/if}
                {if ! $sessionRegistryAvailable}
                    <p role="alert">{$text.sessionsUnavailable}</p>
                {elseif $deviceSessions}
                    <div class="ucp-table-scroll">
                        <table class="ucp-session-table">
                            <thead>
                                <tr>
                                    <th>{$text.sessionDevice}</th>
                                    <th>{$text.sessionIp}</th>
                                    <th>{$text.sessionCreated}</th>
                                    <th>{$text.sessionLastSeen}</th>
                                    <th>{$text.sessionExpires}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {foreach $deviceSessions as $deviceSession}
                                    <tr>
                                        <td>
                                            <strong>
                                                {if $deviceSession.device}
                                                    {$deviceSession.device}
                                                {else}
                                                    {$text.unknownDevice}
                                                {/if}
                                            </strong>
                                            <small>
                                                {if $deviceSession.current}
                                                    {$text.currentSession}
                                                {elseif $deviceSession.persistent}
                                                    {$text.rememberedDevice}
                                                {else}
                                                    {$text.temporarySession}
                                                {/if}
                                            </small>
                                        </td>
                                        <td>{if $deviceSession.ip}{$deviceSession.ip}{else}{$text.unknownIp}{/if}</td>
                                        <td><time datetime="{$deviceSession.createdAt}">{$deviceSession.createdAt}</time></td>
                                        <td><time datetime="{$deviceSession.lastSeenAt}">{$deviceSession.lastSeenAt}</time></td>
                                        <td><time datetime="{$deviceSession.expiresAt}">{$deviceSession.expiresAt}</time></td>
                                        <td>
                                            {if ! $deviceSession.current}
                                                <form
                                                    action="{$deviceSession.revokeUrl}"
                                                    method="post"
                                                    data-session-revoke
                                                    {if $enabled}data-totp-required{/if}
                                                    data-confirm="{$text.revokeSessionConfirm}"
                                                    data-confirm-label="{$text.confirm}"
                                                    data-cancel-label="{$text.cancel}"
                                                >
                                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                                    <button type="submit">{$text.revokeSession}</button>
                                                </form>
                                            {/if}
                                        </td>
                                    </tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                    {if $deviceSessions|count > 1}
                        <form
                            class="ucp-revoke-others"
                            action="{$revokeOtherSessionsUrl}"
                            method="post"
                            data-session-revoke
                            {if $enabled}data-totp-required{/if}
                            data-confirm="{$text.revokeOtherSessionsConfirm}"
                            data-confirm-label="{$text.confirm}"
                            data-cancel-label="{$text.cancel}"
                        >
                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                            <button type="submit">{$text.revokeOtherSessions}</button>
                        </form>
                    {/if}
                {else}
                    <p>{$text.noActiveSessions}</p>
                {/if}
            </section>

            <section class="ucp-security-section" id="security-pin" data-security-panel="{$text.tabAdminPin}">
                <h2>{$text.adminPinHeading}</h2>
                {if $hasAdminPin}
                    <p>{$text.adminPinDescription}</p>
                    <form action="{$adminPinChangeUrl}" method="post">
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <p><label>{$text.currentPassword}<input name="current_password" type="password" autocomplete="current-password" minlength="6" maxlength="{$passwordMaximumLength}" required></label></p>
                        <p><label>{$text.currentAdminPin}<input name="current_pin" type="password" autocomplete="current-password" minlength="1" maxlength="{$adminPinMaximumLength}" required></label></p>
                        <p><label>{$text.newAdminPin}<input name="new_pin" type="password" autocomplete="new-password" minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" required></label></p>
                        <p><label>{$text.confirmAdminPin}<input name="new_pin_confirm" type="password" autocomplete="new-password" minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" required></label></p>
                        <button type="submit">{$text.changeAdminPin}</button>
                    </form>

                    <details>
                        <summary>{$text.forgotAdminPin}</summary>
                        <p>{$text.forgotAdminPinDescription}</p>
                        <form action="{$adminPinResetUrl}" method="post">
                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                            <p><label>{$text.currentPassword}<input name="current_password" type="password" autocomplete="current-password" minlength="6" maxlength="{$passwordMaximumLength}" required></label></p>
                            <p><label>{$text.totpCode}<input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{literal}{6}{/literal}" maxlength="6"></label></p>
                            <p><label>{$text.newAdminPin}<input name="new_pin" type="password" autocomplete="new-password" minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" required></label></p>
                            <p><label>{$text.confirmAdminPin}<input name="new_pin_confirm" type="password" autocomplete="new-password" minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" required></label></p>
                            <button type="submit">{$text.resetAdminPin}</button>
                        </form>
                    </details>
                {else}
                    <p>{$text.adminPinFirstAccess}</p>
                {/if}
            </section>
        </section>
    </div>
</main>
