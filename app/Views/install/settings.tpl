{include file='install/header.tpl'}

<section class="installer-section installer-section-narrow">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepSettings', 'installer')}</span>
        <h1>{lang('settingsHeading', 'installer')}</h1>
        <p>{lang('settingsIntro', 'installer')}</p>
    </div>

    {include file='install/_errors.tpl'}

    {if $isV2Upgrade}
        <div class="installer-fieldset mb-4" data-legacy-expansion-reader
             data-read-success="{lang('legacyExpansionFound', 'installer')}"
             data-read-error="{lang('legacyExpansionNotFound', 'installer')}">
            <label class="form-label" for="legacy-expansion-config">{lang('legacyExpansionConfig', 'installer')}</label>
            <input class="form-control" id="legacy-expansion-config" type="file" accept=".php,.txt"
                   data-legacy-expansion-file aria-describedby="legacy-expansion-help legacy-expansion-status">
            <p class="form-text" id="legacy-expansion-help">{lang('legacyExpansionHelp', 'installer')}</p>
            <p role="status" id="legacy-expansion-status" data-legacy-expansion-status></p>
        </div>
    {/if}

    <form action="{$settingsUrl}" method="post" data-installer-form
          data-installer-mode="{if $isV2Upgrade}upgrade{else}fresh{/if}" novalidate>
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

        <div class="installer-fieldset">
            <div class="mb-4">
                <label class="form-label" for="site-title">{lang('siteTitle', 'installer')}</label>
                <input class="form-control form-control-lg" id="site-title" name="title" placeholder="{lang('placeholderSiteTitle', 'installer')}" value="{$input.title}" maxlength="120" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="site-description">
                    {lang('description', 'installer')}
                    <span class="text-secondary">({lang('optional', 'installer')})</span>
                </label>
                <textarea class="form-control" id="site-description" name="description" placeholder="{lang('placeholderSiteDescription', 'installer')}" rows="5" maxlength="1000">{$input.description}</textarea>
            </div>
            <div>
                <label class="form-label" for="account-max-expansion">{lang('accountExpansion', 'installer')}</label>
                <select class="form-select" id="account-max-expansion" name="max_expansion"
                        aria-describedby="account-max-expansion-help" required>
                    <option value="">{lang('accountExpansionRequired', 'installer')}</option>
                    {foreach $accountExpansions as $expansion}
                        <option value="{$expansion.value}"{if $expansion.selected} selected{/if}>{$expansion.name}</option>
                    {/foreach}
                </select>
                <p class="form-text" id="account-max-expansion-help">{lang('accountExpansionHelp', 'installer')}</p>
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
