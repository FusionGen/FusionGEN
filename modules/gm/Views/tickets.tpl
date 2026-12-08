<div data-gm-root data-error="{$text.actionFailed}" data-csrf-name="{$csrfName}">
    <header class="admin-page-header"><div><h1>{$text.tickets}</h1></div></header>

    {foreach $groups as $group}
        <section class="card admin-card">
            <header class="gm-section-header">
                <div>
                    <h2>{$group.realm.name}</h2>
                    <code>{$group.realm.emulator}</code>
                </div>
                {if $group.canKick}
                    <form class="gm-inline-form" action="{$group.kickUrl}" method="post" data-gm-ajax data-reload="0">
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <label class="form-group admin-field">
                            <span>{$text.characterName}</span>
                            <input name="character" type="text" maxlength="24" required autocomplete="off">
                        </label>
                        <button type="submit">{$text.kick}</button>
                    </form>
                {/if}
            </header>
            <p class="gm-action-status" role="status" aria-live="polite"></p>

            {if $group.error}
                <p class="alert alert-danger admin-alert">{$group.error}</p>
            {elseif ! $group.supported}
                <p class="admin-empty">{$text.ticketsUnsupported}</p>
            {elseif $group.hasTickets}
                <div class="table-responsive admin-table-wrap">
                    <table class="table table-responsive-md mb-0 admin-table">
                        <thead>
                            <tr>
                                <th>{$text.ticket}</th>
                                <th>{$text.from}</th>
                                <th>{$text.time}</th>
                                <th>{$text.message}</th>
                                <th>{$text.action}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $group.tickets as $ticket}
                                <tr>
                                    <td>#{$ticket.ticketId}</td>
                                    <td>{$ticket.name}</td>
                                    <td>{$ticket.displayTime}</td>
                                    <td>{$ticket.messageShort}</td>
                                    <td><a class="btn btn-secondary admin-button admin-button-secondary" href="{$ticket.viewUrl}">{$text.view}</a></td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
            {else}
                <p class="admin-empty">{$text.noTickets}</p>
            {/if}
        </section>
    {/foreach}
</div>
