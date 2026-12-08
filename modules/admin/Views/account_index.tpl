<header class="admin-page-header">
    <div><h1>{$text.accountsHeading}</h1></div>
</header>

{if $hasMessage}<p class="alert alert-success admin-status">{$message}</p>{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

<form
    class="card admin-card admin-search mb-3"
    action="{$searchUrl}"
    method="get"
    data-admin-account-search
    data-table-url="{$tableUrl}"
>
    <label class="form-group admin-field">
        <span>{$text.search}</span>
        <input name="search" type="search" value="{$search}" maxlength="120">
    </label>
    <button type="submit">{$text.search}</button>
</form>

<div data-admin-account-table aria-live="polite" aria-busy="true">
    <p class="admin-empty">…</p>
</div>
