<main class="ucp-page messages-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <header class="messages-header">
                <div>
                    <h2>{if $isInbox}{$text.inbox}{else}{$text.sent}{/if}</h2>
                    <nav class="messages-tabs" aria-label="{$text.title}">
                        <a href="{$inboxUrl}" {if $isInbox}aria-current="page"{/if}>{$text.inbox} ({$inboxCount})</a>
                        <a href="{$sentUrl}" {if !$isInbox}aria-current="page"{/if}>{$text.sent} ({$sentCount})</a>
                    </nav>
                </div>
                {if $canCompose}
                    <a class="messages-primary-action" href="{$composeUrl}">
                        <i class="fa fa-pencil" aria-hidden="true"></i>
                        {$text.compose}
                    </a>
                {/if}
            </header>

            <p class="messages-notice" role="status" aria-live="polite">{$notice}</p>

            {if $hasMessages}
                <div class="messages-table-scroll">
                    <table class="messages-table">
                        <thead>
                            <tr>
                                <th>{if $isInbox}{$text.from}{else}{$text.to}{/if}</th>
                                <th>{$text.subject}</th>
                                <th>{$text.date}</th>
                                {if $canDelete}<th><span class="sr-only">{$text.actions}</span></th>{/if}
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $messages as $item}
                                <tr class="{if $item.unread}message-unread{/if}">
                                    <td data-label="{if $isInbox}{$text.from}{else}{$text.to}{/if}">
                                        <a href="{$item.profileUrl}">{$item.correspondent}</a>
                                    </td>
                                    <td data-label="{$text.subject}">
                                        <a class="message-title" href="{$item.readUrl}">
                                            {if $item.unread}<span class="message-unread-marker" aria-hidden="true"></span>{/if}
                                            {$item.title}
                                        </a>
                                    </td>
                                    <td data-label="{$text.date}">
                                        <time datetime="{$item.createdAtIso}">{$item.createdAt}</time>
                                    </td>
                                    {if $canDelete}
                                        <td class="message-actions">
                                            <form
                                                action="{$item.deleteUrl}"
                                                method="post"
                                                data-confirm="{$text.confirmDelete}"
                                            >
                                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                                <input type="hidden" name="box" value="{$item.box}">
                                                <input type="hidden" name="confirm" value="delete">
                                                <button type="submit" aria-label="{$text.delete}" title="{$text.delete}">
                                                    <i class="fa fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </td>
                                    {/if}
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>

                <footer class="messages-footer">
                    {if $hasPagination}
                        <nav class="messages-pagination" aria-label="{$text.title}">
                            {if $previousUrl}<a href="{$previousUrl}" rel="prev">{$text.previous}</a>{/if}
                            {foreach $pagination as $link}
                                <a href="{$link.url}" {if $link.current}aria-current="page"{/if}>{$link.page}</a>
                            {/foreach}
                            {if $nextUrl}<a href="{$nextUrl}" rel="next">{$text.next}</a>{/if}
                        </nav>
                    {/if}
                    {if $canDelete}
                        <form action="{$clearUrl}" method="post" data-confirm="{$text.confirmClear}">
                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                            <input type="hidden" name="box" value="{$mailbox}">
                            <input type="hidden" name="confirm" value="clear">
                            <button class="messages-danger-action" type="submit">{$text.clearMailbox}</button>
                        </form>
                    {/if}
                </footer>
            {else}
                <p class="messages-empty">
                    {if $isInbox}{$text.noInboxMessages}{else}{$text.noSentMessages}{/if}
                </p>
            {/if}
        </section>
    </div>
</main>
