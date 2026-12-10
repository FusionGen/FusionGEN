<header class="admin-page-header">
    <div><h1>{if $editing}{$text.editTopsite}{else}{$text.newTopsite}{/if}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$baseUrl}">{$text.back}</a>
</header>

{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

<section class="card admin-card">
    <div class="card-body">
        <form class="admin-form" id="vote-admin-form" action="{$action}" method="post" data-autofill="{$autofillUrl}" data-autofill-failed="{$text.autofillFailed}">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <div class="admin-field-row">
                <label class="form-group admin-field">
                    <span>{$text.voteUrl}</span>
                    <input class="form-control" type="url" name="vote_url" value="{$selected.vote_url}" maxlength="255" required>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.name}</span>
                    <input class="form-control" name="vote_sitename" type="text" value="{$selected.vote_sitename}" maxlength="50" required>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.voteImage}</span>
                    <input class="form-control" type="url" name="vote_image" value="{$selected.vote_image}" maxlength="255">
                </label>
            </div>
            <div class="admin-field-row">
                <label class="form-group admin-field">
                    <span>{$text.interval}</span>
                    <input class="form-control" type="number" name="hour_interval" value="{$selected.hour_interval}" min="1" max="168" required>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.points}</span>
                    <input class="form-control" type="number" name="points_per_vote" value="{$selected.points_per_vote}" min="0" max="255" required>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.callback}</span>
                    <select class="form-control" name="callback_enabled">
                        <option value="0"{if !$selected.callback_enabled} selected{/if}>{$text.no}</option>
                        <option value="1"{if $selected.callback_enabled} selected{/if}>{$text.yes}</option>
                    </select>
                </label>
            </div>
            <div
                class="alert alert-info"
                data-vote-callback-details
                {if !$callbackSupported}hidden{/if}
            >
                <p><strong>{$text.callbackProvider}:</strong> <span data-vote-callback-provider>{$callbackProvider}</span></p>
                <p><strong>{$text.callbackMethod}:</strong> <span data-vote-callback-method>{$callbackMethod}</span></p>
                <p><strong>{$text.callbackEndpoint}:</strong> <code data-vote-callback-url>{$callbackUrl}</code></p>
            </div>
            <p class="alert alert-warning" data-vote-callback-unsupported {if $callbackSupported}hidden{/if}>
                {$text.callbackUnsupported}
            </p>
            <p id="vote-admin-status" role="status" aria-live="polite"></p>
            <button class="btn btn-primary" type="submit">{$text.save}</button>
        </form>
    </div>
</section>
