<section class="news-comments">
    {if $hasErrors}
        <div class="alert alert-danger" role="alert">
            {foreach $errors as $error}<p>{$error}</p>{/foreach}
        </div>
    {/if}

    <div class="comments_area">
        {if !$hasComments}<p>{lang('noComments', 'news')}</p>{/if}
        {foreach $comments as $comment}
            {include file='comment.tpl' comment=$comment canRemove=$canRemove csrfName=$csrfName csrfHash=$csrfHash}
        {/foreach}
    </div>

    {if $canAdd}
        <form action="{$postUrl}" method="post" class="page-form">
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <label for="content">{lang('addComment', 'news')}</label>
            <textarea id="content" name="content" maxlength="255" required>{$content}</textarea>
            <button type="submit" class="nice_button btn-sky">{lang('postComment', 'news')}</button>
        </form>
    {else}
        <p><a class="nice_button btn-sky" href="{$loginUrl}">{lang('signInToComment', 'news')}</a></p>
    {/if}
</section>
