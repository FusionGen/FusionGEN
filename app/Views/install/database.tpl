{include file='install/header.tpl'}

<section class="installer-section">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepDatabases', 'installer')}</span>
        <h1>{lang('databaseHeading', 'installer')}</h1>
        <p>{lang('databaseIntro', 'installer')}</p>
    </div>

    {include file='install/_errors.tpl'}

    <div class="alert alert-info mb-4">
        <strong>{lang('upgradeNew', 'installer')}</strong>
        <p class="mb-2">{lang('upgradeChoice', 'installer')}</p>
        <a class="btn btn-outline-primary" href="{$upgradeUrl}">{lang('upgradeTitle', 'installer')}</a>
    </div>

    <form action="{$databaseUrl}" method="post" data-installer-form novalidate>
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

        <div class="row g-4">
            {foreach $connections as $prefix => $connection}
                <div class="col-xl-6">
                    <fieldset class="installer-fieldset h-100">
                        <legend>
                            <span class="installer-legend-icon" aria-hidden="true">{if $prefix == 'cms'}C{else}A{/if}</span>
                            <span>
                                {$connection.label}
                                <small>{if $prefix == 'cms'}{lang('cmsDatabaseHelp', 'installer')}{else}{lang('authDatabaseHelp', 'installer')}{/if}</small>
                            </span>
                        </legend>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="{$prefix}-hostname">{lang('host', 'installer')}</label>
                                <input class="form-control" id="{$prefix}-hostname" name="{$prefix}_hostname" placeholder="{lang('placeholderHost', 'installer')}" value="{$connection.hostname}" autocomplete="off" required maxlength="253">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="{$prefix}-port">{lang('port', 'installer')}</label>
                                <input class="form-control" id="{$prefix}-port" name="{$prefix}_port" value="{$connection.port}" inputmode="numeric" required min="1" max="65535">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="{$prefix}-username">{lang('user', 'installer')}</label>
                                <input class="form-control" id="{$prefix}-username" name="{$prefix}_username" placeholder="{lang('placeholderUser', 'installer')}" value="{$connection.username}" autocomplete="off" required maxlength="128">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="{$prefix}-password">{lang('password', 'installer')}</label>
                                <input class="form-control" id="{$prefix}-password" name="{$prefix}_password" placeholder="{lang('placeholderPassword', 'installer')}" type="password" value="{$connection.password}" autocomplete="new-password" maxlength="255" aria-describedby="{$prefix}-password-help">
                            </div>
                            <div class="col-12">
                                <small class="form-text" id="{$prefix}-password-help">{lang('passwordOptional', 'installer')}</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="{$prefix}-database">{lang('database', 'installer')}</label>
                                <input class="form-control" id="{$prefix}-database" name="{$prefix}_database" placeholder="{if $prefix == 'cms'}{lang('placeholderCmsDatabase', 'installer')}{else}{lang('placeholderAuthDatabase', 'installer')}{/if}" value="{$connection.database}" autocomplete="off" required maxlength="128">
                            </div>
                        </div>
                    </fieldset>
                </div>
            {/foreach}
        </div>

        <div class="installer-security-note">
            <span aria-hidden="true">◆</span>
            <span>{lang('credentialsPrivate', 'installer')}</span>
        </div>

        <div class="installer-actions">
            <button class="btn btn-primary btn-lg" type="submit">
                <span data-button-label>{lang('testSaveConnections', 'installer')}</span>
                <span class="spinner-border spinner-border-sm d-none" data-button-spinner aria-hidden="true"></span>
            </button>
        </div>
    </form>
</section>

{include file='install/_footer.tpl'}
