<header class="admin-page-header">
    <div><h1>{lang('articles', 'news')}</h1></div>
    <a class="btn btn-primary admin-button" href="{$createUrl}">{lang('createArticle', 'news')}</a>
</header>
{if $hasArticles}
    <div class="table-responsive admin-table-wrap"><table class="table table-responsive-md mb-0 admin-table">
        <thead><tr><th>{lang('headline', 'news')}</th><th>{lang('author', 'news')}</th><th>{lang('published', 'news')}</th><th>{lang('comments', 'news')}</th><th></th></tr></thead>
        <tbody>{foreach $articles as $article}<tr>
            <td><strong>{$article.headline}</strong></td><td>{$article.authorId}</td><td>{$article.publishedAt}</td>
            <td><span class="admin-badge{if $article.commentsEnabled} admin-badge-success{/if}">{if $article.commentsEnabled}{lang('enabled', 'news')}{else}{lang('disabled', 'news')}{/if}</span></td>
            <td><a class="btn btn-secondary admin-button admin-button-secondary" href="{$article.editUrl}">{lang('edit', 'news')}</a></td>
        </tr>{/foreach}</tbody>
    </table></div>
{else}<p class="card admin-card admin-empty">{lang('noAdminArticles', 'news')}</p>{/if}
