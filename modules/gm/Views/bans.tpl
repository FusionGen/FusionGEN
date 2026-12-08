<div data-gm-root data-error="{$text.actionFailed}" data-csrf-name="{$csrfName}">
    <header class="admin-page-header"><div><h1>{$text.bans}</h1></div></header>
    <p class="gm-action-status" role="status" aria-live="polite"></p>

    {if $canManage}
        <div class="admin-grid mb-3">
            <section class="card admin-card">
                <h2>{$text.banAccount}</h2>
                <form class="admin-form" action="{$banAccountUrl}" method="post" data-gm-ajax data-reload="1">
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <label class="form-group admin-field"><span>{$text.accountName}</span><input name="username" type="text" maxlength="64" required autocomplete="off"></label>
                    <label class="form-group admin-field"><span>{$text.banReason}</span><input name="reason" type="text" maxlength="255" required></label>
                    <label class="form-group admin-field"><span>{$text.expires}</span><input type="date" name="expires" min="{$minimumDate}" required></label>
                    <button type="submit">{$text.ban}</button>
                </form>
            </section>
            {if $supportsIpBans}
                <section class="card admin-card">
                    <h2>{$text.banIp}</h2>
                    <form class="admin-form" action="{$banIpUrl}" method="post" data-gm-ajax data-reload="1">
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <label class="form-group admin-field"><span>{$text.ipAddress}</span><input name="ip" type="text" maxlength="45" required autocomplete="off"></label>
                        <label class="form-group admin-field"><span>{$text.banReason}</span><input name="reason" type="text" maxlength="255" required></label>
                        <label class="form-group admin-field"><span>{$text.expires}</span><input type="date" name="expires" min="{$minimumDate}" required></label>
                        <button type="submit">{$text.ban}</button>
                    </form>
                </section>
            {else}
                <section class="card admin-card"><p class="admin-empty">{$text.ipBansUnsupported}</p></section>
            {/if}
        </div>
    {/if}

    <section class="card admin-card">
        <h2>{$text.activeBans}</h2>
        {if $hasActiveBans}
            <div class="table-responsive admin-table-wrap">
                <table class="table table-responsive-md mb-0 admin-table">
                    <thead><tr><th>{$text.account}</th><th>{$text.bannedAt}</th><th>{$text.unbannedAt}</th><th>{$text.bannedBy}</th><th>{$text.reason}</th>{if $canManage}<th>{$text.action}</th>{/if}</tr></thead>
                    <tbody>
                        {foreach $activeBans as $ban}
                            <tr>
                                <td><a href="{$ban.profileUrl}" target="_blank" rel="noopener">{$ban.username}</a> (#{$ban.id})</td>
                                <td>{$ban.bannedAt}</td><td>{$ban.expiresAt}</td><td>{$ban.bannedby}</td><td>{$ban.banreason}</td>
                                {if $canManage}
                                    <td>
                                        <form action="{$unbanBaseUrl}/{$ban.id}/unban" method="post" data-gm-ajax data-confirm="{$text.confirmUnban}" data-reload="1">
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                            <input type="hidden" name="confirm" value="unban">
                                            <button class="btn btn-danger admin-button-danger" type="submit">{$text.unban}</button>
                                        </form>
                                    </td>
                                {/if}
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}<p class="admin-empty">{$text.noActiveBans}</p>{/if}
    </section>

    <section class="card admin-card">
        <h2>{$text.expiredBans}</h2>
        {if $hasExpiredBans}
            <div class="table-responsive admin-table-wrap">
                <table class="table table-responsive-md mb-0 admin-table">
                    <thead><tr><th>{$text.account}</th><th>{$text.bannedAt}</th><th>{$text.unbannedAt}</th><th>{$text.bannedBy}</th><th>{$text.reason}</th></tr></thead>
                    <tbody>
                        {foreach $expiredBans as $ban}
                            <tr><td>{$ban.username} (#{$ban.id})</td><td>{$ban.bannedAt}</td><td>{$ban.expiresAt}</td><td>{$ban.bannedby}</td><td>{$ban.banreason}</td></tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}<p class="admin-empty">{$text.noExpiredBans}</p>{/if}
    </section>
</div>
