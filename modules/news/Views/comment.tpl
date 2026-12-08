<article id="comment-{$comment.id}" class="news-comment">
    <header>
        <strong>{$comment.author}</strong>
        {if $comment.isStaff}<span aria-label="{lang('staff', 'news')}">{lang('staff', 'news')}</span>{/if}
        <time datetime="{$comment.createdAtIso}">{$comment.createdAt}</time>
    </header>
    <p class="news-comment__content">{$comment.content}</p>
    {if $canRemove}
        <form action="{$comment.deleteUrl}" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="delete">
            <button type="submit">{lang('deleteComment', 'news')}</button>
        </form>
    {/if}
</article>
