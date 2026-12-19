<div class="vote-page">
    <p id="vote-status" role="status" aria-live="polite"></p>
    {if $hasSites}
        <div class="vote-grid">
            {foreach $sites as $site}
                <article class="vote-card{if ! $site.canVote || !empty($site.unavailable)} vote-disabled{/if}">
                    {if $site.vote_image}
                        <img src="{$site.vote_image}" alt="{$site.vote_sitename}" loading="lazy" decoding="async">
                    {else}
                        <h2>{$site.vote_sitename}</h2>
                    {/if}
                    {if !empty($site.unavailable)}
                        <p>{$text.unavailable}</p>
                    {elseif $site.canVote}
                        <form action="{$action}" method="post" class="vote-form" data-csrf-url="{$csrfUrl}" data-form-request-url="{$formRequestUrl}" data-unavailable="{$text.unavailable}">
                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                            <input type="hidden" name="id" value="{$site.id}">
                            <button type="submit">{$text.voteNow}</button>
                            <span>{$site.points_per_vote} {if $site.points_per_vote == 1}{$text.votingPoint}{else}{$text.votingPoints}{/if}</span>
                        </form>
                    {else}
                        <p>{$site.remaining} {$text.remaining}</p>
                    {/if}
                </article>
            {/foreach}
        </div>
    {else}
        <p>{$text.noSites}</p>
    {/if}
</div>
