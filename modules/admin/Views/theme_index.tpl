<header class="admin-page-header">
    <div><h1>{lang('themeHeading', 'admin')}</h1></div>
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
{if $hasThemes}
    <div class="table-responsive admin-table-wrap">
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{lang('theme', 'admin')}</th>
                    <th>{lang('themeAreaLabel', 'admin')}</th>
                    <th>{lang('version', 'admin')}</th>
                    <th>{lang('description', 'admin')}</th>
                    <th>{lang('statusLabel', 'admin')}</th>
                    <th>{lang('actions', 'admin')}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $themes as $theme}
                    <tr>
                        <td><strong>{$theme.name}</strong></td>
                        <td>{$theme.areaLabel}</td>
                        <td>{$theme.version}</td>
                        <td>{$theme.description}</td>
                        <td><span class="admin-badge{if $theme.isActive} admin-badge-success{/if}">{$theme.status}</span></td>
                        <td>
                            {if !$theme.isActive}
                                <form
                                    action="{$action}"
                                    method="post"
                                    data-loading-title="{lang('themeActivating', 'admin')}"
                                    data-loading-text="{lang('themeActivationWait', 'admin')}"
                                >
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="theme" value="{$theme.slug}">
                                    <button type="submit">{lang('activate', 'admin')}</button>
                                </form>
                            {/if}
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p class="card admin-card admin-empty">{lang('noThemes', 'admin')}</p>
{/if}
