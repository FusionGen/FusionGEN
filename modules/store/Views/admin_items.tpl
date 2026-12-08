<header class="admin-page-header">
    <div><h1>{$text.adminItems}</h1></div>
    <div class="admin-actions">
        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$ordersUrl}">{$text.adminOrders}</a>
        <a class="btn btn-primary admin-button" href="{$newGroupUrl}">{$text.newGroup}</a>
        <a class="btn btn-primary admin-button" href="{$newItemUrl}">{$text.newItem}</a>
    </div>
</header>

{if $message}<p class="alert alert-success admin-status" role="status">{$message}</p>{/if}
{if $error}<p class="alert alert-danger admin-alert" role="alert">{$error}</p>{/if}

<section class="card admin-card mb-3">
    <div class="card-body">
        <h2>{$text.categories}</h2>
        {if $hasGroups}
            <div class="table-responsive admin-table-wrap">
                <table class="table table-responsive-md mb-0 admin-table">
                    <thead>
                        <tr>
                            <th>{$text.name}</th>
                            <th>{$text.type}</th>
                            <th>{$text.parentCategory}</th>
                            <th>{$text.groupOrder}</th>
                            <th>{$text.actions}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $groups as $group}
                            <tr>
                                <td>
                                    {if $group.iconClass}<i class="{$group.iconClass}" aria-hidden="true"></i>{/if}
                                    <strong>{$group.title}</strong>
                                </td>
                                <td>{$group.kind}</td>
                                <td>{$group.parent_title}</td>
                                <td>{$group.order}</td>
                                <td>
                                    <div class="admin-inline-actions">
                                        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$group.edit_url}">{$text.edit}</a>
                                        <form
                                            method="post"
                                            action="{$group.delete_url}"
                                            data-store-ajax
                                            data-store-confirm="delete"
                                            data-confirm="{$text.confirmDeleteGroup}"
                                            data-request-failed="{$text.requestFailed}"
                                        >
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-store-csrf>
                                            <input type="hidden" name="confirm" value="delete">
                                            <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}
            <p class="admin-empty">{$text.noGroups}</p>
        {/if}
    </div>
</section>

<section class="card admin-card">
    <div class="card-body">
        <h2>{$text.items}</h2>
        {if $hasItems}
            <div class="table-responsive admin-table-wrap">
                <table class="table table-responsive-md mb-0 admin-table">
                    <thead>
                        <tr>
                            <th>{$text.name}</th>
                            <th>{$text.type}</th>
                            <th>{$text.realm}</th>
                            <th>{$text.group}</th>
                            <th>{$text.vpPrice}</th>
                            <th>{$text.dpPrice}</th>
                            <th>{$text.actions}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $items as $item}
                            <tr>
                                <td><strong>{$item.name}</strong></td>
                                <td>{$item.type}</td>
                                <td>{$item.realm_name}</td>
                                <td>{$item.group_name}</td>
                                <td>{$item.vp_price}</td>
                                <td>{$item.dp_price}</td>
                                <td>
                                    <div class="admin-inline-actions">
                                        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$item.edit_url}">{$text.edit}</a>
                                        <form
                                            method="post"
                                            action="{$item.delete_url}"
                                            data-store-ajax
                                            data-store-confirm="delete"
                                            data-confirm="{$text.confirmDelete}"
                                            data-request-failed="{$text.requestFailed}"
                                        >
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-store-csrf>
                                            <input type="hidden" name="confirm" value="delete">
                                            <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}
            <p class="admin-empty">{$text.noItems}</p>
        {/if}
    </div>
</section>
