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
    <div class="acp-overview{if !$showVisitorGraph} acp-no-chart{/if}">
        <section class="card acp-intro">
            <div>
                <h1>{$sectionTitle}</h1>
                <p>{$text.activeVisitors}</p>
                <strong><i aria-hidden="true"></i>{$activeVisitors}</strong>
            </div>
            <svg viewBox="0 0 270 170" aria-hidden="true" focusable="false">
                <defs>
                    <linearGradient id="sky" x2="0" y2="1">
                        <stop stop-color="#777aff" stop-opacity=".48"/>
                        <stop offset="1" stop-color="#6468ff" stop-opacity="0"/>
                    </linearGradient>
                    <linearGradient id="roof" x2="1" y2="1">
                        <stop stop-color="#bcbaff"/><stop offset="1" stop-color="#696cff"/>
                    </linearGradient>
                    <g id="spire">
                        <path d="M-11 0H11V61H-11Z" fill="#7778ce"/>
                        <path d="M-11 0H0V61H-11Z" fill="#a3a4fc"/>
                        <path d="M-15 1 0-33 15 1Z" fill="url(#roof)"/>
                        <path d="M0-33 15 1H0Z" fill="#5354bd"/>
                        <path d="M-15 1H15L11 7H-11Z" fill="#444598"/>
                        <path d="M-5 24V15Q-3 10-1 15V24Z" fill="#ffe5a6"/>
                        <path d="M4 24V15Q6 10 8 15V24Z" fill="#303065"/>
                    </g>
                    <path id="pine" d="M0-43 -8-24H-5L-12-11H-7L-15 0H15L7-11H12L5-24H8Z"/>
                </defs>
                <circle cx="144" cy="99" r="90" fill="url(#sky)"/>
                <circle cx="186" cy="60" r="32" fill="#b9c9ff"/>
                <path fill="#eaeeff" d="m43 70 2-6 2 6 6 2-6 2-2 6-2-6-6-2zm173-41 2-8 2 8 7 2-7 2-2 7-2-7-7-2zM80 24l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/>
                <path fill="#535498" d="M0 170 63 98l15 10 30-42 45 60 15-20 21 9 29-34 52 89Z"/>
                <path fill="#41427e" d="M0 170 58 122l16 5 34-32 48 36 42-24 72 63Z"/>
                <path stroke="#b8c0ff" stroke-width="2" d="M133 42V8"/>
                <path fill="#43def0" d="M134 9q13 6 29 1l-9 9 7 6q-15 4-27-1Z"/>
                <use href="#spire" x="133" y="66"/>
                <use href="#spire" x="105" y="92"/>
                <use href="#spire" x="162" y="85"/>
                <path fill="#6566bf" d="M95 105h78v46H95z"/>
                <path fill="#9ea5ff" d="M95 105h9v8h8v-8h8v8h9v-8h9v8h8v-8h9v8h8v-8h10v13H95Z"/>
                <path fill="#272952" d="M119 151v-13q14-25 28 0v13Z"/>
                <path fill="#414179" d="M18 170l65-30 52 4 43-7 74 33Z"/>
                <g fill="#343567">
                    <use href="#pine" x="80" y="149"/><use href="#pine" x="193" y="145"/>
                    <use href="#pine" x="47" y="162"/><use href="#pine" x="231" y="162"/>
                </g>
                <path fill="#7175da" d="m130 144-17 8 18 7-41 11h81l-43-17 11-9Z"/>
                <path fill="#2b2c40" d="M0 170v-13l53-5 65 18zm149 0 57-19 64 6v13z"/>
            </svg>
        </section>
        {foreach $metrics as $metric}
            <section class="card acp-stat acp-{$metric.key}">
                <span class="acp-symbol" aria-hidden="true"><i class="bx {$metric.icon}"></i></span>
                <h2>{$metric.label}</h2>
                <strong class="admin-metric">{$metric.value}</strong>
            </section>
        {/foreach}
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
        <div class="acp-system">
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
        </div>
    </div>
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
