<header class="admin-page-header">
    <div>
        <h1>{$text.heading}</h1>
        <p>{$sectionTitle}</p>
    </div>
    {if $showForm}
        <a class="btn btn-secondary admin-button admin-button-secondary" href="{$baseUrl}">{$text.cancel}</a>
    {else}
        <a class="btn btn-primary admin-button" href="{$createUrl}">{$text.create}</a>
    {/if}
</header>

{if $hasMessage}<p class="alert alert-success admin-status">{$message}</p>{/if}
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

{if $showForm}<section class="card admin-card mb-3">
    <h2>{if $isEditing}{$text.edit}{else}{$text.create}{/if}</h2>
    <form class="admin-form" action="{$saveUrl}" method="post"{if $section === 'menu'} data-menu-form{/if}>
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        {if $isEditing}<input type="hidden" name="id" value="{$formRow.id}">{/if}

        {if $section === 'menu'}
            <div class="tabs admin-language-tabs mb-3" data-language-tabs>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    {foreach $locales as $locale}
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link{if $locale@first} active{/if}"
                                id="menu-language-tab-{$locale}"
                                data-bs-toggle="tab"
                                data-bs-target="#menu-language-{$locale}"
                                type="button"
                                role="tab"
                                aria-controls="menu-language-{$locale}"
                                aria-selected="{if $locale@first}true{else}false{/if}"
                            >{$locale|upper}</button>
                        </li>
                    {/foreach}
                </ul>
                <div class="tab-content">
                    {foreach $locales as $locale}
                        <section
                            class="tab-pane fade{if $locale@first} show active{/if}"
                            id="menu-language-{$locale}"
                            role="tabpanel"
                            aria-labelledby="menu-language-tab-{$locale}"
                            tabindex="0"
                            data-language-pane
                        >
                            <h3 class="h5 mb-3">{$locale|upper}</h3>
                            <label class="form-group admin-field">
                                <span>{$text.name}{if $locale === 'en'} *{/if}</span>
                                <input name="name_{$locale}" type="text" value="{$formRow["name_{$locale}"]|default:''}" maxlength="255"{if $locale === 'en'} required{/if}>
                            </label>
                        </section>
                    {/foreach}
                </div>
            </div>
            <section class="admin-icon-picker mb-3" data-icon-picker>
                <label class="form-group admin-field" for="menu-icon-value">
                    <span>{$text.icon}</span>
                    <span class="admin-icon-picker-control">
                        <span class="admin-icon-picker-preview" data-icon-preview aria-hidden="true">
                            {if $formRow.icon|default:'' !== ''}<i class="fa fa-{$formRow.icon}"></i>{/if}
                        </span>
                        <input
                            id="menu-icon-value"
                            type="text"
                            value="{$formRow.icon|default:''}"
                            placeholder="{$text.noIcon}"
                            readonly
                            data-icon-display
                        >
                        <input name="icon" type="hidden" value="{$formRow.icon|default:''}" data-icon-input>
                        <button
                            type="button"
                            aria-controls="menu-icon-picker-panel"
                            aria-expanded="false"
                            data-icon-picker-toggle
                        >{$text.chooseIcon}</button>
                    </span>
                </label>
                <div id="menu-icon-picker-panel" class="admin-icon-picker-panel" data-icon-picker-panel hidden>
                    <label class="form-group admin-field" for="menu-icon-search">
                        <span>{$text.searchIcons}</span>
                        <input
                            id="menu-icon-search"
                            type="search"
                            autocomplete="off"
                            placeholder="{$text.searchIcons}"
                            data-icon-search
                        >
                    </label>
                    <div class="admin-icon-picker-grid" role="listbox" aria-label="{$text.chooseIcon}">
                        <button
                            type="button"
                            class="admin-icon-picker-option"
                            role="option"
                            aria-selected="{if $formRow.icon|default:'' === ''}true{else}false{/if}"
                            data-icon-value=""
                            data-icon-label="{$text.noIcon}"
                        >
                            <i class="fa fa-ban" aria-hidden="true"></i>
                            <span>{$text.noIcon}</span>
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
                        {$text.closeIconPicker}
                    </button>
                </div>
            </section>
            <div class="admin-field-row">
                <label class="form-group admin-field"><span>{$text.link}</span><input name="link" type="text" value="{$formRow.link|default:'#'}" maxlength="2048" required data-menu-link></label>
                <label class="form-group admin-field">
                    <span>{$text.position}</span>
                    <select name="side" data-menu-side>
                        <option value="top"{if $formRow.side|default:'top' === 'top'} selected{/if}>{$text.positionTop}</option>
                        <option value="side"{if $formRow.side|default:'' === 'side'} selected{/if}>{$text.positionSide}</option>
                        <option value="bottom"{if $formRow.side|default:'' === 'bottom'} selected{/if}>{$text.positionBottom}</option>
                    </select>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.menuKind}</span>
                    <select name="kind" data-menu-kind>
                        <option value="link"{if $formRow.lrd|default:'L' !== 'D'} selected{/if}>{$text.linkKind}</option>
                        <option value="dropdown"{if $formRow.lrd|default:'' === 'D'} selected{/if}>{$text.dropdownKind}</option>
                    </select>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.dropdownId}</span>
                    <select name="dropdown_id" data-menu-parent>
                        <option value="">{$text.noParentDropdown}</option>
                        {foreach $menuDropdowns as $dropdown}
                            <option
                                value="{$dropdown.id}"
                                data-menu-side="{$dropdown.side}"
                                {if $formRow.dropdown_id|default:0 == $dropdown.id}selected{/if}
                            >{$dropdown.name}</option>
                        {/foreach}
                    </select>
                </label>
                <label class="admin-check">
                    <input type="hidden" name="restricted" value="0">
                    <input type="checkbox" name="restricted" value="1"{if $formRow.restricted|default:false} checked{/if}>
                    <span>{lang('restrictedVisibility', 'admin')}</span>
                </label>
            </div>
        {elseif $section === 'sideboxes'}
            <div class="tabs admin-language-tabs mb-3" data-language-tabs>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    {foreach $locales as $locale}
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link{if $locale@first} active{/if}"
                                id="sidebox-language-tab-{$locale}"
                                data-bs-toggle="tab"
                                data-bs-target="#sidebox-language-{$locale}"
                                type="button"
                                role="tab"
                                aria-controls="sidebox-language-{$locale}"
                                aria-selected="{if $locale@first}true{else}false{/if}"
                            >{$locale|upper}</button>
                        </li>
                    {/foreach}
                </ul>
                <div class="tab-content">
                    {foreach $locales as $locale}
                        <section
                            class="tab-pane fade{if $locale@first} show active{/if}"
                            id="sidebox-language-{$locale}"
                            role="tabpanel"
                            aria-labelledby="sidebox-language-tab-{$locale}"
                            tabindex="0"
                            data-language-pane
                        >
                            <h3 class="h5 mb-3">{$locale|upper}</h3>
                            <label class="form-group admin-field">
                                <span>{$text.name}{if $locale === 'en'} *{/if}</span>
                                <input name="title_{$locale}" type="text" value="{$formRow["displayName_{$locale}"]|default:''}" maxlength="255"{if $locale === 'en'} required{/if}>
                            </label>
                            <label class="form-group admin-field">
                                <span>{$text.content}</span>
                                <textarea name="content_{$locale}" maxlength="65000" data-fusion-editor>{$formRow["content_{$locale}"]|default:''}</textarea>
                            </label>
                        </section>
                    {/foreach}
                </div>
            </div>
            <div class="admin-field-row">
                <label class="form-group admin-field"><span>{$text.type}</span><input name="type" type="text" value="{$formRow.type|default:''}" pattern="[a-z][a-z0-9_]*" maxlength="49" required></label>
                <label class="admin-check">
                    <input type="hidden" name="restricted" value="0">
                    <input type="checkbox" name="restricted" value="1"{if $formRow.restricted|default:false} checked{/if}>
                    <span>{lang('restrictedVisibility', 'admin')}</span>
                </label>
            </div>
        {else}
            <div class="admin-field-row">
                <label class="form-group admin-field"><span>{$text.image}</span><input name="image" type="text" value="{$formRow.image|default:''}" maxlength="2048"></label>
                <label class="form-group admin-field"><span>{$text.link}</span><input name="link" type="text" value="{$formRow.link|default:''}" maxlength="2048"></label>
            </div>
            <div class="tabs admin-language-tabs mb-3" data-language-tabs>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    {foreach $locales as $locale}
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link{if $locale@first} active{/if}"
                                id="slide-language-tab-{$locale}"
                                data-bs-toggle="tab"
                                data-bs-target="#slide-language-{$locale}"
                                type="button"
                                role="tab"
                                aria-controls="slide-language-{$locale}"
                                aria-selected="{if $locale@first}true{else}false{/if}"
                            >{$locale|upper}</button>
                        </li>
                    {/foreach}
                </ul>
                <div class="tab-content">
                {foreach $locales as $locale}
                        <section
                            class="tab-pane fade{if $locale@first} show active{/if}"
                            id="slide-language-{$locale}"
                            role="tabpanel"
                            aria-labelledby="slide-language-tab-{$locale}"
                            tabindex="0"
                            data-language-pane
                        >
                            <h3 class="h5 mb-3">{$locale|upper}</h3>
                            {foreach ['header', 'body', 'footer'] as $field}
                                <label class="form-group admin-field">
                                    <span>{$text[$field]}</span>
                                    <input name="{$field}_{$locale}" type="text" value="{$formRow["{$field}_{$locale}"]|default:''}" maxlength="255">
                                </label>
                            {/foreach}
                        </section>
                {/foreach}
                </div>
            </div>
        {/if}

        <div class="admin-inline-actions">
            <button type="submit">{if $isEditing}{$text.save}{else}{$text.create}{/if}</button>
            {if $isEditing}<a class="btn btn-secondary admin-button admin-button-secondary" href="{$cancelUrl}">{$text.cancel}</a>{/if}
        </div>
    </form>
</section>{/if}

{if !$showForm}<div class="table-responsive admin-table-wrap mb-3">
    <table class="table table-responsive-md mb-0 admin-table">
        <thead>
            <tr>
                <th>#</th>
                <th>{$text.name}</th>
                {if $section === 'menu'}<th>{$text.icon}</th><th>{$text.link}</th><th>{$text.position}</th><th>{$text.visibility}</th>{/if}
                {if $section === 'sideboxes'}<th>{$text.type}</th>{/if}
                {if $section === 'slides'}<th>{$text.image}</th><th>{$text.link}</th>{/if}
                <th>{$text.actions}</th>
            </tr>
        </thead>
        <tbody>
            {foreach $rows as $row}
                <tr>
                    <td>{$row.id}</td>
                    <td>
                        {if $section === 'menu'}{$row.name_en|default:$row.name}
                        {elseif $section === 'sideboxes'}{$row.displayName_en|default:$row.displayName}
                        {else}{$row.header_en|default:$text.noEntries}{/if}
                    </td>
                    {if $section === 'menu'}
                        <td>
                            {if $row.icon|default:'' !== ''}
                                <i class="fa fa-{$row.icon}" aria-hidden="true"></i>
                                <span class="visually-hidden">{$row.icon}</span>
                            {else}
                                <span aria-hidden="true">—</span>
                            {/if}
                        </td>
                        <td>{$row.link}</td>
                        <td>{$row.side}</td>
                        <td>{if $row.restricted}{$text.restrictedVisibility}{else}{$text.publicVisibility}{/if}</td>
                    {/if}
                    {if $section === 'sideboxes'}<td>{$row.type}</td>{/if}
                    {if $section === 'slides'}<td>{$row.image}</td><td>{$row.link}</td>{/if}
                    <td>
                        <div class="admin-inline-actions">
                            <a class="btn btn-primary admin-button" href="{$row.editUrl}">{$text.edit}</a>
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
                <tr><td colspan="{if $section === 'menu'}7{elseif $section === 'slides'}5{else}4{/if}" class="admin-empty">{$text.noEntries}</td></tr>
            {/foreach}
        </tbody>
    </table>
</div>{/if}
