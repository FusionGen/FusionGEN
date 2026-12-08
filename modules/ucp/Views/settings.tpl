<main class="ucp-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <p id="ucp-global-status" role="status" aria-live="polite">{$message}</p>

            <form
                id="ucp-profile-form"
                data-csrf-url="{$csrfUrl}"
                action="{$profileUrl}"
                method="post"
                data-unavailable="{$text.unavailable}"
                data-saved="{$text.changesSaved}"
                data-ok="{$text.confirm}"
            >
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <label for="ucp-username">{$text.username}</label>
                    <input
                        id="ucp-username"
                        type="text"
                        value="{$username}"
                        autocomplete="username"
                        readonly
                    >
                </p>
                <p>
                    <label for="ucp-nickname">{$text.nickname}</label>
                    <input
                        id="ucp-nickname"
                        name="nickname"
                        type="text"
                        value="{$nickname}"
                        minlength="4"
                        maxlength="24"
                        pattern="[A-Za-z0-9]+"
                        required
                    >
                    <span id="ucp-nickname-error" role="alert"></span>
                </p>
                <p>
                    <label for="ucp-location">{$text.location}</label>
                    <input
                        id="ucp-location"
                        name="location"
                        type="text"
                        value="{$location}"
                        maxlength="32"
                    >
                    <span id="ucp-location-error" role="alert"></span>
                </p>
                {if $showLanguageChooser}
                    <p>
                        <label for="ucp-locale">{$text.websiteLanguage}</label>
                        <select id="ucp-locale" name="locale" required>
                            {foreach $locales as $locale}
                                <option
                                    value="{$locale.code}"
                                    {if $locale.selected}selected{/if}
                                >{$locale.label}</option>
                            {/foreach}
                        </select>
                        <span id="ucp-locale-error" role="alert"></span>
                    </p>
                {/if}
                <button type="submit">{$text.changeInformation}</button>
            </form>

            <form
                id="ucp-password-form"
                data-csrf-url="{$csrfUrl}"
                action="{$passwordUrl}"
                method="post"
                data-unavailable="{$text.unavailable}"
                data-ok="{$text.confirm}"
            >
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <label for="ucp-current-password">{$text.currentPassword}</label>
                    <input
                        id="ucp-current-password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        minlength="6"
                        maxlength="{$passwordMaximumLength}"
                        required
                    >
                    <span id="ucp-current_password-error" role="alert"></span>
                </p>
                <p>
                    <label for="ucp-new-password">{$text.newPassword}</label>
                    <input
                        id="ucp-new-password"
                        name="new_password"
                        type="password"
                        autocomplete="new-password"
                        minlength="6"
                        maxlength="{$passwordMaximumLength}"
                        required
                    >
                    <span id="ucp-new_password-error" role="alert"></span>
                </p>
                <p>
                    <label for="ucp-new-password-confirm">{$text.confirmPassword}</label>
                    <input
                        id="ucp-new-password-confirm"
                        name="new_password_confirm"
                        type="password"
                        autocomplete="new-password"
                        minlength="6"
                        maxlength="{$passwordMaximumLength}"
                        required
                    >
                    <span id="ucp-new_password_confirm-error" role="alert"></span>
                </p>
                {if $totpEnabled}
                    <p>
                        <label for="ucp-password-totp">{$text.totpCode}</label>
                        <input
                            id="ucp-password-totp"
                            name="totp_code"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]{literal}{6}{/literal}"
                            maxlength="6"
                            required
                        >
                        <small>{$text.totpStepUpDescription}</small>
                        <span id="ucp-totp_code-error" role="alert"></span>
                    </p>
                {/if}
                <button type="submit">{$text.changePassword}</button>
            </form>

            <form
                id="ucp-account-export-form"
                action="{$exportUrl}"
                method="post"
            >
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <h2>{$text.exportAccountDataHeading}</h2>
                <p>{$text.exportAccountDataDescription}</p>
                <p>
                    <label for="ucp-export-current-password">
                        {$text.currentPassword}
                    </label>
                    <input
                        id="ucp-export-current-password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        minlength="6"
                        maxlength="{$passwordMaximumLength}"
                        required
                    >
                </p>
                {if $totpEnabled}
                    <p>
                        <label for="ucp-export-totp">{$text.totpCode}</label>
                        <input
                            id="ucp-export-totp"
                            name="totp_code"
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
                <button type="submit">{$text.exportAccountDataButton}</button>
            </form>

            <form
                id="ucp-delete-account-form"
                data-csrf-url="{$csrfUrl}"
                class="ucp-danger-zone"
                action="{$deleteUrl}"
                method="post"
                data-unavailable="{$text.unavailable}"
                data-confirm-title="{$text.deleteAccountConfirmTitle}"
                data-confirm-text="{$text.deleteAccountConfirmText}"
                data-confirm-button="{$text.deleteAccountConfirmButton}"
                data-cancel="{$text.cancel}"
                data-ok="{$text.confirm}"
            >
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <h2>{$text.deleteAccountHeading}</h2>
                <p class="ucp-danger-description">{$text.deleteAccountDescription}</p>
                <p class="ucp-danger-warning">{$text.deleteAccountWarning}</p>
                <p>
                    <label for="ucp-delete-current-password">{$text.currentPassword}</label>
                    <input
                        id="ucp-delete-current-password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        minlength="6"
                        maxlength="{$passwordMaximumLength}"
                        required
                    >
                    <span id="ucp-delete-current_password-error" role="alert"></span>
                </p>
                <p>
                    <label for="ucp-delete-username">
                        {$text.deleteAccountConfirmationLabel}
                    </label>
                    <input
                        id="ucp-delete-username"
                        name="username_confirmation"
                        type="text"
                        autocomplete="off"
                        maxlength="32"
                        required
                    >
                    <span id="ucp-delete-username_confirmation-error" role="alert"></span>
                </p>
                {if $totpEnabled}
                    <p>
                        <label for="ucp-delete-totp">{$text.totpCode}</label>
                        <input
                            id="ucp-delete-totp"
                            name="totp_code"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]{literal}{6}{/literal}"
                            maxlength="6"
                            required
                        >
                        <small>{$text.totpStepUpDescription}</small>
                        <span id="ucp-delete-totp_code-error" role="alert"></span>
                    </p>
                {/if}
                <span id="ucp-accountDeletion-error" role="alert"></span>
                <button class="ucp-danger-button" type="submit">
                    {$text.deleteAccount}
                </button>
            </form>
        </section>
    </div>
</main>
