<header class="admin-page-header">
    <div><h1>{if $isEdit}{$text.editGroup}{else}{$text.newGroup}{/if}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{$text.back}</a>
</header>

{if $message}<p class="alert alert-success admin-status" role="status">{$message}</p>{/if}
{if $error}<p class="alert alert-danger admin-alert" role="alert">{$error}</p>{/if}

<form
    class="card admin-card admin-form"
    method="post"
    action="{$action}"
    data-store-ajax
    data-request-failed="{$text.requestFailed}"
>
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-store-csrf>

    <label class="form-group admin-field">
        <span>{$text.parentCategory}</span>
        <select name="parent_id">
            <option value="0">{$text.topLevelCategory}</option>
            {foreach $categories as $category}
                <option value="{$category.id}"{if $group.parent_id == $category.id} selected{/if}>
                    {$category.title}
                </option>
            {/foreach}
        </select>
    </label>

    <div class="tabs admin-language-tabs mb-3" data-language-tabs>
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $locales as $locale}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $locale@first} active{/if}"
                        id="store-group-language-tab-{$locale}"
                        data-bs-toggle="tab"
                        data-bs-target="#store-group-language-{$locale}"
                        type="button"
                        role="tab"
                        aria-controls="store-group-language-{$locale}"
                        aria-selected="{if $locale@first}true{else}false{/if}"
                    >{$locale|upper}</button>
                </li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $locales as $locale}
                <section
                    class="tab-pane fade{if $locale@first} show active{/if}"
                    id="store-group-language-{$locale}"
                    role="tabpanel"
                    aria-labelledby="store-group-language-tab-{$locale}"
                    tabindex="0"
                    data-language-pane
                >
                    <h2 class="h5 mb-3">{$locale|upper}</h2>
                    <label class="form-group admin-field">
                        <span>{$text.groupName}{if $locale === 'en'} *{/if}</span>
                        <input
                            name="title_{$locale}"
                            type="text"
                            value="{$group["title_{$locale}"]|default:''}"
                            maxlength="255"
                            {if $locale === 'en'}required{/if}
                        >
                    </label>
                </section>
            {/foreach}
        </div>
    </div>

    {include
        file='group_icon_picker.tpl'
        pickerId='store-group-form'
        icon=$group.icon
        iconClass=$group.iconClass
        text=$text
    }

    <label class="form-group admin-field">
        <span>{$text.groupOrder}</span>
        <input type="number" name="order" value="{$group.order}" min="0" max="999999" required>
    </label>

    <button type="submit">{$text.save}</button>
</form>

<template id="store-group-icon-options">
    <button
        type="button"
        class="admin-icon-picker-option"
        role="option"
        aria-selected="false"
        data-icon-value=""
        data-icon-label="{$text.noIcon}"
    >
        <i class="fa fa-ban" aria-hidden="true"></i>
        <span>{$text.noIcon}</span>
    </button>
    {foreach $groupIcons as $groupIcon}
        <button
            type="button"
            class="admin-icon-picker-option"
            role="option"
            aria-selected="false"
            title="{$groupIcon}"
            data-icon-value="{$groupIcon}"
            data-icon-label="{$groupIcon}"
        >
            <i class="fa fa-{$groupIcon}" aria-hidden="true"></i>
            <span>{$groupIcon}</span>
        </button>
    {/foreach}
</template>
