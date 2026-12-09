{include file='install/header.tpl'}

<section class="installer-section installer-section-narrow">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepSettings', 'installer')}</span>
        <h1>{lang('settingsHeading', 'installer')}</h1>
        <p>{lang('settingsIntro', 'installer')}</p>
    </div>

    {include file='install/_errors.tpl'}

    <form action="{$settingsUrl}" method="post" data-installer-form novalidate>
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

        <div class="installer-fieldset">
            <div class="mb-4">
                <label class="form-label" for="site-title">{lang('siteTitle', 'installer')}</label>
                <input class="form-control form-control-lg" id="site-title" name="title" placeholder="{lang('placeholderSiteTitle', 'installer')}" value="{$input.title}" maxlength="120" required>
            </div>
            <div>
                <label class="form-label" for="site-description">
                    {lang('description', 'installer')}
                    <span class="text-secondary">({lang('optional', 'installer')})</span>
                </label>
                <textarea class="form-control" id="site-description" name="description" placeholder="{lang('placeholderSiteDescription', 'installer')}" rows="5" maxlength="1000">{$input.description}</textarea>
            </div>
        </div>

        <div class="installer-actions">
            <button class="btn btn-primary btn-lg" type="submit">
                <span data-button-label>{lang('saveSettings', 'installer')}</span>
                <span class="spinner-border spinner-border-sm d-none" data-button-spinner aria-hidden="true"></span>
            </button>
        </div>
    </form>
</section>

{include file='install/_footer.tpl'}
