<header class="admin-page-header">
    <div>
        <h1>{if $isEditing}{$text.editCategory}{else}{$text.newCategory}{/if}</h1>
    </div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{$text.backToOverview}</a>
</header>
{if $error}
    <p class="alert alert-danger admin-alert" role="alert">{$error}</p>
{/if}
<form class="card admin-card admin-form" action="{$action}" method="post">
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
    <div class="tabs admin-language-tabs mb-3" data-language-tabs>
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $translations as $translation}
                <li class="nav-item" role="presentation"><button class="nav-link{if $translation@first} active{/if}" id="changelog-category-tab-{$translation.locale}" data-bs-toggle="tab" data-bs-target="#changelog-category-{$translation.locale}" type="button" role="tab" aria-controls="changelog-category-{$translation.locale}" aria-selected="{if $translation@first}true{else}false{/if}">{$translation.label}</button></li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $translations as $translation}
                <section class="tab-pane fade{if $translation@first} show active{/if}" id="changelog-category-{$translation.locale}" role="tabpanel" aria-labelledby="changelog-category-tab-{$translation.locale}" tabindex="0" data-language-pane>
                    <h2 class="h5 mb-3">{$translation.label}</h2>
                    <label class="form-group admin-field"><span>{$text.categoryName}</span><input name="name_{$translation.locale}" type="text" value="{$translation.value}" maxlength="50"{if $translation.locale == 'en'} required{/if}></label>
                </section>
            {/foreach}
        </div>
    </div>
    <button type="submit">{$text.save}</button>
</form>
