<main class="ucp-page messages-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <header class="messages-header">
                <div>
                    <h2>{$correspondent}</h2>
                    <p>{$conversationCount}</p>
                </div>
                <a href="{$backUrl}">{$text.backToInbox}</a>
            </header>

            <p class="messages-notice" role="status" aria-live="polite">{$notice}</p>

            <ol class="messages-conversation">
                {foreach $messages as $item}
                    <li class="{if $item.own}message-own{/if}">
                        <article>
                            <header>
                                <a class="message-author" href="{$item.authorUrl}">
                                    {if $item.avatarUrl}<img src="{$item.avatarUrl}" alt="" width="44" height="44" loading="lazy" decoding="async">{/if}
                                    <strong>{$item.author}</strong>
                                </a>
                                <time datetime="{$item.createdAtIso}">{$item.createdAt}</time>
                            </header>
                            <h3>{$item.title}</h3>
                            <div class="message-body">{$item.message}</div>
                            {if $canDelete}
                                <form
                                    action="{$item.deleteUrl}"
                                    method="post"
                                    data-confirm="{$text.confirmDelete}"
                                >
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <input type="hidden" name="box" value="{$item.box}">
                                    <input type="hidden" name="confirm" value="delete">
                                    <button type="submit">{$text.delete}</button>
                                </form>
                            {/if}
                        </article>
                    </li>
                {/foreach}
            </ol>

            {if $canReply}
                <form class="messages-reply-form" action="{$replyUrl}" method="post">
                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                    <h3>{$text.reply}</h3>
                    {if $hasErrors}
                        <div class="messages-errors" role="alert">
                            <ul>{foreach $errors as $error}<li>{$error}</li>{/foreach}</ul>
                        </div>
                    {/if}
                    <div class="messages-field">
                        <label for="messages-reply">{$text.message}</label>
                        <textarea
                            id="messages-reply"
                            name="message"
                            rows="7"
                            maxlength="{$messageMaxLength}"
                            data-character-count
                            required
                        >{$reply}</textarea>
                        <small><span data-remaining-characters>{$messageMaxLength}</span></small>
                    </div>
                    <button class="messages-primary-action" type="submit">
                        <i class="fa fa-reply" aria-hidden="true"></i>
                        {$text.reply}
                    </button>
                </form>
            {/if}
        </section>
    </div>
</main>
