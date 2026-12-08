<header class="admin-page-header">
    <div><h1>{$heading}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$backUrl}">{lang('backToRealms', 'admin')}</a>
</header>
        {if $hasErrors}
            <div class="alert alert-danger admin-alert" role="alert">
                {foreach $errors as $error}
                    <p>{$error}</p>
                {/foreach}
            </div>
        {/if}
        <form class="card admin-card admin-form" action="{$action}" method="post" autocomplete="off">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <p>
                <label for="realm_name">{lang('realmName', 'admin')}</label>
                <input id="realm_name" name="realm_name" type="text" value="{$input.realm_name}" maxlength="255" required>
            </p>
            <p>
                <label for="hostname">{lang('realmHost', 'admin')}</label>
                <input id="hostname" name="hostname" type="text" value="{$input.hostname}" maxlength="253" required>
            </p>
            <fieldset>
                <legend>{lang('charactersDatabase', 'admin')}</legend>
                <p>
                    <label for="char_hostname">{lang('host', 'admin')}</label>
                    <input id="char_hostname" name="char_hostname" type="text" value="{$input.char_hostname}" maxlength="253" required>
                </p>
                <p>
                    <label for="char_port">{lang('port', 'admin')}</label>
                    <input id="char_port" type="number" name="char_port" value="{$input.char_port}" min="1" max="65535" required>
                </p>
                <p>
                    <label for="char_username">{lang('user', 'admin')}</label>
                    <input id="char_username" name="char_username" type="text" value="{$input.char_username}" maxlength="128" required>
                </p>
                <p>
                    <label for="char_password">{lang('password', 'admin')}</label>
                    <input id="char_password" type="password" name="char_password" maxlength="255" autocomplete="new-password">
                    <small>{lang('passwordUnchangedWhenEmpty', 'admin')}</small>
                </p>
                <p>
                    <label for="char_database">{lang('database', 'admin')}</label>
                    <input id="char_database" name="char_database" type="text" value="{$input.char_database}" maxlength="128" required>
                </p>
            </fieldset>
            <fieldset>
                <legend>{lang('worldDatabase', 'admin')}</legend>
                <p>
                    <label for="world_hostname">{lang('host', 'admin')}</label>
                    <input id="world_hostname" name="world_hostname" type="text" value="{$input.world_hostname}" maxlength="253" required>
                </p>
                <p>
                    <label for="world_port">{lang('port', 'admin')}</label>
                    <input id="world_port" type="number" name="world_port" value="{$input.world_port}" min="1" max="65535" required>
                </p>
                <p>
                    <label for="world_username">{lang('user', 'admin')}</label>
                    <input id="world_username" name="world_username" type="text" value="{$input.world_username}" maxlength="128" required>
                </p>
                <p>
                    <label for="world_password">{lang('password', 'admin')}</label>
                    <input id="world_password" type="password" name="world_password" maxlength="255" autocomplete="new-password">
                    <small>{lang('passwordUnchangedWhenEmpty', 'admin')}</small>
                </p>
                <p>
                    <label for="world_database">{lang('database', 'admin')}</label>
                    <input id="world_database" name="world_database" type="text" value="{$input.world_database}" maxlength="128" required>
                </p>
            </fieldset>
            <p>
                <label for="cap">{lang('populationCap', 'admin')}</label>
                <input id="cap" type="number" name="cap" value="{$input.cap}" min="1" max="10000" required>
            </p>
            <p>
                <label for="expansion">{lang('realmExpansion', 'admin')}</label>
                <select id="expansion" name="expansion" required>
                    {foreach $expansions as $expansion}
                        <option value="{$expansion.id}"{if $expansion.selected} selected{/if}>{$expansion.name}</option>
                    {/foreach}
                </select>
            </p>
            <p>
                <label for="realm_port">{lang('realmPort', 'admin')}</label>
                <input id="realm_port" type="number" name="realm_port" value="{$input.realm_port}" min="1" max="65535" required>
            </p>
            <p>
                <label for="emulator">{lang('emulator', 'admin')}</label>
                <select id="emulator" name="emulator" required>
                    <option value="">{lang('chooseEmulator', 'admin')}</option>
                    {foreach $emulators as $emulator}
                        <option value="{$emulator.slug}"{if $emulator.selected} selected{/if}>{$emulator.label}</option>
                    {/foreach}
                </select>
            </p>
            <fieldset>
                <legend>{lang('consoleSettings', 'admin')}</legend>
                <p>
                    <label for="console_username">{lang('consoleUser', 'admin')}</label>
                    <input id="console_username" name="console_username" type="text" value="{$input.console_username}" maxlength="128">
                </p>
                <p>
                    <label for="console_password">{lang('consolePassword', 'admin')}</label>
                    <input id="console_password" type="password" name="console_password" value="{$input.console_password}" maxlength="255" autocomplete="new-password">
                    <small>{lang('passwordUnchangedWhenEmpty', 'admin')}</small>
                </p>
                <p>
                    <label for="console_port">{lang('consolePort', 'admin')}</label>
                    <input id="console_port" type="number" name="console_port" value="{$input.console_port}" min="1" max="65535">
                </p>
            </fieldset>
            <button type="submit">{lang('saveRealm', 'admin')}</button>
        </form>
