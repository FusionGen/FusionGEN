<section class="module-news">
    <p><a href="{$indexUrl}">{lang('allNews', 'news')}</a></p>
    <article class="news-article">
        <header class="article-head">
            <p class="article-metadata">
                {$text.postedBy}
                {if $article.authorUrl}
                    <a href="{$article.authorUrl}" title="{$text.viewProfile}">{$article.author}</a>
                {else}
                    {$article.author}
                {/if}
                {$text.on} <time datetime="{$article.publishedAtIso}">{$article.publishedAt}</time>
            </p>
        </header>

        {if $article.hasImages}
            <div class="news-gallery">
                {foreach $article.images as $imageUrl}
                    <img src="{$imageUrl}" alt="{$article.headline}" loading="lazy" decoding="async">
                {/foreach}
            </div>
        {/if}
        {if $article.hasVideo}
            <div class="news-video">
                <iframe src="{$article.videoUrl}" title="{$article.headline}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation" allow="accelerometer; autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                </div>
        {/if}

        <div class="article-body">{sanitized_html item=$article.content}</div>
        {if $article.commentsEnabled}
            <div data-news-comments data-comments-url="{$commentsUrl}">
                <p><a href="{$commentsUrl}" data-news-comments-toggle>{$article.commentsLabel}</a></p>
                <div data-news-comments-content hidden></div>
            </div>
        {/if}
    </article>
</section>
