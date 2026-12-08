<header class="admin-page-header"><div><h1>{$text.adminHeading}</h1></div><a class="btn btn-primary admin-button" href="{$createUrl}">{$text.create}</a></header>
{if $hasPages}
    <div class="table-responsive admin-table-wrap"><table class="table table-responsive-md mb-0 admin-table">
        <thead><tr><th>{$text.identifier}</th><th>{$text.title}</th><th>{$text.visibility}</th><th></th></tr></thead>
        <tbody>{foreach $pages as $page}<tr>
            <td><a href="{$page.publicUrl}">{$page.identifier}</a></td><td><strong>{$page.title}</strong></td>
            <td><span class="admin-badge">{if $page.restricted}{$text.restricted}{else}{$text.public}{/if}</span></td>
            <td><a class="btn btn-secondary admin-button admin-button-secondary" href="{$page.editUrl}">{$text.edit}</a></td>
        </tr>{/foreach}</tbody>
    </table></div>
{else}<p class="card admin-card admin-empty">{$text.none}</p>{/if}
