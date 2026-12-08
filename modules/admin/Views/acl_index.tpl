<header class="admin-page-header">
    <div><h1>{$text.aclHeading}</h1></div>
    <a class="btn btn-primary admin-button" href="{$newGroupUrl}">{$text.create} {$text.groups}</a>
</header>

{if $hasMessage}<p class="alert alert-success admin-status">{$message}</p>{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

<section class="card admin-card mb-3">
    <header class="card-header"><h2 class="card-title">{$text.groups}</h2></header>
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead><tr><th>#</th><th>{$text.name}</th><th>{$text.description}</th><th>{$text.members}</th><th>{$text.actions}</th></tr></thead>
            <tbody>
                {foreach $groups as $group}
                    <tr>
                        <td>{$group.id}</td>
                        <td><strong>{$group.name}</strong></td>
                        <td>{$group.description}</td>
                        <td>{$group.members}</td>
                        <td>
                            <div class="admin-inline-actions">
                                <a class="btn btn-primary admin-button" href="{$group.editUrl}">{$text.edit}</a>
                                {if $group.canDelete}
                                    <form action="{$group.deleteUrl}" method="post">
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                        <input type="hidden" name="confirm" value="delete">
                                        <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                                    </form>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="5" class="admin-empty">{$text.noEntries}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</section>
