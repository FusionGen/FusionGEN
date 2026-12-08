<header class="admin-page-header">
    <div>
        <h1>{$text.packagesTitle}</h1>
    </div>
    <div class="admin-inline-actions">
        <a class="btn btn-primary admin-button" href="{$createUrl}">{$text.addPackage}</a>
        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$transactionsUrl}">{$text.transactionsTitle}</a>
    </div>
</header>
{if $message}
    <p class="alert alert-success admin-status" role="status">{$message}</p>
{/if}
{if $error}
    <p class="alert alert-danger admin-alert" role="alert">{$error}</p>
{/if}
{if $hasPackages}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{$text.price}</th>
                    <th>{$text.points}</th>
                    <th>{$text.actions}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $packages as $package}
                    <tr>
                        <td>{$package.price}</td>
                        <td>{$package.points}</td>
                        <td>
                            <div class="admin-inline-actions">
                                <a class="btn btn-primary admin-button" href="{$package.editUrl}">
                                    {$text.editPackage}
                                </a>
                                <form
                                    method="post"
                                    action="{$package.deleteUrl}"
                                    data-confirm="{$text.confirmDeletePackage}"
                                >
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="confirm" value="delete">
                                    <button class="btn btn-danger admin-button-danger" type="submit">
                                        {$text.delete}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p class="card admin-card admin-empty">{$text.noPackages}</p>
{/if}
