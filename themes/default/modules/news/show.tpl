<section class="news-header">
    <a class="header-text" href="{$indexUrl}"><span>{lang('allNews', 'news')}</span></a>
</section>

<article class="news-article first-item last-item is-single">
    <div data-glow><span data-glow-lines></span></div>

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

    <div class="article-body">
        <div class="article-content">{sanitized_html item=$article.content}</div>
    </div>

    {if $article.commentsEnabled}
        <footer class="article-foot">
            <div data-news-comments data-comments-url="{$commentsUrl}">
                <a class="btn btn-primary btn-readmore" href="{$commentsUrl}" data-news-comments-toggle>
                    {$article.commentsLabel}<span class="icon-readmore"></span>
                </a>
                <div data-news-comments-content hidden></div>
            </div>
        </footer>
    {/if}
</article>
