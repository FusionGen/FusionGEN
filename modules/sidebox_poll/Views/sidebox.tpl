<section
    class="sidebox-poll__content"
    data-sidebox-poll
    data-state-url="{$stateUrl}"
    data-vote-url="{$voteUrl}"
    data-login-url="{$loginUrl}"
    data-results-label="{$text.results}"
    data-options-label="{$text.options}"
    data-votes-label="{$text.votes}"
    data-failed-label="{$text.voteFailed}"
    data-previous-label="{$text.previous}"
    data-next-label="{$text.next}"
>
    <p class="sidebox-poll__state" data-poll-loading>{$text.loading}</p>
    <p class="sidebox-poll__state" data-poll-empty hidden>{$text.noPoll}</p>
    <p class="sidebox-poll__state sidebox-poll__error" data-poll-error hidden>{$text.unavailable}</p>

    <div data-poll-content hidden>
        <h3 class="poll_question" data-poll-question></h3>

        <form action="{$voteUrl}" method="post" data-poll-form hidden>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-poll-csrf>
            <input type="hidden" name="question" value="" data-poll-question-id>
            <fieldset class="sidebox-poll__answers" data-poll-options></fieldset>
            <button class="nice_button rounded sidebox-poll__vote" type="submit">
                {$text.vote}
            </button>
        </form>

        <p class="sidebox-poll__login" data-poll-login hidden>
            <a href="{$loginUrl}">{$text.loginToVote}</a>
        </p>

        <div data-poll-results hidden></div>
        <button
            class="nice_button rounded sidebox-poll__toggle"
            type="button"
            data-poll-toggle
            hidden
        >{$text.results}</button>
        <p class="sidebox-poll__feedback" role="status" data-poll-feedback hidden></p>

        <nav
            class="sidebox-poll__navigation"
            aria-label="{$text.moduleName}"
            data-poll-navigation
            hidden
        >
            <button class="nice_button rounded" type="button" data-poll-previous>{$text.previous}</button>
            <span aria-live="polite" data-poll-position></span>
            <button class="nice_button rounded" type="button" data-poll-next>{$text.next}</button>
        </nav>
    </div>
</section>
