{include file='install/header.tpl'}

<section class="installer-section">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepRealms', 'installer')}</span>
        <h1>{lang('realmsHeading', 'installer')}</h1>
        <p>{lang('realmsIntro', 'installer')}</p>
    </div>

    {include file='install/_errors.tpl'}

    {if $hasWarning}
        <div class="alert alert-warning" role="status">{$warning}</div>
    {/if}

    {if $diagnosticRan}
        <div class="alert {if $hasDiagnosticIssues}alert-warning{else}alert-success{/if}" role="status">
            <strong>
                {if $hasDiagnosticIssues}
                    {lang('schemaIssuesHeading', 'installer')}
                {else}
                    {lang('schemaCompatible', 'installer')}
                {/if}
            </strong>
            {if $hasDiagnosticIssues}
                <ul class="mb-0 mt-2">
                    {foreach $diagnosticMessages as $diagnosticMessage}
                        <li>{$diagnosticMessage}</li>
                    {/foreach}
                </ul>
            {/if}
        </div>
    {/if}

    {if !$available}
        <div class="alert alert-warning mb-0" role="alert">{lang('schemaBeforeRealms', 'installer')}</div>
    {else}
        {if $hasRealms}
            <div class="installer-configured-list">
                <div class="installer-configured-heading">
                    <h2>{lang('configuredRealms', 'installer')}</h2>
                    <span class="badge text-bg-success">{lang('configuredBadge', 'installer')}</span>
                </div>
                <div class="row g-3">
                    {foreach $realms as $realm}
                        <div class="col-lg-6">
                            <div class="installer-realm-card">
                                <span class="installer-realm-id">#{$realm.id}</span>
                                <div>
                                    <strong>{$realm.name}</strong>
                                    <span>{$realm.emulator} · {$realm.expansionName}</span>
                                </div>
                            </div>
                        </div>
                    {/foreach}
                </div>
                <div class="mt-4">
                    <a class="btn btn-outline-light" href="{$settingsUrl}" data-installer-link>
                        {lang('continueSettings', 'installer')}
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        {/if}

        <form action="{$realmUrl}" method="post" data-installer-form novalidate>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-installer-csrf>

            <fieldset class="installer-fieldset mb-4">
                <legend>
                    <span class="installer-legend-icon" aria-hidden="true">1</span>
                    <span>{lang('databaseAccess', 'installer')}</span>
                </legend>
                <div class="row g-4">
                    {foreach ['char', 'world'] as $databaseType}
                        {assign var=hostnameField value=$databaseType|cat:'_hostname'}
                        {assign var=portField value=$databaseType|cat:'_port'}
                        {assign var=usernameField value=$databaseType|cat:'_username'}
                        {assign var=passwordField value=$databaseType|cat:'_password'}
                        {assign var=databaseField value=$databaseType|cat:'_database'}
                        <div class="col-xl-6">
                            <div class="installer-connection-card h-100">
                                <h2 class="h5">{if $databaseType == 'char'}{lang('charactersDatabase', 'installer')}{else}{lang('worldDatabase', 'installer')}{/if}</h2>
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label" for="{$databaseType}-hostname">{lang('host', 'installer')}</label>
                                        <input class="form-control" id="{$databaseType}-hostname" name="{$databaseType}_hostname" placeholder="{lang('placeholderHost', 'installer')}" value="{$input[$hostnameField]}" autocomplete="off" required maxlength="253">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="{$databaseType}-port">{lang('port', 'installer')}</label>
                                        <input class="form-control" id="{$databaseType}-port" name="{$databaseType}_port" value="{$input[$portField]}" inputmode="numeric" required min="1" max="65535">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="{$databaseType}-username">{lang('user', 'installer')}</label>
                                        <input class="form-control" id="{$databaseType}-username" name="{$databaseType}_username" placeholder="{lang('placeholderUser', 'installer')}" value="{$input[$usernameField]}" autocomplete="off" required maxlength="128">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="{$databaseType}-password">{lang('password', 'installer')}</label>
                                        <input class="form-control" id="{$databaseType}-password" name="{$databaseType}_password" placeholder="{lang('placeholderPassword', 'installer')}" type="password" value="{$input[$passwordField]}" autocomplete="new-password" maxlength="255">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="{$databaseType}-database">{lang('database', 'installer')}</label>
                                        <input class="form-control" id="{$databaseType}-database" name="{$databaseType}_database" placeholder="{if $databaseType == 'char'}{lang('placeholderCharacterDatabase', 'installer')}{else}{lang('placeholderWorldDatabase', 'installer')}{/if}" value="{$input[$databaseField]}" autocomplete="off" required maxlength="128">
                                    </div>
                                </div>
                            </div>
                        </div>
                    {/foreach}
                </div>
            </fieldset>

            <fieldset class="installer-fieldset mb-4">
                <legend>
                    <span class="installer-legend-icon" aria-hidden="true">2</span>
                    <span>{lang('realmDetails', 'installer')}</span>
                </legend>
                <div
                    class="installer-schema-assistant mb-4"
                    data-auth-schema-assistant
                    data-detection-url="{$authSchemaDetectionUrl}"
                    data-error="{lang('authSchemaDetectionFailed', 'installer')}"
                >
                    <div>
                        <strong>{lang('authSchemaAssistant', 'installer')}</strong>
                        <p>{lang('authSchemaAssistantHelp', 'installer')}</p>
                    </div>
                    <button class="btn btn-outline-light" type="button" data-auth-schema-detect>
                        <span data-auth-schema-button-label>{lang('detectCompatibleEmulators', 'installer')}</span>
                        <span class="spinner-border spinner-border-sm d-none" data-auth-schema-spinner aria-hidden="true"></span>
                    </button>
                    <div class="alert d-none mb-0" role="status" tabindex="-1" data-auth-schema-result></div>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="realm-hostname">{lang('realmHost', 'installer')}</label>
                        <input class="form-control" id="realm-hostname" name="hostname" placeholder="{lang('placeholderRealmHost', 'installer')}" value="{$input.hostname}" autocomplete="off" required maxlength="253">
                        <div class="form-text">{lang('realmHostHelp', 'installer')}</div>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="realm-name">{lang('realmName', 'installer')}</label>
                        <input class="form-control" id="realm-name" name="realm_name" placeholder="{lang('placeholderRealmName', 'installer')}" value="{$input.realm_name}" required maxlength="255">
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label" for="realm-emulator">{lang('emulator', 'installer')}</label>
                        <select class="form-select" id="realm-emulator" name="emulator" required>
                            <option value="">{lang('chooseEmulator', 'installer')}</option>
                            {foreach $emulators as $id => $label}
                                <option value="{$id}"{if $input.emulator == $id} selected{/if}>{$label}</option>
                            {/foreach}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="realm-expansion">{lang('realmExpansion', 'installer')}</label>
                        <select class="form-select" id="realm-expansion" name="expansion" required>
                            {foreach $expansions as $id => $name}
                                <option value="{$id}"{if $input.expansion == $id} selected{/if}>{$name}</option>
                            {/foreach}
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="realm-port">{lang('realmPort', 'installer')}</label>
                        <input class="form-control" id="realm-port" name="realm_port" value="{$input.realm_port}" inputmode="numeric" required min="1" max="65535">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="population-cap">{lang('populationCap', 'installer')}</label>
                        <input class="form-control" id="population-cap" name="cap" value="{$input.cap}" inputmode="numeric" required min="1" max="10000">
                    </div>
                </div>
            </fieldset>

            <fieldset class="installer-fieldset">
                <legend>
                    <span class="installer-legend-icon" aria-hidden="true">3</span>
                    <span>
                        {lang('consoleAccess', 'installer')}
                        <small>{lang('optional', 'installer')}</small>
                    </span>
                </legend>
                <p class="installer-fieldset-help">{lang('consoleHelp', 'installer')}</p>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label" for="console-username">{lang('consoleUser', 'installer')}</label>
                        <input class="form-control" id="console-username" name="console_username" placeholder="{lang('placeholderConsoleUsername', 'installer')}" value="{$input.console_username}" autocomplete="off" maxlength="128">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="console-password">{lang('consolePassword', 'installer')}</label>
                        <input class="form-control" id="console-password" name="console_password" placeholder="{lang('placeholderConsolePassword', 'installer')}" type="password" value="{$input.console_password}" autocomplete="new-password" maxlength="255">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="console-port">{lang('consolePort', 'installer')}</label>
                        <input class="form-control" id="console-port" name="console_port" value="{$input.console_port}" inputmode="numeric" min="1" max="65535">
                    </div>
                </div>
            </fieldset>

            <div class="installer-actions">
                <button class="btn btn-primary btn-lg" type="submit">
                    <span data-button-label>{lang('testAddRealm', 'installer')}</span>
                    <span class="spinner-border spinner-border-sm d-none" data-button-spinner aria-hidden="true"></span>
                </button>
            </div>
        </form>
    {/if}
</section>

{include file='install/_footer.tpl'}
