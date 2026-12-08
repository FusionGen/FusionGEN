<header class="admin-page-header">
    <div><h1>{$heading}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{lang('backToArticles', 'news')}</a>
</header>
{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">{foreach $errors as $error}<p>{$error}</p>{/foreach}</div>
{/if}
<form class="card admin-card admin-form" action="{$action}" method="post" enctype="multipart/form-data">
    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
    <input type="hidden" name="comments_enabled" value="0">
    <label class="admin-check">
        <input type="checkbox" name="comments_enabled" value="1"{if $article.comments_enabled == '1'} checked{/if}>
        {lang('allowComments', 'news')}
    </label>
    <label class="form-group admin-field">
        <span>{lang('articleType', 'news')}</span>
        <select name="type" data-news-type>
            <option value="0"{if $article.type == '0'} selected{/if}>{lang('none', 'news')}</option>
            <option value="2"{if $article.type == '2'} selected{/if}>{lang('video', 'news')}</option>
            <option value="1"{if $article.type == '1'} selected{/if}>{lang('image', 'news')}</option>
        </select>
    </label>
    <label class="form-group admin-field" data-news-video>
        <span>{lang('videoUrl', 'news')}</span>
        <input name="type_content" type="text" value="{$article.type_content}" maxlength="2000">
    </label>
    <fieldset data-news-images>
        <legend>{lang('images', 'news')}</legend>
        <p class="admin-help">{lang('imageRules', 'news')}</p>
        {if $hasImages}
            <p class="admin-help">{lang('uncheckImages', 'news')}</p>
            {foreach $images as $image}
                <label class="admin-check">
                    <input type="checkbox" name="retained_images[]" value="{$image.name}" checked>
                    <a href="{$image.url}">{$image.name}</a>
                </label>
            {/foreach}
        {/if}
        <label class="form-group admin-field">
            <span>{lang('newImages', 'news')}</span>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple data-news-image-input>
        </label>
        <div class="admin-grid" data-news-image-preview></div>
    </fieldset>
    <div class="tabs admin-language-tabs mb-3" data-language-tabs>
        <ul class="nav nav-tabs mb-3" role="tablist">
            {foreach $translations as $translation}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $translation@first} active{/if}"
                        id="news-language-tab-{$translation.locale}"
                        data-bs-toggle="tab"
                        data-bs-target="#news-language-{$translation.locale}"
                        type="button"
                        role="tab"
                        aria-controls="news-language-{$translation.locale}"
                        aria-selected="{if $translation@first}true{else}false{/if}"
                    >{$translation.label}</button>
                </li>
            {/foreach}
        </ul>
        <div class="tab-content">
            {foreach $translations as $translation}
                <section
                    class="tab-pane fade{if $translation@first} show active{/if}"
                    id="news-language-{$translation.locale}"
                    role="tabpanel"
                    aria-labelledby="news-language-tab-{$translation.locale}"
                    tabindex="0"
                    data-language-pane
                >
                    <h2 class="h5 mb-3">{$translation.label}</h2>
                    <label class="form-group admin-field">
                        <span>{lang('headline', 'news')}</span>
                        <input
                            name="headline_{$translation.locale}"
                            type="text"
                            value="{$translation.headline}"
                            maxlength="70"
                            {if $translation.locale === 'en'}required{/if}
                        >
                    </label>
                    <label class="form-group admin-field">
                        <span>{lang('content', 'news')}</span>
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
    <button type="submit">{lang('saveArticle', 'news')}</button>
</form>
{if $isEdit}
    <form class="card admin-card" action="{$deleteUrl}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="confirm" value="delete">
        <button class="btn btn-danger admin-button-danger" type="submit">{lang('deleteArticle', 'news')}</button>
    </form>
{/if}
