<header class="admin-page-header">
    <div>
        <h1>{lang('moduleHeading', 'admin')}</h1>
    </div>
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
<section class="card admin-card">
    <form action="{$uploadAction}" method="post" enctype="multipart/form-data">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <label class="form-group admin-field">
            <span>{lang('moduleArchive', 'admin')}</span>
            <input type="file" name="module" accept=".zip,application/zip" required>
            <small>{lang('moduleUploadInfo', 'admin')}</small>
        </label>
        <button type="submit">{lang('uploadModule', 'admin')}</button>
    </form>
</section>
{if $hasModules}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{lang('module', 'admin')}</th>
                    <th>{lang('version', 'admin')}</th>
                    <th>{lang('description', 'admin')}</th>
                    <th>{lang('dependencies', 'admin')}</th>
                    <th>{lang('modulePlatform', 'admin')}</th>
                    <th>{lang('databaseMigrations', 'admin')}</th>
                    <th>{lang('statusLabel', 'admin')}</th>
                    <th>{lang('actions', 'admin')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $modules as $module}
                    <tr>
                        <td>
                            <strong>{$module.name}</strong><br>
                            <small>{$module.slug}</small>
                        </td>
                        <td>{$module.version}</td>
                        <td class="module-description">{$module.description}</td>
                        <td>
                            {if $module.hasDependencies}
                                {foreach $module.dependencies as $dependency}
                                    <div>
                                        <code>{$dependency.slug} {$dependency.constraint}</code>
                                        <span class="admin-badge{if $dependency.satisfied} admin-badge-success{/if}">
                                            {$dependency.statusText}
                                        </span>
                                    </div>
                                {/foreach}
                            {else}
                                <span class="text-muted">{lang('noDependencies', 'admin')}</span>
                            {/if}
                        </td>
                        <td>
                            <span class="admin-badge{if $module.platformCompatible} admin-badge-success{/if}">
                                {$module.platformStatus}
                            </span>
                        </td>
                        <td>
                            <span class="admin-badge{if !$module.hasPendingMigrations && !$module.hasMissingMigrations} admin-badge-success{/if}">
                                {$module.migrationSummary}
                            </span>
                            {if $module.hasPendingMigrations}
                                <small>{lang('moduleMigrationsPending', 'admin')}</small>
                            {/if}
                            {if $module.hasMissingMigrations}
                                <small class="text-danger">{lang('moduleMigrationsMissing', 'admin')}</small>
                            {/if}
                        </td>
                        <td><span class="admin-badge{if $module.isEnabled} admin-badge-success{/if}">{$module.status}</span></td>
                        <td>
                            <div class="admin-inline-actions">
                                {if $module.isEnabled}
                                    {if $module.canDisable}
                                        <form action="{$action}" method="post">
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                            <input type="hidden" name="module" value="{$module.slug}">
                                            <input type="hidden" name="action" value="disable">
                                            <button class="btn btn-secondary admin-button-secondary" type="submit">
                                                {lang('disable', 'admin')}
                                            </button>
                                        </form>
                                    {elseif $module.isEssential}
                                        <span class="admin-badge">{lang('required', 'admin')}</span>
                                    {else}
                                        <span class="admin-badge">
                                            {$module.requiredByText}
                                        </span>
                                    {/if}
                                {elseif $module.platformCompatible}
                                    <form action="{$action}" method="post">
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                        <input type="hidden" name="module" value="{$module.slug}">
                                        <input type="hidden" name="action" value="enable">
                                        <button type="submit">{lang('enable', 'admin')}</button>
                                    </form>
                                {else}
                                    <span class="admin-badge">{lang('modulePlatformBlocked', 'admin')}</span>
                                {/if}
                                {if !$module.isEnabled}
                                    {if !$module.isUninstalled && !$module.isEssential && $module.hasMigrations}
                                        <form
                                            action="{$action}"
                                            method="post"
                                            data-confirm-title="{lang('uninstallModuleTitle', 'admin')}"
                                            data-confirm="{lang('uninstallModuleConfirm', 'admin')}"
                                            data-confirm-button="{lang('uninstallModule', 'admin')}"
                                        >
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                            <input type="hidden" name="module" value="{$module.slug}">
                                            <input type="hidden" name="action" value="uninstall">
                                            <input type="hidden" name="confirm" value="delete">
                                            <button class="btn btn-danger" type="submit">
                                                {lang('uninstallModule', 'admin')}
                                            </button>
                                        </form>
                                    {/if}
                                {/if}
                                {if $module.hasConfiguration}
                                    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$module.configurationUrl}">
                                        {lang('configureModule', 'admin')}
                                    </a>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p class="card admin-card admin-empty">{lang('noModules', 'admin')}</p>
{/if}
