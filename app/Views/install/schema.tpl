{include file='install/header.tpl'}

<section class="installer-section installer-section-narrow">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepSchema', 'installer')}</span>
        <h1>{lang('schemaHeading', 'installer')}</h1>
        <p>{lang('schemaIntro', 'installer')}</p>
    </div>

    {include file='install/_errors.tpl'}

    {if $canInitialize}
        <div class="installer-warning-card">
            <span class="installer-warning-icon" aria-hidden="true">!</span>
            <div>
                <strong>{lang('irreversible', 'installer')}</strong>
                <p>{lang('schemaWarning', 'installer')}</p>
            </div>
        </div>

        <form action="{$schemaUrl}" method="post" data-installer-form>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="initialize">
            <div class="installer-actions">
                <button class="btn btn-danger btn-lg" type="submit">
                    <span data-button-label>{lang('initializeDatabase', 'installer')}</span>
                    <span class="spinner-border spinner-border-sm d-none" data-button-spinner aria-hidden="true"></span>
                </button>
            </div>
        </form>
    {else}
        <div class="alert alert-warning mb-0" role="alert">{lang('databaseNotEmpty', 'installer')}</div>
    {/if}
</section>

{include file='install/_footer.tpl'}
