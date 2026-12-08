<header class="admin-page-header">
    <div><h1>{$text.adminTitle}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$packagesUrl}">{$text.packagesTitle}</a>
</header>
{if $message}<p class="alert alert-success admin-status" role="status">{$message}</p>{/if}
{if $error}<p class="alert alert-danger admin-alert" role="alert">{$error}</p>{/if}
<form class="card admin-card admin-search" method="get" action="{$searchUrl}">
    <label class="form-group admin-field"><span>{$text.search}</span><input id="donation-search" type="search" name="q" value="{$search}" maxlength="254" placeholder="{$text.searchPlaceholder}"></label>
    <button type="submit">{$text.search}</button>
</form>
{if $hasDonations}
    <div class="table-responsive admin-table-wrap"><table class="table table-responsive-md mb-0 admin-table">
        <thead><tr>
            <th>{$text.date}</th><th>{$text.account}</th><th>{$text.gateway}</th>
            <th>{$text.amount}</th><th>{$text.points}</th><th>{$text.orderId}</th>
            <th>{$text.transactionId}</th><th>{$text.payerEmail}</th>
            <th>{$text.statusLabel}</th><th>{$text.actions}</th>
        </tr></thead>
        <tbody>{foreach $donations as $donation}<tr>
            <td>{$donation.date}</td><td>{$donation.accountId}</td><td>{$donation.gateway}</td><td>{$donation.amount} {$donation.currency}</td><td>{$donation.points}</td>
            <td><code>{$donation.orderId}</code></td><td><code>{$donation.transactionId}</code></td><td>{$donation.payerEmail}</td>
            <td><span class="admin-badge donation-status donation-status--{$donation.status}">{$donation.statusText}</span></td>
            <td>{if $donation.canComplete}<form class="admin-form" method="post" action="{$donation.completeUrl}" data-confirm-text="{$text.confirmManualCompletion}">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <input type="hidden" name="confirm" value="complete">
                <button type="submit">{$text.completeManually}</button>
            </form>{/if}</td>
        </tr>{/foreach}</tbody>
    </table></div>
{else}<p class="card admin-card admin-empty">{$text.noTransactions}</p>{/if}
<nav class="admin-pagination" aria-label="{$text.adminTitle}">
    {if $hasPrevious}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$previousUrl}">{$text.previous}</a>{/if}
    {if $hasNext}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$nextUrl}">{$text.next}</a>{/if}
</nav>
