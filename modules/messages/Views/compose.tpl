<main class="ucp-page messages-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <header class="messages-header">
                <h2>{$text.compose}</h2>
                <a href="{$backUrl}">{$text.backToInbox}</a>
            </header>

            {if $hasErrors}
                <div class="messages-errors" role="alert">
                    <ul>
                        {foreach $errors as $error}<li>{$error}</li>{/foreach}
                    </ul>
                </div>
            {/if}

            <form class="messages-compose-form" action="{$sendUrl}" method="post">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <div class="messages-field messages-recipient-field">
                    <label for="messages-recipient">{$text.recipient}</label>
                    <input
                        id="messages-recipient"
                        type="text"
                        name="recipient"
                        value="{$form.recipient}"
                        maxlength="32"
                        autocomplete="off"
                        spellcheck="false"
                        aria-describedby="messages-recipient-hint messages-recipient-status"
                        aria-controls="messages-recipient-results"
                        aria-autocomplete="list"
                        data-recipients-url="{$recipientsUrl}"
                        data-search-failed="{$text.recipientSearchFailed}"
                        required
                    >
                    <small id="messages-recipient-hint">{$text.recipientSearchHint}</small>
                    <p id="messages-recipient-status" role="alert"></p>
                    <div class="messages-recipient-results" hidden>
                        <span class="sr-only">{$text.recipientSuggestions}</span>
                        <ul id="messages-recipient-results" role="listbox"></ul>
                        <p data-no-recipients hidden>{$text.noRecipientSuggestions}</p>
                    </div>
                </div>
                <div class="messages-field">
                    <label for="messages-subject">{$text.subject}</label>
                    <input
                        id="messages-subject"
                        type="text"
                        name="title"
                        value="{$form.title}"
                        maxlength="{$titleMaxLength}"
                        required
                    >
                </div>
                <div class="messages-field">
                    <label for="messages-body">{$text.message}</label>
                    <textarea
                        id="messages-body"
                        name="message"
                        rows="10"
                        maxlength="{$messageMaxLength}"
                        data-character-count
                        required
                    >{$form.message}</textarea>
                    <small><span data-remaining-characters>{$messageMaxLength}</span></small>
                </div>
                <button class="messages-primary-action" type="submit">
                    <i class="fa fa-paper-plane" aria-hidden="true"></i>
                    {$text.send}
                </button>
            </form>
        </section>
    </div>
</main>
