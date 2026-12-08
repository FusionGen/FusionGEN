<div class="auth-recovery">
    {if $hasErrors}
        <ul role="alert">
            {foreach $errors as $error}<li>{$error}</li>{/foreach}
        </ul>
    {/if}
    <form action="{$actionUrl}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="token" value="{$token}">
        <label>{lang('newPassword', 'recovery')} <input type="password" name="new_password" minlength="12" maxlength="{$passwordMaximumLength}" autocomplete="new-password" required></label>
        <label>{lang('confirmPassword', 'recovery')} <input type="password" name="new_password_confirm" minlength="12" maxlength="{$passwordMaximumLength}" autocomplete="new-password" required></label>
        <button type="submit">{lang('resetPassword', 'recovery')}</button>
    </form>
</div>
