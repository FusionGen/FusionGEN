<header class="admin-page-header">
    <div><h1>{if $isEditing}{$text.edit}{else}{$text.create}{/if} {$text.groups}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$backUrl}">{$text.back}</a>
</header>

{if $hasErrors}<div class="alert alert-danger admin-alert" role="alert">{foreach $errors as $error}<p>{$error}</p>{/foreach}</div>{/if}
{if $isImmutable}<div class="alert alert-info admin-alert" role="status"><p>{$text.immutableGroup}</p></div>{/if}

<section class="card admin-card mb-3">
    <form class="admin-form" action="{$groupAction}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        {if $isEditing}<input type="hidden" name="id" value="{$group.id}">{/if}
        <div class="admin-field-row">
            <label class="form-group admin-field"><span>{$text.name}</span><input name="name" type="text" value="{$group.name|default:''}" maxlength="255" required{if $isImmutable} disabled{/if}></label>
            <label class="form-group admin-field"><span>{$text.color}</span><input name="color" type="color" value="{$group.color|default:'#ffffff'}"{if $isImmutable} disabled{/if}></label>
            <label class="form-group admin-field"><span>{$text.description}</span><input name="description" type="text" value="{$group.description|default:''}" maxlength="255"{if $isImmutable} disabled{/if}></label>
        </div>
        {if !$isImmutable}<button type="submit">{$text.save}</button>{/if}
    </form>
</section>

{if $isEditing}
    <section class="card admin-card mb-3">
        <h2>{$text.members}</h2>
        {if !$isImmutable}<form class="admin-inline-form mb-3" action="{$memberAction}" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <label class="form-group admin-field"><span>{$text.accountId}</span><input name="account_id" type="number" inputmode="numeric" min="1" required></label>
            <button type="submit">{$text.addMember}</button>
        </form>{/if}
        <div class="table-responsive admin-table-wrap">
            <table class="table table-responsive-md mb-0 admin-table">
                <thead><tr><th>{$text.accountId}</th><th>{$text.name}</th><th>{$text.actions}</th></tr></thead>
                <tbody>
                    {foreach $members as $member}
                        <tr>
                            <td>{$member.account_id}</td>
                            <td>{$member.nickname|default:$member.account_id}</td>
                            <td>{if !$isImmutable}
                                <form action="{$memberAction}/{$member.account_id}/delete" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="confirm" value="delete">
                                    <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                                </form>
                            {/if}
                            </td>
                        </tr>
                    {foreachelse}<tr><td colspan="3" class="admin-empty">{$text.noEntries}</td></tr>{/foreach}
                </tbody>
            </table>
        </div>
    </section>

    <section class="card admin-card mb-3">
        <h2>{$text.permissions}</h2>
        <form class="admin-form" action="{$permissionsAction}" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            {foreach $permissionGroups as $module => $permissions}
                <fieldset class="mb-3">
                    <legend><strong>{$module}</strong></legend>
                    <div class="admin-grid">
                        {foreach $permissions as $permission}
                            <label class="admin-check admin-permission">
                                <input type="checkbox" name="permissions[]" value="{$permission.id}"{if $assignments[$permission.id]|default:false} checked{/if}{if $isImmutable} disabled{/if}>
                                <span class="admin-permission__text"><strong class="admin-permission__name">{$permission.name}</strong>{if $permission.description !== ''} <small class="admin-permission__description">{$permission.description}</small>{/if}</span>
                            </label>
                        {/foreach}
                    </div>
                </fieldset>
            {/foreach}
            {if !$isImmutable}<button type="submit">{$text.save}</button>{/if}
        </form>
    </section>
{/if}
