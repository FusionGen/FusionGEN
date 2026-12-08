<div data-visitor-fragment>
    <p>
        <span>{$summary}</span>
        {if $hasVisitors}
            <button
                type="button"
                class="sidebox-link-button"
                data-visitors-toggle
                data-details="{if $showDetails}1{else}0{/if}"
                aria-expanded="{if $showDetails}true{else}false{/if}"
            >{if $showDetails}{$text.hide}{else}{$text.who}{/if}</button>
        {/if}
    </p>
    {if $showDetails}
        <div class="sidebox-visitors-details">
            {if $hasMembers}
                <ul>
                    {foreach $members as $member}<li><a href="{$member.url}">{$member.nickname}</a></li>{/foreach}
                </ul>
            {/if}
            {if $hasGuests}<p>{$guestSummary}</p>{/if}
            {if !$hasMembers && !$hasGuests}<p>{$text.nobody}</p>{/if}
        </div>
    {/if}
</div>
