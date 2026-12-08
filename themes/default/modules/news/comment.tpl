<article id="comment-{$comment.id}" class="comment{if $comment.isStaff} staff_comment{/if}">
    <header class="Comment-head">
        <strong class="comment_author">{$comment.author}</strong>
        {if $comment.isStaff}
            <span class="badge" aria-label="{lang('staff', 'news')}">{lang('staff', 'news')}</span>
        {/if}
        <time datetime="{$comment.createdAtIso}">{$comment.createdAt}</time>
    </header>
    <div class="Comment-body"><p class="news-comment__content">{$comment.content}</p></div>
    {if $canRemove}
        <footer class="Comment-foot">
            <form action="{$comment.deleteUrl}" method="post">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <input type="hidden" name="confirm" value="delete">
                <button type="submit" class="nice_button">{lang('deleteComment', 'news')}</button>
            </form>
        </footer>
    {/if}
</article>
