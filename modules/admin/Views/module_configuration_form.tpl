<header class="admin-page-header">
    <div><h1>{$heading}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$backUrl}">{lang('backToModules', 'admin')}</a>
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
{if $hasFields}
    <form class="card admin-card admin-form" action="{$action}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <div class="admin-field-row">
            {foreach $fields as $field}
                {if $field.isLocalizedString}
                    <fieldset class="admin-field admin-field--wide">
                        <legend>{$field.label}</legend>
                        <div class="tabs admin-language-tabs mb-3" data-language-tabs>
                            <ul class="nav nav-tabs mb-3" role="tablist">
                                {foreach $field.translations as $translation}
                                    <li class="nav-item" role="presentation">
                                        <button
                                            class="nav-link{if $translation@first} active{/if}"
                                            id="module-config-{$field.name}-tab-{$translation.locale}"
                                            data-bs-toggle="tab"
                                            data-bs-target="#module-config-{$field.name}-{$translation.locale}"
                                            type="button"
                                            role="tab"
                                            aria-controls="module-config-{$field.name}-{$translation.locale}"
                                            aria-selected="{if $translation@first}true{else}false{/if}"
                                        >{$translation.label}</button>
                                    </li>
                                {/foreach}
                            </ul>
                            <div class="tab-content">
                                {foreach $field.translations as $translation}
                                    <section
                                        class="tab-pane fade{if $translation@first} show active{/if}"
                                        id="module-config-{$field.name}-{$translation.locale}"
                                        role="tabpanel"
                                        aria-labelledby="module-config-{$field.name}-tab-{$translation.locale}"
                                        tabindex="0"
                                    >
                                        <label class="form-group admin-field">
                                            <span>{$translation.label}</span>
                                            <input
                                                type="text"
                                                name="{$field.name}_{$translation.locale}"
                                                value="{$translation.value}"
                                                maxlength="{$field.max}"
                                            >
                                        </label>
                                    </section>
                                {/foreach}
                            </div>
                        </div>
                        {if $field.hasHelp}
                            <small class="form-text text-muted">{$field.help}</small>
                        {/if}
                    </fieldset>
                {else}
                    <div class="admin-field">
                        <label class="form-group">
                            <span>{$field.label}</span>
                            {if $field.isBoolean}
                                <input type="hidden" name="{$field.name}" value="0">
                                <span class="admin-check">
                                    <input
                                        type="checkbox"
                                        name="{$field.name}"
                                        value="1"
                                        aria-label="{$field.label}"
                                        {if $field.value == 1}checked{/if}
                                    >
                                </span>
                            {elseif $field.isChoice}
                                <select name="{$field.name}" required>
                                    {foreach $field.choices as $choice}
                                        <option
                                            value="{$choice.value}"
                                            {if $choice.selected}selected{/if}
                                        >{$choice.label}</option>
                                    {/foreach}
                                </select>
                            {elseif $field.isDecimal}
                                <input
                                    type="number"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    step="any"
                                    inputmode="decimal"
                                    required
                                >
                            {elseif $field.isCurrencyCode}
                                <input
                                    type="text"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    minlength="3"
                                    maxlength="3"
                                    pattern="[A-Za-z]{literal}{3}{/literal}"
                                    autocapitalize="characters"
                                    required
                                >
                            {elseif $field.isConsoleCommand}
                                <input
                                    type="text"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    minlength="3"
                                    maxlength="60"
                                    pattern="\.[a-z]{literal}{2,}{/literal}( [a-z]+)*"
                                    required
                                >
                            {elseif $field.isIntegerMap}
                                <input
                                    type="text"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    inputmode="numeric"
                                    pattern="[0-9]+:[0-9]+(\s*,\s*[0-9]+:[0-9]+)*"
                                    maxlength="2000"
                                    required
                                >
                            {elseif $field.isNumericIdentifier}
                                <input
                                    type="text"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    inputmode="numeric"
                                    pattern="[1-9][0-9]*"
                                    minlength="{$field.min}"
                                    maxlength="{$field.max}"
                                >
                            {elseif $field.isTrustedHttpsUrl}
                                <input
                                    type="url"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    maxlength="{$field.max}"
                                    inputmode="url"
                                >
                            {elseif $field.isInteger}
                                <input
                                    type="number"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    {if $field.min !== null}min="{$field.min}"{/if}
                                    {if $field.max !== null}max="{$field.max}"{/if}
                                    required
                                >
                            {elseif $field.isIntegerList}
                                <input
                                    type="text"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    inputmode="numeric"
                                    pattern="[0-9]+(\s*,\s*[0-9]+)*"
                                    maxlength="1000"
                                    {if !$field.allowEmptyList}required{/if}
                                >
                            {else}
                                <input
                                    type="text"
                                    name="{$field.name}"
                                    value="{$field.value}"
                                    maxlength="{$field.max}"
                                >
                            {/if}
                        </label>
                        {if $field.hasHelp}
                            <small class="form-text text-muted">{$field.help}</small>
                        {/if}
                    </div>
                {/if}
            {/foreach}
        </div>
        <button type="submit">{lang('saveConfiguration', 'admin')}</button>
    </form>
{else}
    <p class="card admin-card admin-empty">{lang('noConfiguration', 'admin')}</p>
{/if}
