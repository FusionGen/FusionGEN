<header class="admin-page-header">
    <div><h1>{$heading}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{$text.back}</a>
</header>

{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

<form class="card admin-card admin-form" action="{$action}" method="post" autocomplete="off">
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

    <div class="form-group admin-field mb-3">
        <label for="spotlight-image">{$text.image}</label>
        <input
            class="form-control"
            id="spotlight-image"
            name="image"
            type="text"
            value="{$input.image}"
            maxlength="255"
            aria-describedby="spotlight-image-help"
        >
        <small class="form-text admin-help" id="spotlight-image-help">{$text.imageHelp}</small>
    </div>

    <div class="tabs admin-language-tabs mb-3" data-language-tabs>
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $locales as $locale}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $locale@first} active{/if}"
                        id="spotlight-language-tab-{$locale}"
                        data-bs-toggle="tab"
                        data-bs-target="#spotlight-language-{$locale}"
                        type="button"
                        role="tab"
                        aria-controls="spotlight-language-{$locale}"
                        aria-selected="{if $locale@first}true{else}false{/if}"
                    >{$locale|upper}</button>
                </li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $locales as $locale}
                <section
                    class="tab-pane fade{if $locale@first} show active{/if}"
                    id="spotlight-language-{$locale}"
                    role="tabpanel"
                    aria-labelledby="spotlight-language-tab-{$locale}"
                    tabindex="0"
                >
                    <h2 class="h5 mb-3">{$locale|upper}</h2>
                    <div class="form-group admin-field mb-3">
                        <label for="spotlight-title-{$locale}">{$text.title}{if $locale === 'en'} *{/if}</label>
                        <input
                            class="form-control"
                            id="spotlight-title-{$locale}"
                            name="title_{$locale}"
                            type="text"
                            value="{$input["title_{$locale}"]|default:''}"
                            maxlength="100"
                            {if $locale === 'en'}required{/if}
                        >
                    </div>
                    <div class="form-group admin-field mb-3">
                        <label for="spotlight-contents-{$locale}">{$text.contents}</label>
                        <textarea
                            class="form-control"
                            id="spotlight-contents-{$locale}"
                            name="contents_{$locale}"
                            maxlength="255"
                            rows="3"
                        >{$input["contents_{$locale}"]|default:''}</textarea>
                    </div>
                </section>
            {/foreach}
        </div>
    </div>

    <button class="btn btn-primary" type="submit">{$text.save}</button>
</form>
