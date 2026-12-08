{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

<div class="table-responsive admin-table-wrap mb-3">
    <table class="table table-responsive-md mb-0 admin-table">
        <thead>
            <tr>
                <th>{$text.accountId}</th>
                <th>{$text.username}</th>
                <th>{$text.email}</th>
                <th>{$text.expansion}</th>
                <th>{$text.nickname}</th>
                <th>{$text.language}</th>
                <th>{$text.votePoints}</th>
                <th>{$text.donationPoints}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            {foreach $accounts as $account}
                <tr>
                    <td>{$account.id}</td>
                    <td><strong>{$account.username}</strong></td>
                    <td><input form="account-update-{$account.id}" aria-label="{$text.email}" type="email" name="email" value="{$account.email}" maxlength="254" required{if !$account.canManage} disabled{/if}></td>
                    <td><input form="account-update-{$account.id}" aria-label="{$text.expansion}" type="number" name="expansion" value="{$account.expansion}" min="0" max="11" required{if !$account.canManage} disabled{/if}></td>
                    <td><input form="account-update-{$account.id}" aria-label="{$text.nickname}" name="nickname" type="text" value="{$account.profile.nickname|default:$account.username}" maxlength="32" required{if !$account.canManage} disabled{/if}></td>
                    <td>
                        <select form="account-update-{$account.id}" aria-label="{$text.language}" name="language"{if !$account.canManage} disabled{/if}>
                            {foreach ['en', 'fr', 'es', 'ro', 'de'] as $locale}
                                <option value="{$locale}"{if $account.profile.language|default:'en' === $locale} selected{/if}>{$locale}</option>
                            {/foreach}
                        </select>
                    </td>
                    <td><input form="account-update-{$account.id}" aria-label="{$text.votePoints}" type="number" name="vp" value="{$account.profile.vp|default:0}" min="0" required{if !$account.canManage} disabled{/if}></td>
                    <td><input form="account-update-{$account.id}" aria-label="{$text.donationPoints}" type="number" name="dp" value="{$account.profile.dp|default:0}" min="0" required{if !$account.canManage} disabled{/if}></td>
                    <td>
                        <div class="admin-inline-actions">
                            {if $account.canManage}
                            <form id="account-update-{$account.id}" action="{$account.updateUrl}" method="post" data-ajax-refresh="none">
                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <button type="submit">{$text.save}</button>
                            </form>
                            {if $canResetPins && $account.hasAdminPin}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$account.securityUrl}">{$text.adminPinSecurity}</a>{/if}
                            {/if}
                        </div>
                    </td>
                </tr>
            {foreachelse}
                <tr><td colspan="9" class="admin-empty">{$text.noEntries}</td></tr>
            {/foreach}
        </tbody>
    </table>
</div>

<nav class="admin-pagination" data-admin-account-pagination>
    {if $previousUrl}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$previousUrl}">{$text.previous}</a>{/if}
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$nextUrl}">{$text.next}</a>
</nav>
