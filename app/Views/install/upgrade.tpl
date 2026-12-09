{include file='install/header.tpl'}
<section class="installer-section">
    <div class="installer-section-heading">
        <h1>{lang('upgradeTitle', 'installer')}</h1>
        <p>{lang('upgradeIntro', 'installer')}</p>
    </div>
    {include file='install/_errors.tpl'}
    <div class="alert alert-warning">{lang('upgradeWarning', 'installer')}</div>
    {if $hasJob}
        <div class="card mb-3"><div class="card-body" aria-live="polite" data-upgrade-progress>
            <p><strong>{lang('upgradeProgress', 'installer')}</strong></p>
            <p data-upgrade-phase>{$report.phaseLabel}: {$report.table} ({$report.index} / {$report.total})</p>
            <p data-upgrade-message role="alert" tabindex="-1"
               data-request-error="{lang('ajaxError', 'installer')}"
               data-failed-help="{lang('upgradeFailedHelp', 'installer')}">{$upgradeMessage}</p>
            <button type="button" class="btn btn-outline-light" data-upgrade-reload hidden>{lang('upgradeReload', 'installer')}</button>
        </div></div>
        {if $report.phase == 'ready'}
            <div class="alert alert-success">{lang('upgradeReady', 'installer')}</div>
            <form method="post" action="{$upgradeActivateUrl}">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <input type="hidden" name="confirm" value="activate-copy">
                <button class="btn btn-primary" type="submit">{lang('upgradeActivate', 'installer')}</button>
            </form>
        {elseif $report.phase == 'failed'}
            <div class="alert alert-danger">{lang('upgradeFailedHelp', 'installer')}</div>
        {elseif $report.phase == 'activated'}
            <div class="alert alert-success">{lang('upgradeReady', 'installer')}</div>
        {else}
            <form method="post" action="{$upgradeStepUrl}" data-upgrade-run>
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-upgrade-csrf>
                <button class="btn btn-primary" type="submit">{lang('upgradeRun', 'installer')}</button>
            </form>
        {/if}
    {/if}
    {if !$hasJob || $report.phase == 'failed'}
        <form method="post" action="{$upgradeStartUrl}">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <div class="row g-3 mb-4">
                {foreach ['source', 'cms', 'account'] as $prefix}
                    <fieldset class="col-lg-4">
                        <legend class="h5">{if $prefix == 'source'}{lang('upgradeSource', 'installer')}{elseif $prefix == 'cms'}{lang('upgradeTarget', 'installer')}{else}{lang('authentication', 'installer')}{/if}</legend>
                        <label class="form-label" for="{$prefix}-host">{lang('host', 'installer')}</label>
                        <input class="form-control mb-3" id="{$prefix}-host" name="{$prefix}_hostname" placeholder="{lang('placeholderHost', 'installer')}" maxlength="253" required autocomplete="off">
                        <label class="form-label" for="{$prefix}-port">{lang('port', 'installer')}</label>
                        <input class="form-control mb-3" id="{$prefix}-port" name="{$prefix}_port" value="3306" type="number" min="1" max="65535" required>
                        <label class="form-label" for="{$prefix}-db">{lang('database', 'installer')}</label>
                        <input class="form-control mb-3" id="{$prefix}-db" name="{$prefix}_database" placeholder="{if $prefix == 'source'}{lang('placeholderSourceDatabase', 'installer')}{elseif $prefix == 'cms'}{lang('placeholderCmsDatabase', 'installer')}{else}{lang('placeholderAuthDatabase', 'installer')}{/if}" maxlength="64" required autocomplete="off">
                        <label class="form-label" for="{$prefix}-user">{lang('user', 'installer')}</label>
                        <input class="form-control mb-3" id="{$prefix}-user" name="{$prefix}_username" placeholder="{lang('placeholderUser', 'installer')}" maxlength="128" required autocomplete="off">
                        <label class="form-label" for="{$prefix}-password">{lang('password', 'installer')}</label>
                        <input class="form-control mb-3" id="{$prefix}-password" name="{$prefix}_password" placeholder="{lang('placeholderPassword', 'installer')}" type="password" maxlength="255" autocomplete="new-password">
                    </fieldset>
                {/foreach}
            </div>
            <label class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="confirm" value="copy-v2" required>
                <span class="form-check-label">{lang('upgradeConfirm', 'installer')}</span>
            </label>
            <button class="btn btn-primary" type="submit">{lang('upgradeStart', 'installer')}</button>
        </form>
    {/if}
    <p class="mt-4"><a href="{$databaseUrl}">{lang('upgradeNew', 'installer')}</a></p>
</section>
<script src="{$upgradeScriptUrl}" defer></script>
{include file='install/_footer.tpl'}
