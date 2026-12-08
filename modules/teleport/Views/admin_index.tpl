<header class="admin-page-header">
    <div><h1>{$text.adminTitle}</h1></div>
    {if $canAdd}<a class="btn btn-primary admin-button" href="{$createUrl}">{$text.newLocation}</a>{/if}
</header>

{if $notice}<div class="alert alert-danger admin-alert teleport-admin-success" role="status"><p>{$notice}</p></div>{/if}

{if $hasLocations}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{$text.name}</th>
                    <th>{$text.section}</th>
                    <th>{$text.realm}</th>
                    <th>{$text.map}</th>
                    <th>{$text.requiredLevel}</th>
                    <th>{$text.price}</th>
                    <th>{$text.faction}</th>
                    <th>{$text.actions}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $locations as $location}
                    <tr>
                        <td>
                            <strong>{$location.name}</strong>
                            {if $location.description}<small class="teleport-admin-description">{$location.description}</small>{/if}
                        </td>
                        <td>{$location.sectionLabel}</td>
                        <td>{$location.realmName}</td>
                        <td>{$location.mapLabel}</td>
                        <td>{$location.requiredLevel}</td>
                        <td>{$location.priceLabel}</td>
                        <td>{$location.factionLabel}</td>
                        <td>
                            <div class="admin-actions">
                                {if $canEdit}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$location.editUrl}">{$text.edit}</a>{/if}
                                {if $canRemove}
                                    <form action="{$location.deleteUrl}" method="post" data-teleport-delete data-confirm="{$text.confirmDelete}">
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                        <input type="hidden" name="confirm" value="delete">
                                        <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                                    </form>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p class="card admin-card admin-empty">{$text.noLocations}</p>
{/if}
