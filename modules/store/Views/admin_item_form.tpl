<header class="admin-page-header">
    <div><h1>{if $isEdit}{$text.editItem}{else}{$text.newItem}{/if}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{$text.back}</a>
</header>
{if $message}<p class="alert alert-success admin-status" role="status">{$message}</p>{/if}
{if $error}<p class="alert alert-danger admin-alert" role="alert">{$error}</p>{/if}
<form
    class="card admin-card admin-form"
    method="post"
    action="{$action}"
    data-store-item-form
    data-store-ajax
    data-request-failed="{$text.requestFailed}"
>
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-store-csrf>
    <label class="form-group admin-field">
        <span>{$text.itemType}</span>
        <select name="type" data-store-type>
            <option value="item"{if $item.form_type == 'item'} selected{/if}>{$text.typeItem}</option>
            {if $allowCommands}
                <option value="command"{if $item.form_type == 'command'} selected{/if}>{$text.typeCommand}</option>
            {/if}
            {if $allowQueries}
                <option value="query_cms"{if $item.form_type == 'query_cms'} selected{/if}>{$text.typeQueryCms}</option>
                <option value="query_characters"{if $item.form_type == 'query_characters'} selected{/if}>{$text.typeQueryCharacters}</option>
                <option value="query_auth"{if $item.form_type == 'query_auth'} selected{/if}>{$text.typeQueryAuth}</option>
            {/if}
        </select>
    </label>
    <div class="tabs admin-language-tabs mb-3" data-language-tabs>
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $locales as $locale}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $locale@first} active{/if}"
                        id="store-item-language-tab-{$locale}"
                        data-bs-toggle="tab"
                        data-bs-target="#store-item-language-{$locale}"
                        type="button"
                        role="tab"
                        aria-controls="store-item-language-{$locale}"
                        aria-selected="{if $locale@first}true{else}false{/if}"
                    >{$locale|upper}</button>
                </li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $locales as $locale}
                <section
                    class="tab-pane fade{if $locale@first} show active{/if}"
                    id="store-item-language-{$locale}"
                    role="tabpanel"
                    aria-labelledby="store-item-language-tab-{$locale}"
                    tabindex="0"
                    data-language-pane
                >
                    <h2 class="h5 mb-3">{$locale|upper}</h2>
                    <div class="admin-field-row">
                        <label class="form-group admin-field">
                            <span>{$text.name}{if $locale === 'en'} *{/if}</span>
                            <input name="name_{$locale}" type="text" value="{$item["name_{$locale}"]|default:''}" maxlength="255"{if $locale === 'en'} required{/if}>
                        </label>
                        <label class="form-group admin-field">
                            <span>{$text.description}</span>
                            <input name="description_{$locale}" type="text" value="{$item["description_{$locale}"]|default:''}" maxlength="255">
                        </label>
                    </div>
                </section>
            {/foreach}
        </div>
    </div>
    <div class="admin-field-row">
        <label class="form-group admin-field">
            <span>{$text.icon}</span>
            <input name="icon" type="text" value="{$item.icon}" maxlength="64" pattern="[A-Za-z0-9_-]*">
        </label>
    </div>
    <div class="admin-field-row">
        <label class="form-group admin-field">
            <span>{$text.quality}</span>
            <select name="quality">
                <option value="0"{if $item.quality == 0} selected{/if}>{$text.poor}</option>
                <option value="1"{if $item.quality == 1} selected{/if}>{$text.common}</option>
                <option value="2"{if $item.quality == 2} selected{/if}>{$text.uncommon}</option>
                <option value="3"{if $item.quality == 3} selected{/if}>{$text.rare}</option>
                <option value="4"{if $item.quality == 4} selected{/if}>{$text.epic}</option>
                <option value="5"{if $item.quality == 5} selected{/if}>{$text.legendary}</option>
                <option value="6"{if $item.quality == 6} selected{/if}>{$text.artifact}</option>
                <option value="7"{if $item.quality == 7} selected{/if}>{$text.heirloom}</option>
            </select>
        </label>
        <label class="form-group admin-field">
            <span>{$text.realm}</span>
            <select name="realm" required>
                {foreach $realms as $realm}
                    <option value="{$realm.id}"{if $item.realm_id == $realm.id} selected{/if}>{$realm.name}</option>
                {/foreach}
            </select>
        </label>
        <label class="form-group admin-field">
            <span>{$text.group}</span>
            <select name="group" required>
                {foreach $groups as $group}
                    <option value="{$group.id}"{if $item.group_id == $group.id} selected{/if}>{$group.option_title}</option>
                {/foreach}
            </select>
        </label>
    </div>
    <div class="admin-field-row">
        <label class="form-group admin-field">
            <span>{$text.vpPrice}</span>
            <input type="number" name="vp_price" value="{$item.vp_price}" min="0" max="2000000000" required>
        </label>
        <label class="form-group admin-field">
            <span>{$text.dpPrice}</span>
            <input type="number" name="dp_price" value="{$item.dp_price}" min="0" max="2000000000" required>
        </label>
    </div>
    <p class="form-text">{$text.freePriceHelp}</p>
    <fieldset data-product-fields="item">
        <legend>{$text.typeItem}</legend>
        <label class="form-group admin-field">
            <span>{$text.itemIds}</span>
            <input name="item_ids" type="text" value="{$item.item_ids}" maxlength="550">
            <small>{$text.itemIdsHelp}</small>
        </label>
    </fieldset>
    <fieldset data-product-fields="command">
        <legend>{$text.typeCommand}</legend>
        <label class="form-group admin-field">
            <span>{$text.command}</span>
            <textarea name="command" maxlength="8192">{$item.command}</textarea>
        </label>
        <label class="admin-check">
            <input type="checkbox" name="command_need_character" value="1"{if $item.command_need_character} checked{/if}>
            {$text.needsCharacter}
        </label>
    </fieldset>
    <fieldset data-product-fields="query">
        <legend>{$text.query}</legend>
        <label class="form-group admin-field">
            <span>{$text.query}</span>
            <textarea name="query" maxlength="16384">{$item.query}</textarea>
        </label>
        <label class="admin-check">
            <input type="checkbox" name="query_need_character" value="1"{if $item.query_need_character} checked{/if}>
            {$text.needsCharacter}
        </label>
    </fieldset>
    <label class="admin-check">
        <input type="checkbox" name="require_character_offline" value="1"{if $item.require_character_offline} checked{/if}>
        {$text.requireOffline}
    </label>
    <button type="submit">{$text.save}</button>
</form>
