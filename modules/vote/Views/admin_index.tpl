<header class="admin-page-header">
    <div><h1>{$text.topsites}</h1></div>
    {if $canCreate}
        <a class="btn btn-primary admin-button" href="{$createUrl}">{$text.newTopsite}</a>
    {/if}
</header>

{if $hasSites}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{$text.image}</th>
                    <th>{$text.name}</th>
                    <th>{$text.interval}</th>
                    <th>{$text.points}</th>
                    <th>{$text.actions}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $sites as $site}
                    <tr>
                        <td>
                            {if $site.vote_image}
                                <img
                                    class="admin-topsite-image"
                                    src="{$site.vote_image}"
                                    alt="{$site.vote_sitename}"
                                    width="120"
                                    loading="lazy"
                                    referrerpolicy="no-referrer"
                                >
                            {/if}
                        </td>
                        <td><strong>{$site.vote_sitename}</strong></td>
                        <td>{$site.hour_interval}</td>
                        <td>{$site.points_per_vote}</td>
                        <td>
                            <div class="admin-inline-actions">
                                {if $canEdit}
                                    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$baseUrl}/{$site.id}">{$text.edit}</a>
                                {/if}
                                {if $canDelete}
                                    <form action="{$baseUrl}/{$site.id}/delete" method="post">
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
    <p class="card admin-card admin-empty">{$text.noSites}</p>
{/if}
