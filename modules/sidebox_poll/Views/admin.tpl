<header class="admin-page-header">
    <div>
        <h1>{$text.adminTitle}</h1>
        {if $showList}
            <p>{$text.pollCount}: <strong data-poll-count>{$pollCount}</strong></p>
        {/if}
    </div>
    {if $showList && $canCreate}
        <a class="btn btn-primary admin-button" href="{$createUrl}">{$text.createPoll}</a>
    {/if}
    {if !$showList}
        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">
            {$text.backToPolls}
        </a>
    {/if}
</header>

<div class="alert alert-danger admin-alert" role="alert" data-poll-admin-error {if !$hasErrors}hidden{/if}>
    {foreach $errors as $error}<p>{$error}</p>{/foreach}
</div>

{if $showCreate && $canCreate}<form
    class="card admin-card admin-form sidebox-poll-admin__create"
    action="{$action}"
    method="post"
    data-poll-admin-create
    data-failed="{$text.unavailable}"
>
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
    <div
        class="tabs admin-language-tabs mb-3"
        data-language-tabs
        data-answer-label="{$text.answer}"
        data-remove-label="{$text.removeAnswer}"
        data-locales="{$localesCsv}"
    >
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $locales as $locale}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $locale@first} active{/if}"
                        id="poll-language-tab-{$locale}"
                        data-bs-toggle="tab"
                        data-bs-target="#poll-language-{$locale}"
                        type="button"
                        role="tab"
                        aria-controls="poll-language-{$locale}"
                        aria-selected="{if $locale@first}true{else}false{/if}"
                    >{$locale|upper}</button>
                </li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $locales as $locale}
                <section
                    class="tab-pane fade{if $locale@first} show active{/if}"
                    id="poll-language-{$locale}"
                    role="tabpanel"
                    aria-labelledby="poll-language-tab-{$locale}"
                    tabindex="0"
                    data-language-pane
                >
                    <h2 class="h5 mb-3">{$locale|upper}</h2>
                    <label class="form-group admin-field">
                        <span>{$text.question}{if $locale === 'en'} *{/if}</span>
                        <input
                            name="question_{$locale}"
                            type="text"
                            maxlength="50"
                            value="{$questionValues[$locale]}"
                            {if $locale === 'en'}required{/if}
                        >
                    </label>
                    <div class="sidebox-poll-admin__answers" data-poll-answers data-locale="{$locale}">
                        {foreach $answerValues as $answer}
                            <div
                                class="sidebox-poll-admin__answer"
                                data-answer-row
                                data-answer-index="{$answer@index}"
                            >
                                <label class="form-group admin-field">
                                    <span>{$text.answer}{if $locale === 'en'} *{/if}</span>
                                    <input
                                        name="answers[{$locale}][]"
                                        type="text"
                                        maxlength="50"
                                        value="{$answer[$locale]}"
                                        {if $locale === 'en'}required{/if}
                                    >
                                </label>
                                <button type="button" data-remove-answer data-answer-index="{$answer@index}">{$text.removeAnswer}</button>
                            </div>
                        {/foreach}
                    </div>
                </section>
            {/foreach}
        </div>
    </div>
    <div class="admin-field-row sidebox-poll-admin__lifecycle">
        <label class="form-group admin-field">
            <span>{$text.status}</span>
            <select name="status" required>
                {foreach $statusOptions as $option}
                    <option
                        value="{$option.value}"
                        {if $option.value === $statusValue}selected{/if}
                    >{$option.label}</option>
                {/foreach}
            </select>
        </label>
        <label class="form-group admin-field">
            <span>{$text.startsAt}</span>
            <input name="starts_at" type="datetime-local" value="{$startsValue}">
        </label>
        <label class="form-group admin-field">
            <span>{$text.endsAt}</span>
            <input name="ends_at" type="datetime-local" value="{$endsValue}">
        </label>
    </div>
    <div class="sidebox-poll-admin__actions">
        <button type="button" data-add-answer>{$text.addAnswer}</button>
        <button type="submit">{$text.createPoll}</button>
    </div>
</form>{/if}

{if ($showList || $showEdit) && !$hasPolls}
    <p class="card admin-card admin-empty">{$text.noPoll}</p>
{elseif $showList || $showEdit}
    <div class="admin-grid mb-3">
        {foreach $polls as $poll}
            <section class="card admin-card" data-poll-admin-card>
                <h2>
                    {$poll.question}
                </h2>
                <p><strong>{$text.status}:</strong> {$poll.statusLabel}</p>
                <p>{$text.totalVotes}: {$poll.total}</p>
                <ul>
                    {foreach $poll.answers as $answer}
                        <li>{$answer.answer}: {$answer.votes} ({$answer.percent}%)</li>
                    {/foreach}
                </ul>
                {if $showList && $canEdit}
                    <a class="btn btn-primary admin-button" href="{$poll.editUrl}">{$text.editPoll}</a>
                {/if}
                {if $showEdit && $canEdit}<form
                    class="sidebox-poll-admin__lifecycle"
                    action="{$poll.lifecycleUrl}"
                    method="post"
                    data-poll-admin-lifecycle
                    data-failed="{$text.unavailable}"
                >
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <label class="form-group admin-field">
                        <span>{$text.status}</span>
                        <select name="status" required>
                            {foreach $statusOptions as $option}
                                <option
                                    value="{$option.value}"
                                    {if $option.value === $poll.status}selected{/if}
                                >{$option.label}</option>
                            {/foreach}
                        </select>
                    </label>
                    <label class="form-group admin-field">
                        <span>{$text.startsAt}</span>
                        <input name="starts_at" type="datetime-local" value="{$poll.startsInput}">
                    </label>
                    <label class="form-group admin-field">
                        <span>{$text.endsAt}</span>
                        <input name="ends_at" type="datetime-local" value="{$poll.endsInput}">
                    </label>
                    <button type="submit">{$text.saveLifecycle}</button>
                </form>{/if}
                {if $showList && $canDelete}<form
                    action="{$deleteBaseUrl}/{$poll.questionId}/delete"
                    method="post"
                    data-poll-admin-delete
                    data-confirm="{$text.confirmDelete}"
                    data-failed="{$text.unavailable}"
                >
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <input type="hidden" name="confirm" value="delete">
                    <button class="btn btn-danger admin-button-danger" type="submit">{$text.deletePoll}</button>
                </form>{/if}
            </section>
        {/foreach}
    </div>
{/if}
