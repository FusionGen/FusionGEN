{include file='install/header.tpl'}

<section class="installer-section installer-section-narrow">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepOwner', 'installer')}</span>
        <h1>{lang('ownerHeading', 'installer')}</h1>
        <p>{lang('ownerExplanation', 'installer')}</p>
    </div>

    {include file='install/_errors.tpl'}

    {if $hasRealm}
        <div class="installer-security-note mb-4">
            <span aria-hidden="true">◆</span>
            <span>{lang('ownerSecurity', 'installer')}</span>
        </div>

        <form action="{$ownerUrl}" method="post" data-installer-form novalidate>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <div class="installer-fieldset">
                <label class="form-label" for="owner-username">{lang('accountUsername', 'installer')}</label>
                <input class="form-control form-control-lg" id="owner-username" name="username" placeholder="{lang('placeholderOwnerUsername', 'installer')}" value="{$username}" autocomplete="username" required minlength="4" maxlength="32">
            </div>
            <div class="installer-fieldset">
                <label class="form-label" for="owner-admin-pin">{lang('adminPin', 'installer')}</label>
                <input class="form-control form-control-lg" id="owner-admin-pin" name="admin_pin" placeholder="{lang('placeholderAdminPassword', 'installer')}" type="password" autocomplete="new-password" required minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" aria-describedby="owner-admin-password-help">
                <div class="form-text" id="owner-admin-password-help">{lang('adminPinHelp', 'installer')}</div>
            </div>
            <div class="installer-fieldset">
                <label class="form-label" for="owner-admin-pin-confirm">{lang('adminPinConfirm', 'installer')}</label>
                <input class="form-control form-control-lg" id="owner-admin-pin-confirm" name="admin_pin_confirm" placeholder="{lang('placeholderAdminPasswordConfirm', 'installer')}" type="password" autocomplete="new-password" required minlength="{$adminPinMinimumLength}" maxlength="{$adminPinMaximumLength}" aria-describedby="owner-admin-password-help">
            </div>
            <div class="installer-actions">
                <button class="btn btn-primary btn-lg" type="submit">
                    <span data-button-label>{lang('setOwner', 'installer')}</span>
                    <span class="spinner-border spinner-border-sm d-none" data-button-spinner aria-hidden="true"></span>
                </button>
            </div>
        </form>
    {else}
        <div class="alert alert-warning mb-0" role="alert">{lang('configureRealmFirst', 'installer')}</div>
    {/if}
</section>

{include file='install/_footer.tpl'}
