<section class="card admin-card mb-3">
    <h2>{$databaseBackupText.title}</h2>
    <p>{$databaseBackupText.description}</p>
    <p>{$databaseBackupText.runner}</p>
    <pre><code>php spark backups:run
php spark backups:run --dry-run</code></pre>
    <p class="alert alert-warning">{$databaseBackupText.consistencyWarning}</p>
    <form action="{$baseUrl}/settings" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <div class="table-responsive mb-3">
            <table class="table admin-table">
                <thead><tr><th>{$databaseBackupText.database}</th><th>{$databaseBackupText.enabled}</th><th>{$databaseBackupText.interval}</th><th>{$databaseBackupText.keep}</th></tr></thead>
                <tbody>
                {foreach $databaseBackupRows as $row}
                    <tr>
                        <td><strong>{$row.database}</strong><br>{$row.usage}</td>
                        <td><div class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input" id="backup-enabled-{$row.id}" type="checkbox" name="policies[{$row.id}][enabled]" value="1"{if $row.enabled} checked{/if}>
                            <label class="form-check-label" for="backup-enabled-{$row.id}">{$databaseBackupText.enabled}</label>
                        </div></td>
                        <td><input class="form-control" aria-label="{$databaseBackupText.interval} — {$row.database}" type="number" min="1" max="525600" required name="policies[{$row.id}][interval_minutes]" value="{$row.interval_minutes}"></td>
                        <td><input class="form-control" aria-label="{$databaseBackupText.keep} — {$row.database}" type="number" min="1" max="1000" required name="policies[{$row.id}][max_keep]" value="{$row.max_keep}"></td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
        <button class="btn btn-primary" type="submit">{$databaseBackupText.save}</button>
    </form>
</section>
{foreach $databaseBackupRows as $row}
<section class="card admin-card mb-3">
    <h3>{$row.database}</h3>
    <p>{$row.usage}</p>
    <dl class="row">
        <dt class="col-sm-4">{$databaseBackupText.last}</dt><dd class="col-sm-8">{$row.last}</dd>
        <dt class="col-sm-4">{$databaseBackupText.next}</dt><dd class="col-sm-8">{if $row.enabled}{$row.next}{else}{$databaseBackupText.disabled}{/if}</dd>
        <dt class="col-sm-4">{$databaseBackupText.count}</dt><dd class="col-sm-8">{$row.count} / {$row.max_keep}</dd>
    </dl>
    {if $row.queued}<p class="alert alert-info">{$databaseBackupText.queued}</p>{/if}
    {if $row.state}{if !$row.state.ok}<p class="alert alert-danger">{$databaseBackupText.failed} <code>{$row.state.code|default:''}</code></p>{/if}{/if}
    <form action="{$baseUrl}/queue/{$row.id}" method="post" class="mb-3">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <button class="btn btn-primary" type="submit">{$databaseBackupText.request}</button>
    </form>
    <details>
        <summary>{$databaseBackupText.files} ({$row.count})</summary>
        <div class="table-responsive"><table class="table admin-table">
            <thead><tr><th>{$text.date}</th><th>{$text.cacheSize}</th><th>{$text.actions}</th></tr></thead>
            <tbody>{foreach $row.backups as $backup}
                <tr><td>{$backup.date}</td><td>{$backup.sizeMb} MB</td><td><a class="btn btn-secondary" href="{$baseUrl}/database/{$row.id}/{$backup.name}">{$text.download}</a></td></tr>
            {foreachelse}<tr><td colspan="3">{$text.noEntries}</td></tr>{/foreach}</tbody>
        </table></div>
    </details>
</section>
{/foreach}
