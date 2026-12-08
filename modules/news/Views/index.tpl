<section class="module-news">
    {if !$hasArticles}
        <p>{lang('noArticles', 'news')}</p>
    {/if}

    {foreach $articles as $article}
        <article class="news-article">
            <header class="article-head">
                <h2><a href="{$article.url}" title="{$article.headline}">{$article.headline}</a></h2>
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

            <div class="article-body"><p>{$article.content}</p></div>
            <footer><a href="{$article.url}">{lang('readMore', 'news')}</a></footer>
        </article>
    {/foreach}

    {if $hasPagination}
        <nav class="news-pagination" aria-label="{lang('pagination', 'news')}">
            {if $previousUrl}<a href="{$previousUrl}" rel="prev">{$text.previous}</a>{/if}
            {foreach $pagination as $link}
                <a href="{$link.url}"{if $link.current} aria-current="page"{/if}>{$link.page}</a>
            {/foreach}
            {if $nextUrl}<a href="{$nextUrl}" rel="next">{$text.next}</a>{/if}
        </nav>
    {/if}
</section>
