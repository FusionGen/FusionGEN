<header class="admin-page-header">
    <div><h1>{$sectionTitle}</h1></div>
</header>

{if $hasMessage}<p class="alert alert-success admin-status">{$message}</p>{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

{if $section === 'dashboard'}
    {if $showVisitorGraph}
        <section class="card admin-visitor-chart mb-3" data-visitor-chart>
            <header class="card-header admin-chart-header">
                <h2 class="card-title">{$text.visitorStatistics}</h2>
                <label class="form-group admin-field admin-chart-select">
                    <span class="sr-only">{$text.visitorStatistics}</span>
                    <select class="form-control" data-visitor-chart-selector>
                        <option value="monthly">{$text.monthly}</option>
                        <option value="daily">{$text.daily}</option>
                    </select>
                </label>
            </header>
            <div class="card-body">
                <div class="admin-chart" data-visitor-chart-panel="monthly">
                    <canvas
                        class="admin-chart-canvas"
                        data-admin-chart-canvas
                        height="240"
                        aria-label="{$text.monthly} {$text.visitorStatistics}"
                    ></canvas>
                    <div class="sr-only" data-admin-chart-data>
                        {foreach $visitorGraph.monthly as $point}
                            <span data-label="{$point.label}" data-value="{$point.value}">{$point.label}: {$point.value} {$text.visits}</span>
                        {/foreach}
                    </div>
                </div>
                <div class="admin-chart" data-visitor-chart-panel="daily" hidden>
                    <canvas
                        class="admin-chart-canvas"
                        data-admin-chart-canvas
                        height="240"
                        aria-label="{$text.daily} {$text.visitorStatistics}"
                    ></canvas>
                    <div class="sr-only" data-admin-chart-data>
                        {foreach $visitorGraph.daily as $point}
                            <span data-label="{$point.label}" data-value="{$point.value}">{$point.label}: {$point.value} {$text.visits}</span>
                        {/foreach}
                    </div>
                </div>
            </div>
        </section>
    {/if}
    <div class="row admin-dashboard-metrics">
        {foreach $metrics as $metric}
            <div class="col-sm-6 col-xl-4">
                <section class="card card-featured-left card-featured-primary admin-card admin-card-structured mb-3">
                    <div class="card-body">
                        <div class="widget-summary">
                            <div class="widget-summary-col">
                                <div class="summary">
                                    <h2 class="title">{$metric.label}</h2>
                                    <div class="info">
                                        <strong class="amount admin-metric">{$metric.value}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        {/foreach}
    </div>
    <section class="card admin-card admin-card-structured mb-3">
        <header class="card-header">
            <h2 class="card-title">{$text.runtimeInformation}</h2>
        </header>
        <div class="card-body">
            <dl class="admin-definition-list mb-0">
                {foreach $runtimeInformation as $entry}
                    <dt>{$entry.label}</dt>
                    <dd>{$entry.value}</dd>
                {/foreach}
            </dl>
        </div>
    </section>
    {if $showUpdateStatus}
        <section class="card admin-card admin-card-structured admin-update-widget mb-3">
            <header class="card-header">
                <h2 class="card-title">{$text.updatesTitle}</h2>
            </header>
            <div class="card-body">
                <form
                    action="{$updateStatusUrl}"
                    method="post"
                    data-admin-update-widget
                    data-error-message="{$text.updateCheckFailed}"
                >
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <input type="hidden" name="confirm" value="dashboard">
                </form>
                <p class="admin-update-widget-message" data-update-message role="status" aria-live="polite">{$text.updateChecking}</p>
                <dl class="admin-definition-list">
                    <dt>{$text.updateStatusLabel}</dt>
                    <dd data-update-status>—</dd>
                    <dt>{$text.updateCurrentVersion}</dt>
                    <dd data-update-local-version>—</dd>
                    <dt>{$text.updateLatestVersion}</dt>
                    <dd data-update-remote-version>—</dd>
                    <dt>{$text.updateCheckedAt}</dt>
                    <dd data-update-checked-at>—</dd>
                </dl>
                <a class="btn btn-primary admin-button" href="{$updatesUrl}">{$text.updateOpen}</a>
            </div>
        </section>
    {/if}
{elseif $section === 'logs'}
    <form class="card admin-card admin-search" action="{$baseUrl}" method="get">
        <label class="form-group admin-field">
            <span>{$text.module}</span>
            <input name="module" type="text" value="{$module}" maxlength="80">
        </label>
        <label class="form-group admin-field">
            <span>{$text.search}</span>
            <input name="search" type="search" value="{$search}" maxlength="120">
        </label>
        <button type="submit">{$text.search}</button>
    </form>
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{$text.date}</th>
                    <th>{$text.module}</th>
                    <th>{$text.account}</th>
                    <th>{$text.event}</th>
                    <th>{$text.message}</th>
                    <th>{$text.statusLabel}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $logs as $log}
                    <tr>
                        <td>{$log.time|date_format:'%Y-%m-%d %H:%M'}</td>
                        <td>{$log.module}</td>
                        <td>{$log.user_id}</td>
                        <td>{$log.event}</td>
                        <td>{$log.message}</td>
                        <td>{$log.status}</td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="6" class="admin-empty">{$text.noEntries}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    <nav class="admin-pagination">
        {if $previousUrl}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$previousUrl}">{$text.previous}</a>{/if}
        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$nextUrl}">{$text.next}</a>
    </nav>
    <section class="card admin-card">
        <h2>{lang('systemLogs', 'admin')}</h2>
        <form class="admin-inline-form" action="{$baseUrl}" method="get">
            <label class="form-group admin-field">
                <span>{lang('logFile', 'admin')}</span>
                <select name="file">
                    {foreach $systemLogFiles as $file}
                        <option value="{$file}"{if $selectedLogFile === $file} selected{/if}>{$file}</option>
                    {/foreach}
                </select>
            </label>
            <button type="submit">{$text.search}</button>
        </form>
        <pre class="admin-log-output">{$systemLog}</pre>
    </section>
{elseif $section === 'email'}
    <section class="card admin-card admin-card-structured mb-3" id="mail-queue">
        <header class="card-header">
            <h2 class="card-title">{$text.mailQueue}</h2>
        </header>
        <div class="card-body">
            <p>{$text.mailQueueDescription}</p>
            <div class="table-responsive admin-table-wrap mb-0">
                <table class="table table-responsive-md mb-0 admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{$text.mailQueueType}</th>
                            <th>{$text.mailQueueState}</th>
                            <th>{$text.mailQueueAttempts}</th>
                            <th>{$text.date}</th>
                            <th>{$text.mailQueueAvailableAt}</th>
                            <th>{$text.actions}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $mailQueue as $job}
                            <tr>
                                <td>{$job.id}</td>
                                <td>{$job.type}</td>
                                <td><span class="badge bg-{$job.stateClass}">{$job.state}</span></td>
                                <td>{$job.attempts}</td>
                                <td>{$job.createdAt}</td>
                                <td>{$job.availableAt}</td>
                                <td>
                                    {if $job.failed}
                                        <div class="admin-inline-actions">
                                            <form
                                                action="{$job.retryUrl}"
                                                method="post"
                                                data-confirm-title="{$text.mailQueueRetryConfirmTitle}"
                                                data-confirm-text="{$text.mailQueueRetryConfirmText}"
                                            >
                                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                                <input type="hidden" name="confirm" value="retry">
                                                <button type="submit">{$text.mailQueueRetry}</button>
                                            </form>
                                            <form
                                                action="{$job.discardUrl}"
                                                method="post"
                                                data-confirm-title="{$text.mailQueueDiscardConfirmTitle}"
                                                data-confirm-text="{$text.mailQueueDiscardConfirmText}"
                                            >
                                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                                <input type="hidden" name="confirm" value="discard">
                                                <button class="btn btn-danger admin-button-danger" type="submit">{$text.mailQueueDiscard}</button>
                                            </form>
                                        </div>
                                    {else}
                                        <span aria-hidden="true">—</span>
                                    {/if}
                                </td>
                            </tr>
                        {foreachelse}
                            <tr><td colspan="7" class="admin-empty">{$text.noEntries}</td></tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <section class="card admin-card">
        <h2>{$text.template}</h2>
        {foreach $templates as $template}
            <form class="admin-form admin-subcard" action="{$template.saveUrl}" method="post">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <strong>{$template.template_name}</strong>
                <label class="form-group admin-field">
                    <textarea name="content" maxlength="100000" required>{$template.content}</textarea>
                </label>
                <button type="submit">{$text.save}</button>
            </form>
        {foreachelse}
            <p class="admin-empty">{$text.noEntries}</p>
        {/foreach}
    </section>
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead><tr><th>{$text.date}</th><th>{$text.account}</th><th>{$text.email}</th><th>{$text.subject}</th></tr></thead>
            <tbody>
                {foreach $emailLogs as $log}
                    <tr><td>{$log.timestamp}</td><td>{$log.uid}</td><td>{$log.email}</td><td>{$log.subject}</td></tr>
                {foreachelse}
                    <tr><td colspan="4" class="admin-empty">{$text.noEntries}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{elseif $section === 'cache'}
    <section class="card admin-card">
        <p>{$text.cacheFiles}: <strong>{$cache.files}</strong></p>
        <p>{$text.cacheSize}: <strong>{$cache.bytes}</strong></p>
        <form action="{$baseUrl}/clear" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="clear">
            <button class="btn btn-danger admin-button-danger" type="submit">{$text.clearCache}</button>
        </form>
    </section>
{elseif $section === 'sessions'}
    <section class="card admin-card">
        <form action="{$baseUrl}/purge" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="purge">
            <button type="submit">{$text.purgeExpired}</button>
        </form>
    </section>
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead><tr><th>{$text.account}</th><th>{$text.lastSeen}</th></tr></thead>
            <tbody>
                {foreach $visitors as $visitor}
                    <tr><td>{$visitor.nickname|default:$visitor.account_id}</td><td>{$visitor.last_seen_at}</td></tr>
                {foreachelse}
                    <tr><td colspan="2" class="admin-empty">{$text.noEntries}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{elseif $section === 'backups'}
    {include file='database_backups.tpl'}
    <section class="card admin-card">
        <h3>{$databaseBackupText.legacy}</h3>
    </section>
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead><tr><th>{$text.date}</th><th>{$text.cacheSize}</th><th>{$text.actions}</th></tr></thead>
            <tbody>
                {foreach $backups as $backup}
                    <tr>
                        <td>{$backup.created}</td>
                        <td>{$backup.sizeMb} MB</td>
                        <td>
                            <div class="admin-inline-actions">
                                <a class="btn btn-secondary admin-button admin-button-secondary" href="{$baseUrl}/{$backup.id}/download">{$text.download}</a>
                                <form action="{$baseUrl}/{$backup.id}/restore" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="confirm" value="restore">
                                    <button type="submit">{$text.restore}</button>
                                </form>
                                <form action="{$baseUrl}/{$backup.id}/delete" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="confirm" value="delete">
                                    <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                {foreachelse}
                    <tr><td colspan="3" class="admin-empty">{$text.noEntries}</td></tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{/if}
