<div data-gm-root data-error="{$text.actionFailed}" data-csrf-name="{$csrfName}">
    <header class="admin-page-header">
        <div>
            <h1>{$text.ticket} #{$ticket.ticketId}</h1>
            <p>{$realm.name}</p>
        </div>
    </header>

    <div class="admin-grid mb-3">
        <section class="card admin-card gm-character-card">
            <h2><a class="color-c{$character.classId}" href="{$characterUrl}" target="_blank" rel="noopener">{$character.name}</a></h2>
            <dl class="gm-details">
                <div><dt>{$text.level}</dt><dd>{$character.level}</dd></div>
                <div><dt>{$text.status}</dt><dd>{if $character.online}<span class="gm-online">{$text.online}</span>{else}<span class="gm-offline">{$text.offline}</span>{/if}</dd></div>
                <div><dt>{$text.account}</dt><dd><a href="{$profileUrl}" target="_blank" rel="noopener">#{$character.account}</a></dd></div>
                <div><dt>{$text.name}</dt><dd>{$character.raceName} · {$character.className}</dd></div>
            </dl>
        </section>

        <section class="card admin-card">
            <dl class="gm-details">
                <div><dt>{$text.ticket}</dt><dd>#{$ticket.ticketId}</dd></div>
                <div><dt>{$text.time}</dt><dd>{$ticket.displayTime}</dd></div>
                <div class="gm-message"><dt>{$text.message}</dt><dd>{$ticket.message}</dd></div>
            </dl>
        </section>
    </div>

    {if $canManage}
        <section class="card admin-card">
            <h2>{$text.action}</h2>
            <p class="gm-action-status" role="status" aria-live="polite"></p>
            <div class="gm-action-grid">
                {if $canAnswer}
                    <form class="admin-form" action="{$answerUrl}" method="post" data-gm-ajax data-reload="0">
                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                        <label class="form-group admin-field">
                            <span>{$text.answer}</span>
                            <textarea name="message" maxlength="7800" required></textarea>
                        </label>
                        <button type="submit">{$text.send}</button>
                    </form>
                {/if}
                <form action="{$unstuckUrl}" method="post" data-gm-ajax data-reload="0">
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <button class="btn btn-secondary admin-button-secondary" type="submit">{$text.unstuck}</button>
                </form>
                <form action="{$closeUrl}" method="post" data-gm-ajax data-confirm="{$text.confirmClose}" data-redirect="{$ticketsUrl}">
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <input type="hidden" name="confirm" value="close">
                    <button class="btn btn-danger admin-button-danger" type="submit">{$text.close}</button>
                </form>
            </div>
        </section>
    {/if}
</div>
