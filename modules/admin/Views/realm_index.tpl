<header class="admin-page-header">
    <div>
        <h1>{lang('realmHeading', 'admin')}</h1>
    </div>
    <a class="btn btn-primary admin-button" href="{$createUrl}">{lang('createRealm', 'admin')}</a>
</header>
{if $hasMessage}
    <p class="alert alert-success admin-status" role="status">{$message}</p>
{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}
            <p>{$error}</p>
        {/foreach}
    </div>
{/if}
{if $diagnosticRan}
    <div class="alert {if $hasDiagnosticIssues}alert-warning{else}alert-success{/if}" role="status">
        <strong>
            {if $hasDiagnosticIssues}
                {lang('schemaIssuesHeading', 'admin')}
            {else}
                {lang('schemaCompatible', 'admin')}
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
{if $hasRealms}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{lang('realmName', 'admin')}</th>
                    <th>{lang('gameHost', 'admin')}</th>
                    <th>{lang('emulator', 'admin')}</th>
                    <th>{lang('realmExpansion', 'admin')}</th>
                    <th>{lang('actions', 'admin')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $realms as $realm}
                    <tr>
                        <td><strong>{$realm.name}</strong></td>
                        <td>{$realm.hostname}</td>
                        <td>{$realm.emulator}</td>
                        <td>{$realm.expansionName}</td>
                        <td>
                            <div class="admin-inline-actions">
                                <a class="btn btn-secondary admin-button admin-button-secondary" href="{$realm.editUrl}">
                                    {lang('editRealm', 'admin')}
                                </a>
                                <form action="{$realm.testUrl}" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <button class="btn btn-secondary admin-button-secondary" type="submit">
                                        {lang('testConsole', 'admin')}
                                    </button>
                                </form>
                                <form action="{$realm.diagnoseUrl}" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <button class="btn btn-secondary admin-button-secondary" type="submit">
                                        {lang('diagnoseSchema', 'admin')}
                                    </button>
                                </form>
                                <form action="{$realm.deleteUrl}" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="confirm" value="delete">
                                    <button class="btn btn-danger admin-button-danger" type="submit">
                                        {lang('deleteRealm', 'admin')}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p class="card admin-card admin-empty">{lang('noRealms', 'admin')}</p>
{/if}
