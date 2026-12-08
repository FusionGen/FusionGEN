<div data-gm-root data-error="{$text.noActions}">
    <header class="admin-page-header">
        <div><h1>{$text.dashboard}</h1></div>
        {if $canViewTickets}<a class="btn btn-primary admin-button" href="{$ticketsUrl}">{$text.viewTickets}</a>{/if}
    </header>

    <div class="gm-realm-grid">
        {foreach $realms as $realm}
            <article class="card admin-card gm-realm-card">
                <div>
                    <h2>{$realm.name}</h2>
                    <p>{$text.emulator}: <code>{$realm.emulator}</code></p>
                </div>
                {if $realm.supported}
                    <strong class="gm-ticket-count">{$realm.ticketCount}</strong>
                    <span>{$text.openTickets}</span>
                {else}
                    <span class="admin-badge">{$text.ticketsUnsupported}</span>
                {/if}
            </article>
        {/foreach}
    </div>

    <section class="card admin-card">
        <h2>{$text.latestActions}</h2>
        {if $hasLogs}
            <div class="table-responsive admin-table-wrap">
                <table class="table table-responsive-md mb-0 admin-table">
                    <thead>
                        <tr>
                            <th>{$text.action}</th>
                            <th>{$text.affected}</th>
                            <th>{$text.moderator}</th>
                            <th>{$text.ip}</th>
                            <th>{$text.time}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $logs as $log}
                            <tr>
                                <td>{$log.action}</td>
                                <td>
                                    {if $log.affectedUrl}<a href="{$log.affectedUrl}" target="_blank" rel="noopener">{$log.affectedLabel}</a>{else}{$log.affectedLabel}{/if}
                                </td>
                                <td>{$log.moderatorName}</td>
                                <td><code>{$log.ip}</code></td>
                                <td>{$log.displayTime}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}
            <p class="admin-empty">{$text.noActions}</p>
        {/if}
    </section>
</div>
