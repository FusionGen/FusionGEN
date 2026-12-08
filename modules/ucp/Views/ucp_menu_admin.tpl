<header class="admin-page-header">
    <div>
        <h1>{$text.ucpMenuTitle}</h1>
        <p>{$text.ucpMenuDescription}</p>
    </div>
    {if $showList}
        <a class="btn btn-primary admin-button" href="{$createUrl}">{$text.ucpMenuCreate}</a>
    {/if}
</header>

{if $hasMessage}<p class="alert alert-success admin-status">{$message}</p>{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

{if $showForm}<section class="card admin-card mb-3">
    <h2>{if $isEditing}{$text.ucpMenuEdit}{else}{$text.ucpMenuCreate}{/if}</h2>
    <form class="admin-form" action="{$saveUrl}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        {if $isEditing}<input type="hidden" name="id" value="{$formRow.id}">{/if}

        <div class="tabs admin-language-tabs mb-3" data-language-tabs>
            <ul class="nav nav-tabs mb-3" role="tablist">
                {foreach $locales as $locale}
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link{if $locale@first} active{/if}"
                            id="ucp-menu-language-tab-{$locale}"
                            data-bs-toggle="tab"
                            data-bs-target="#ucp-menu-language-{$locale}"
                            type="button"
                            role="tab"
                            aria-controls="ucp-menu-language-{$locale}"
                            aria-selected="{if $locale@first}true{else}false{/if}"
                        >{$locale|upper}</button>
                    </li>
                {/foreach}
            </ul>
            <div class="tab-content">
                {foreach $locales as $locale}
                    <section
                        class="tab-pane fade{if $locale@first} show active{/if}"
                        id="ucp-menu-language-{$locale}"
                        role="tabpanel"
                        aria-labelledby="ucp-menu-language-tab-{$locale}"
                        tabindex="0"
                        data-language-pane
                    >
                        <h3 class="h5 mb-3">{$locale|upper}</h3>
                        <label class="form-group admin-field">
                            <span>{$text.ucpMenuName}{if $locale === 'en'} *{/if}</span>
                            <input
                                name="name_{$locale}"
                                type="text"
                                value="{$formRow["name_{$locale}"]|default:''}"
                                maxlength="255"
                                {if $locale === 'en'}required{/if}
                            >
                        </label>
                        <label class="form-group admin-field">
                            <span>{$text.ucpMenuItemDescription}</span>
                            <input
                                name="description_{$locale}"
                                type="text"
                                value="{$formRow["description_{$locale}"]|default:''}"
                                maxlength="500"
                            >
                        </label>
                    </section>
                {/foreach}
            </div>
            <p class="admin-help">{$text.ucpMenuEnglishRequired}</p>
        </div>

        <section class="admin-icon-picker mb-3" data-icon-picker>
            <label class="form-group admin-field" for="ucp-menu-icon-value">
                <span>{$text.ucpMenuIcon}</span>
                <span class="admin-icon-picker-control">
                    <span class="admin-icon-picker-preview" data-icon-preview aria-hidden="true">
                        {if $formRow.icon|default:'' !== ''}<i class="fa fa-{$formRow.icon}"></i>{/if}
                    </span>
                    <input
                        id="ucp-menu-icon-value"
                        type="text"
                        value="{$formRow.icon|default:''}"
                        placeholder="{$text.ucpMenuNoIcon}"
                        readonly
                        data-icon-display
                    >
                    <input name="icon" type="hidden" value="{$formRow.icon|default:''}" data-icon-input>
                    <button
                        type="button"
                        aria-controls="ucp-menu-icon-picker-panel"
                        aria-expanded="false"
                        data-icon-picker-toggle
                    >{$text.ucpMenuChooseIcon}</button>
                </span>
            </label>
            <div id="ucp-menu-icon-picker-panel" class="admin-icon-picker-panel" data-icon-picker-panel hidden>
                <label class="form-group admin-field" for="ucp-menu-icon-search">
                    <span>{$text.ucpMenuSearchIcons}</span>
                    <input
                        id="ucp-menu-icon-search"
                        type="search"
                        autocomplete="off"
                        placeholder="{$text.ucpMenuSearchIcons}"
                        data-icon-search
                    >
                </label>
                <div class="admin-icon-picker-grid" role="listbox" aria-label="{$text.ucpMenuChooseIcon}">
                    <button
                        type="button"
                        class="admin-icon-picker-option"
                        role="option"
                        aria-selected="{if $formRow.icon|default:'' === ''}true{else}false{/if}"
                        data-icon-value=""
                        data-icon-label="{$text.ucpMenuNoIcon}"
                    >
                        <i class="fa fa-ban" aria-hidden="true"></i>
                        <span>{$text.ucpMenuNoIcon}</span>
                    </button>
                    {foreach $menuIcons as $menuIcon}
                        <button
                            type="button"
                            class="admin-icon-picker-option"
                            role="option"
                            aria-selected="{if $formRow.icon|default:'' === $menuIcon}true{else}false{/if}"
                            title="{$menuIcon}"
                            data-icon-value="{$menuIcon}"
                            data-icon-label="{$menuIcon}"
                        >
                            <i class="fa fa-{$menuIcon}" aria-hidden="true"></i>
                            <span>{$menuIcon}</span>
                        </button>
                    {/foreach}
                </div>
                <button type="button" class="admin-button-secondary" data-icon-picker-close>
                    {$text.ucpMenuCloseIconPicker}
                </button>
            </div>
        </section>

        <div class="admin-field-row">
            <label class="form-group admin-field">
                <span>{$text.ucpMenuLink}</span>
                <input name="link" type="text" value="{$formRow.link|default:''}" maxlength="2048" required>
            </label>
            <label class="form-group admin-field">
                <span>{$text.ucpMenuGroup}</span>
                <input name="group" type="number" value="{$formRow.group|default:1}" min="1" max="255" required>
            </label>
            <label class="form-group admin-field">
                <span>{$text.ucpMenuPermission}</span>
                <select name="permission">
                    <option value="">{$text.ucpMenuPublic}</option>
                    {foreach $permissionOptions as $permissionId => $permissionLabel}
                        <option value="{$permissionId}"{if $formRow.permissionId|default:'' === $permissionId} selected{/if}>{$permissionLabel}</option>
                    {/foreach}
                </select>
            </label>
            <label class="admin-check">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1"{if !isset($formRow.enabled) || $formRow.enabled} checked{/if}>
                <span>{$text.ucpMenuEnabled}</span>
            </label>
        </div>

        <div class="admin-inline-actions">
            <button type="submit">{$text.save}</button>
            {if $isEditing}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$cancelUrl}">{$text.cancel}</a>{/if}
        </div>
    </form>
</section>{/if}

{if $showList}<div class="table-responsive admin-table-wrap mb-3">
    <table class="table table-responsive-md mb-0 admin-table">
        <thead>
            <tr>
                <th>#</th>
                <th>{$text.ucpMenuIcon}</th>
                <th>{$text.ucpMenuName}</th>
                <th>{$text.ucpMenuLink}</th>
                <th>{$text.ucpMenuGroup}</th>
                <th>{$text.ucpMenuPermission}</th>
                <th>{$text.ucpMenuStatus}</th>
                <th>{$text.ucpMenuActions}</th>
            </tr>
        </thead>
        <tbody>
            {foreach $rows as $row}
                <tr>
                    <td>{$row.id}</td>
                    <td>
                        {if $row.icon !== ''}<i class="fa fa-{$row.icon}" aria-hidden="true"></i>{else}—{/if}
                    </td>
                    <td>{$row.name_en|default:$row.name}</td>
                    <td>{$row.link}</td>
                    <td>{$row.group}</td>
                    <td>{if $row.permissionId !== ''}{$row.permissionId}{else}{$text.ucpMenuPublic}{/if}</td>
                    <td>{if $row.enabled}{$text.ucpMenuEnabled}{else}{$text.ucpMenuDisabled}{/if}</td>
                    <td>
                        <div class="admin-inline-actions">
                            <a class="btn btn-primary admin-button" href="{$row.editUrl}">{$text.ucpMenuEdit}</a>
                            <form action="{$row.moveUrl}" method="post">
                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" title="{$text.moveUp}">↑</button>
                            </form>
                            <form action="{$row.moveUrl}" method="post">
                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" title="{$text.moveDown}">↓</button>
                            </form>
                            <form action="{$row.deleteUrl}" method="post">
                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <input type="hidden" name="confirm" value="delete">
                                <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            {foreachelse}
                <tr><td colspan="8" class="admin-empty">{$text.ucpMenuNoEntries}</td></tr>
            {/foreach}
        </tbody>
    </table>
</div>{/if}
