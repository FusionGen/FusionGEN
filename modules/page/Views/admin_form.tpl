<header class="admin-page-header">
    <div><h1>{$heading}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{$text.back}</a>
</header>
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">{foreach $errors as $error}<p>{$error}</p>{/foreach}</div>
{/if}
<form class="card admin-card admin-form" action="{$action}" method="post">
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
    <label class="form-group admin-field">
        <span>{$text.identifier}</span>
        <input name="identifier" type="text" value="{$page.identifier}" maxlength="50" required>
    </label>
    <label class="form-group admin-field">
        <span>{$text.visibility}</span>
        <select name="visibility" data-page-visibility>
            <option value="public"{if $page.visibility == 'public'} selected{/if}>{$text.public}</option>
            <option value="restricted"{if $page.visibility == 'restricted'} selected{/if}>{$text.restricted}</option>
        </select>
    </label>
    <fieldset class="mb-3" data-page-access>
        <legend class="h6">{$text.accessGroups}</legend>
        <div class="admin-grid">
            {foreach $groups as $group}
                <label class="admin-check">
                    <input type="checkbox" name="access_group_ids[]" value="{$group.id}"{if $group.selected} checked{/if}>
                    <span>{$group.name}</span>
                </label>
            {/foreach}
        </div>
    </fieldset>
    <div class="tabs admin-language-tabs mb-3" data-language-tabs>
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $translations as $translation}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $translation@first} active{/if}"
                        id="page-language-tab-{$translation.locale}"
                        data-bs-toggle="tab"
                        data-bs-target="#page-language-{$translation.locale}"
                        type="button"
                        role="tab"
                        aria-controls="page-language-{$translation.locale}"
                        aria-selected="{if $translation@first}true{else}false{/if}"
                    >{$translation.label}</button>
                </li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $translations as $translation}
                <section
                    class="tab-pane fade{if $translation@first} show active{/if}"
                    id="page-language-{$translation.locale}"
                    role="tabpanel"
                    aria-labelledby="page-language-tab-{$translation.locale}"
                    tabindex="0"
                    data-language-pane
                >
                    <h2 class="h5 mb-3">{$translation.label}</h2>
                    <label class="form-group admin-field">
                        <span>{$text.title}</span>
                        <input
                            name="title_{$translation.locale}"
                            type="text"
                            value="{$translation.title}"
                            maxlength="70"
                            {if $translation.locale === 'en'}required{/if}
                        >
                    </label>
                    <label class="form-group admin-field">
                        <span>{$text.content}</span>
                        <textarea
                            name="content_{$translation.locale}"
                            maxlength="65000"
                            data-fusion-editor
                            {if $translation.locale === 'en'}required{/if}
                        >{$translation.content}</textarea>
                    </label>
                </section>
            {/foreach}
        </div>
    </div>
    <button type="submit">{$text.save}</button>
</form>
{if $isEdit}
    <form class="card admin-card" action="{$deleteUrl}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="confirm" value="delete">
        <button class="btn btn-danger admin-button-danger" type="submit">{$text.delete}</button>
    </form>
{/if}
