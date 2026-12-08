<section class="module-news-comments">
    {if $hasErrors}
        <div role="alert">
            {foreach $errors as $error}<p>{$error}</p>{/foreach}
        </div>
    {/if}
    {if !$hasComments}<p>{lang('noComments', 'news')}</p>{/if}
    {foreach $comments as $comment}
        {include file='comment.tpl' comment=$comment canRemove=$canRemove csrfName=$csrfName csrfHash=$csrfHash}
    {/foreach}
    {if $canAdd}
        <form action="{$postUrl}" method="post">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <label for="content">{lang('addComment', 'news')}</label>
            <textarea id="content" name="content" maxlength="255" required>{$content}</textarea>
            <button type="submit">{lang('postComment', 'news')}</button>
        </form>
    {else}
        <p><a href="{$loginUrl}">{lang('signInToComment', 'news')}</a></p>
    {/if}
</section>
