<header class="admin-page-header">
    <div>
        <h1>{$text.heading}: {$account.username} <small>#{$account.id}</small></h1>
        <p>{$text.description}</p>
    </div>
</header>

<section class="card admin-card">
    {if $hasErrors}
        <div class="alert alert-danger admin-alert" role="alert">
            {foreach $errors as $error}<p>{$error}</p>{/foreach}
        </div>
    {/if}
    {if $isSelf}
        <p class="alert alert-info">{$text.self}</p>
    {else}
        <form class="admin-form" action="{$resetUrl}" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="reset">
            <label class="form-group admin-field">
                <span>{$text.currentPassword}</span>
                <input name="current_password" type="password" autocomplete="current-password" minlength="6" maxlength="{$passwordMaximumLength}" required>
            </label>
            <label class="form-group admin-field">
                <span>{$text.adminPin}</span>
                <input name="admin_pin" type="password" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]+" minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" required>
            </label>
            <label class="form-group admin-field">
                <span>{$text.totpCode}</span>
                <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{literal}{6}{/literal}" maxlength="6">
            </label>
            <button class="btn btn-danger" type="submit">{$text.reset}</button>
        </form>
    {/if}
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$backUrl}">{$text.back}</a>
</section>
