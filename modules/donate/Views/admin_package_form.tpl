<header class="admin-page-header">
    <div>
        <h1>{if $isEditing}{$text.editPackage}{else}{$text.addPackage}{/if}</h1>
    </div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$packagesUrl}">{$text.backToPackages}</a>
</header>
{if $error}
    <p class="alert alert-danger admin-alert" role="alert">{$error}</p>
{/if}
<form class="card admin-card admin-form" method="post" action="{$action}">
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
    <div class="admin-field-row">
        <label class="form-group admin-field">
            <span>{$text.price}</span>
            <input type="text" name="price" value="{$price}" inputmode="decimal" maxlength="11" required>
        </label>
        <label class="form-group admin-field">
            <span>{$text.points}</span>
            <input type="number" name="points" value="{$points}" min="1" max="100000000" required>
        </label>
    </div>
    <button type="submit">{$text.save}</button>
</form>
