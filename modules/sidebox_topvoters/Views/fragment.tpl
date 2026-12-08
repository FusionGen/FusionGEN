<section class="sidebox-topvoters__widget">
    {if $giftboxUrl}
        <img
            class="sidebox-topvoters__gift"
            src="{$giftboxUrl}"
            alt=""
            width="119"
            height="119"
            loading="lazy"
            decoding="async"
        >
    {/if}

    <header class="sidebox-topvoters__header">
        <h3>{$text.title}</h3>
        <p>{$text.resetWeekly}</p>
    </header>

    {if $hasAccounts}
        <ol class="sidebox-topvoters__accounts">
            {foreach $accounts as $account}
                <li>
                    <span class="sidebox-topvoters__rank">{$account.rank}</span>
                    <a href="{$account.url}" title="{$text.viewProfile}">{$account.nickname}</a>
                    <span class="sidebox-topvoters__votes">{$account.votes} {$text.votes}</span>
                </li>
            {/foreach}
        </ol>
    {else}
        <p class="sidebox-topvoters__empty">{$text.empty}</p>
    {/if}

    <footer class="sidebox-topvoters__footer">{$text.footer}</footer>
</section>
