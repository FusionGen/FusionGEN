<header class="admin-page-header">
    <div><h1>{$text.adminOrders}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$itemsUrl}">{$text.adminItems}</a>
</header>
{if $message}<p class="alert alert-success admin-status" role="status">{$message}</p>{/if}
{if $error}<p class="alert alert-danger admin-alert" role="alert">{$error}</p>{/if}
<form class="card admin-card admin-search" method="get" action="{$searchUrl}">
    <label class="form-group admin-field">
        <span>{$text.search}</span>
        <input name="q" type="search" value="{$search}" maxlength="32" placeholder="{$text.searchPlaceholder}">
    </label>
    <label class="form-group admin-field">
        <span>{$text.statusLabel}</span>
        <select name="status">
            <option value="">{$text.allStatuses}</option>
            <option value="processing"{if $status == 'processing'} selected{/if}>{$text.processing}</option>
            <option value="delivered"{if $status == 'delivered'} selected{/if}>{$text.delivered}</option>
            <option value="failed"{if $status == 'failed'} selected{/if}>{$text.failed}</option>
            <option value="partial"{if $status == 'partial'} selected{/if}>{$text.partial}</option>
            <option value="refunded"{if $status == 'refunded'} selected{/if}>{$text.refunded}</option>
        </select>
    </label>
    <button type="submit">{$text.search}</button>
</form>
{if $hasOrders}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead><tr>
                <th>{$text.order}</th><th>{$text.date}</th><th>{$text.account}</th>
                <th>{$text.cost}</th><th>{$text.statusLabel}</th><th>{$text.contents}</th>
                <th>{$text.actions}</th>
            </tr></thead>
            <tbody>
                {foreach $orders as $order}
                    <tr>
                        <td>{$order.id}</td>
                        <td>{$order.created_at}</td>
                        <td>
                            {if $order.account_name}{$order.account_name}{else}{$text.unknown}{/if}
                            ({$order.account_id})
                        </td>
                        <td>{$order.vp_cost} {$text.vp}, {$order.dp_cost} {$text.dp}</td>
                        <td><span class="admin-badge">{$text[$order.status]}</span></td>
                        <td>
                            <ul>
                                {foreach $order.lines as $line}
                                    <li>{$line.name}{if $line.character} — {$line.character}{/if} ({$line.realm})</li>
                                {/foreach}
                            </ul>
                            {if $order.failure}<small>{$order.failure}</small>{/if}
                        </td>
                        <td>
                            {if $order.can_refund}
                                <form
                                    method="post"
                                    action="{$order.refund_url}"
                                    data-store-ajax
                                    data-store-confirm="refund"
                                    data-confirm-text="{$text.confirmRefund}"
                                    data-request-failed="{$text.requestFailed}"
                                >
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-store-csrf>
                                    <input type="hidden" name="confirm" value="refund">
                                    <button class="btn btn-danger admin-button-danger" type="submit">{$text.refund}</button>
                                </form>
                            {/if}
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}<p class="card admin-card admin-empty">{$text.noOrders}</p>{/if}
<nav class="admin-pagination">
    {if $hasPrevious}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$previousUrl}">{$text.previous}</a>{/if}
    {if $hasNext}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$nextUrl}">{$text.next}</a>{/if}
</nav>
