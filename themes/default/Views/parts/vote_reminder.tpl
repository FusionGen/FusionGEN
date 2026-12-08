<div class="vote-reminder-backdrop" data-vote-reminder>
    <section
        id="vote_reminder"
        class="popup-box vote-reminder"
        role="dialog"
        aria-modal="true"
        aria-labelledby="vote-reminder-title"
        aria-describedby="vote-reminder-message"
        tabindex="-1"
    >
        {if $voteReminder.imageUrl}
            <img
                class="vote-reminder-image"
                src="{$voteReminder.imageUrl}"
                alt=""
                loading="eager"
                decoding="async"
            >
        {/if}
        <h2 id="vote-reminder-title">{$text.voteReminderTitle}</h2>
        <p id="vote-reminder-message" class="popup-content">{$text.voteReminderMessage}</p>
        <div class="popup-links">
            <a class="nice_button popup-link" href="{$voteUrl}">{$text.voteNow}</a>
            <button class="nice_button popup-link" type="button" data-vote-reminder-dismiss>
                {$text.dismiss}
            </button>
        </div>
    </section>
</div>
