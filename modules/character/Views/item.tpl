<span class="character-item{if $item.equipped} character-item--equipped{/if}{if $item.transmogrified} character-item--transmogrified{/if}" data-slot="{$slot}">
    {if $item.url}
        <a href="{$item.url}"{if $item.tooltipUrl} data-item-tooltip-url="{$item.tooltipUrl}"{/if}>
            <img src="{$item.icon}" alt="" width="60" height="60" loading="lazy" decoding="async">
        </a>
    {else}
        <img src="{$item.icon}" alt="" width="60" height="60" loading="lazy" decoding="async">
    {/if}
</span>
