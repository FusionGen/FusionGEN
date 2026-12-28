<!doctype html>
<html class="dark" data-bs-theme="dark" lang="{$locale}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{$title} · {$siteTitle}</title>
    {if $faviconUrl !== ''}
        <link rel="icon" type="image/png" href="{$faviconUrl}">
    {/if}
    {foreach $styleUrls as $styleUrl}
        <link rel="stylesheet" href="{$styleUrl}">
    {/foreach}
</head>
<body class="admin-access-page">
    <main class="admin-access-shell">
        <section class="card admin-access-card" aria-labelledby="admin-access-title">
            <div class="admin-access-brand" aria-hidden="true">
                {if $logoUrl !== ''}
                    <img src="{$logoUrl}" alt="" width="64" height="64">
                {else}
                    <i class="bx bx-shield-quarter"></i>
                {/if}
            </div>

            <header class="admin-access-header">
                <h1 id="admin-access-title">{$text.adminPinHeading}</h1>
                <p>{if $configured}{$text.adminPinChallengeDescription}{else}{$text.adminPinSetupDescription}{/if}</p>
            </header>

            {if $hasErrors}
                <div class="alert alert-danger admin-access-alert" role="alert">
                    {foreach $errors as $error}<p>{$error}</p>{/foreach}
                </div>
            {/if}

            <div class="alert alert-danger admin-access-alert" data-access-error role="alert" hidden></div>
            <form class="admin-access-form" action="{$submitUrl}" method="post" autocomplete="off"
                data-token-url="{$tokenUrl}" data-restart-url="{$restartUrl}"
                data-account-id="{$accountId}" data-configured="{if $configured}1{else}0{/if}"
                data-request-failed="{$text.adminPinRequestFailed}" data-session-expired="{$text.adminPinSessionExpired}">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                {if !$configured}
                    <label class="form-group admin-access-field">
                        <span>{$text.currentPassword}</span>
                        <input class="form-control" name="current_password" type="password" autocomplete="current-password" minlength="6" maxlength="{$passwordMaximumLength}" required autofocus>
                    </label>
                    <label class="form-group admin-access-field">
                        <span>{$text.totpCode}</span>
                        <input class="form-control" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{literal}{6}{/literal}" maxlength="6">
                    </label>
                {/if}
                <label class="form-group admin-access-field">
                    <span>{$text.adminPin}</span>
                    <input class="form-control" name="pin" type="password" autocomplete="{if $configured}current-password{else}new-password{/if}" minlength="{$pinMinimumLength}" maxlength="{$pinMaximumLength}" required{if $configured} autofocus{/if}>
                </label>
                {if !$configured}
                    <label class="form-group admin-access-field">
                        <span>{$text.adminPinConfirm}</span>
                        <input class="form-control" name="pin_confirm" type="password" autocomplete="new-password" minlength="{$pinMinimumLength}" maxlength="{$pinMaximumLength}" required>
                    </label>
                {/if}
                <button class="btn btn-primary admin-access-submit" type="submit">
                    <i class="bx bx-lock-open-alt" aria-hidden="true"></i>
                    <span class="admin-access-spinner" aria-hidden="true"></span>
                    {if $configured}{$text.adminPinUnlock}{else}{$text.adminPinCreate}{/if}
                </button>
            </form>

            <a class="admin-access-home" href="{$homeUrl}">
                <i class="bx bx-left-arrow-alt" aria-hidden="true"></i>
                {$text.viewWebsite}
            </a>
        </section>
    </main>
    <script src="{$scriptUrl}" defer></script>
</body>
</html>
