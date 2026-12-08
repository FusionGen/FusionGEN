<header class="admin-page-header">
    <div>
        <h1>{$text.adminTitle}</h1>
    </div>
    <div class="admin-inline-actions">
        {if $canAddCategory}
            <a class="btn btn-primary admin-button" href="{$categoryCreateUrl}">
                {$text.newCategory}
            </a>
        {/if}
        {if $canAddChange && $hasCategories}
            <a class="btn btn-primary admin-button" href="{$changeCreateUrl}">
                {$text.newChange}
            </a>
        {/if}
    </div>
</header>
{if $message}
    <p class="alert alert-success admin-status" role="status">{$message}</p>
{/if}
{if $error}
    <p class="alert alert-danger admin-alert" role="alert">{$error}</p>
{/if}

<section class="card admin-card mb-3">
    <h2>{$text.categories}</h2>
    {if $hasCategories}
        <div class="table-responsive admin-table-wrap">
            <table class="table table-responsive-md mb-0 admin-table">
                <thead>
                    <tr>
                        <th>{$text.categoryName}</th>
                        <th>{$text.actions}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $categories as $category}
                        <tr>
                            <td>{$category.typeName}</td>
                            <td>
                                <div class="admin-inline-actions">
                                    {if $canEditCategory}
                                        <a class="btn btn-primary admin-button" href="{$category.editUrl}">
                                            {$text.edit}
                                        </a>
                                    {/if}
                                    {if $canDeleteCategory && $category.deletable}
                                        <form
                                            action="{$category.deleteUrl}"
                                            method="post"
                                            data-confirm="{$text.confirmDelete}"
                                        >
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                            <input type="hidden" name="confirm" value="delete">
                                            <button class="btn btn-danger admin-button-danger" type="submit">
                                                {$text.delete}
                                            </button>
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
        <p class="admin-empty">{$text.noCategories}</p>
    {/if}
</section>

<section class="card admin-card">
    <h2>{$text.changes}</h2>
    {if $hasChanges}
        <div class="table-responsive admin-table-wrap">
            <table class="table table-responsive-md mb-0 admin-table">
                <thead>
                    <tr>
                        <th>{$text.categories}</th>
                        <th>{$text.changeMessage}</th>
                        <th>{$text.author}</th>
                        <th>{$text.date}</th>
                        <th>{$text.actions}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $changes as $change}
                        <tr>
                            <td>{$change.typeName}</td>
                            <td>{$change.changelog}</td>
                            <td>{$change.author}</td>
                            <td>{$change.displayDate}</td>
                            <td>
                                <div class="admin-inline-actions">
                                    {if $canEditChange}
                                        <a class="btn btn-primary admin-button" href="{$change.editUrl}">
                                            {$text.edit}
                                        </a>
                                    {/if}
                                    {if $canDeleteChange}
                                        <form
                                            action="{$change.deleteUrl}"
                                            method="post"
                                            data-confirm="{$text.confirmDelete}"
                                        >
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                            <input type="hidden" name="confirm" value="delete">
                                            <button class="btn btn-danger admin-button-danger" type="submit">
                                                {$text.delete}
                                            </button>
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
        <p class="admin-empty">{$text.noChanges}</p>
    {/if}
</section>
