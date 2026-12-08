<header class="admin-page-header">
    <div>
        <h1>{$text.updatesTitle}</h1>
        <p>{$text.updateStatusLabel}: <strong>{$updateStatus.label}</strong></p>
    </div>
</header>

{if $hasMessage}<p class="alert alert-success admin-status">{$message}</p>{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

<div class="admin-grid mb-3">
    <section class="card admin-card admin-card-structured">
        <header class="card-header"><h2 class="card-title">{$text.updateCurrentVersion}</h2></header>
        <div class="card-body">
        <strong class="admin-metric" data-update-local-version>{$installed.version}</strong>
        <dl class="admin-definition-list">
            <dt>{$text.updateChannel}</dt><dd>{$installed.channel}</dd>
            <dt>{$text.updateRepository}</dt><dd>{$installed.repository}</dd>
            <dt>{$text.updateDatabaseMigration}</dt><dd>{$installed.databaseMigration}</dd>
            <dt>{$text.updatePhpRequirement}</dt><dd>{$installed.php}</dd>
            <dt>{$text.updateCodeIgniterVersion}</dt><dd>{$installed.codeIgniter}</dd>
        </dl>
        </div>
    </section>

    <section class="card admin-card admin-card-structured">
        <header class="card-header"><h2 class="card-title">{$text.updateLatestVersion}</h2></header>
        <div class="card-body">
        <strong class="admin-metric" data-update-remote-version>
            {if $updateStatus.remoteVersion}{$updateStatus.remoteVersion}{else}—{/if}
        </strong>
        <p>{$text.updateStatusLabel}: <strong data-update-status>{$updateStatus.label}</strong></p>
        <p>{$text.updateCheckedAt}: <span data-update-checked-at>{$updateStatus.checkedAt}</span></p>
        <p>{$text.updateLastSuccessfulCheck}: <span data-update-last-successful>{$updateStatus.lastSuccessfulCheckAt}</span></p>
        <p>
            <a
                class="btn btn-secondary admin-button admin-button-secondary"
                data-update-release-link
                href="{if $updateStatus.releaseUrl}{$updateStatus.releaseUrl}{else}#{/if}"
                target="_blank"
                rel="noopener noreferrer"
                {if !$updateStatus.releaseUrl}hidden{/if}
            >{$text.updateReleasePage}</a>
        </p>
        <form action="{$checkUrl}" method="post" data-admin-update-check data-error-message="{$text.updateCheckFailed|default:''}">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="check">
            <button class="btn btn-primary" type="submit">{$text.updateCheckNow}</button>
        </form>
        <p data-update-message role="status" aria-live="polite"></p>
        </div>
    </section>
</div>

<section class="card admin-card admin-card-structured">
    <header class="card-header"><h2 class="card-title">{$text.updatePreflightTitle}</h2></header>
    <div
        class="card-body"
        data-admin-update-preflight
        data-url="{$preflightUrl}"
        data-error-message="{$text.updatePreflightLoadFailed}"
        aria-busy="true"
    >
        <p role="status" aria-live="polite">{$text.updatePreflightLoading}</p>
    </div>
</section>

{if $canInstall}
    <section class="card admin-card admin-card-structured">
        <header class="card-header"><h2 class="card-title">{$text.updateInstallNow}</h2></header>
        <div class="card-body">
        <p class="alert alert-danger admin-alert">{$text.updateInstallWarning}</p>
        <form action="{$installUrl}" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="install">
            <input type="hidden" name="version" value="{$updateStatus.remoteVersion}">
            <button class="btn btn-primary" type="submit" data-update-install-button disabled>{$text.updateInstallNow} {$updateStatus.remoteVersion}</button>
        </form>
        </div>
    </section>
{elseif !$trustConfigured}
    <p class="card admin-card admin-empty">{$text.updateSigningKeyMissing}</p>
{else}
    <p class="card admin-card admin-empty">{$text.updateInstallUnavailable}</p>
{/if}
