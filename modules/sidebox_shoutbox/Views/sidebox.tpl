<section
    id="shoutbox"
    class="sidebox-shoutbox"
    data-sidebox-shoutbox
    data-messages-url="{$messagesUrl}"
    data-submit-url="{$submitUrl}"
    data-delete-base-url="{$deleteBaseUrl}"
    data-placement-id="{$placementId}"
    data-profile-base-url="{$profileBaseUrl}"
    data-refresh-interval="{$refreshInterval}"
    data-message-limit="{$messageLimit}"
    data-said-label="{$text.said}"
    data-view-profile-label="{$text.viewProfile}"
    data-ago-label="{$text.ago}"
    data-delete-label="{$text.delete}"
    data-confirm-delete-title="{$text.confirmDeleteTitle}"
    data-confirm-delete-label="{$text.confirmDelete}"
    data-cancel-label="{$text.cancel}"
    data-invalid-label="{$text.messageInvalid}"
    data-delete-failed-label="{$text.deleteFailed}"
>
    <div class="sidebox-shoutbox__composer" data-shoutbox-composer hidden>
        <form action="{$submitUrl}" method="post" data-shoutbox-form>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-shoutbox-csrf>
            <label class="visually-hidden" for="shoutbox-content">{$text.enter}</label>
            <textarea
                id="shoutbox-content"
                name="message"
                placeholder="{$text.enter}"
                maxlength="{$messageLimit}"
                rows="2"
                spellcheck="true"
                required
                data-shoutbox-message
            ></textarea>
            <div class="shout_characters_remaining" data-shoutbox-counter>0 / {$messageLimit}</div>
            <button class="nice_button" type="submit" data-shoutbox-submit>{$text.submit}</button>
        </form>
        <p class="sidebox-shoutbox__feedback" role="status" data-shoutbox-feedback hidden></p>
    </div>

    <p class="sidebox-shoutbox__login" data-shoutbox-login hidden>
        <a href="{$loginUrl}">{$text.loginToSubmit}</a>
    </p>
    <p class="sidebox-shoutbox__denied" data-shoutbox-denied hidden>{$text.notAllowed}</p>

    <div class="side_divider"></div>
    <p class="sidebox-shoutbox__state" data-shoutbox-loading>{$text.loading}</p>
    <p class="sidebox-shoutbox__state" data-shoutbox-empty hidden>{$text.empty}</p>
    <p class="sidebox-shoutbox__state sidebox-shoutbox__error" data-shoutbox-error hidden>
        {$text.unavailable}
    </p>
    <div class="sidebox-shoutbox__messages" data-shoutbox-messages hidden></div>

    <nav id="shoutbox_view" aria-label="{$text.manifestName}" data-shoutbox-navigation hidden>
        <button class="nice_button" type="button" data-shoutbox-newer disabled>← {$text.newer}</button>
        <button class="nice_button" type="button" data-shoutbox-older>{$text.older} →</button>
    </nav>
</section>
