<article
    class="store-item q{$item.quality}"
    data-store-item
    data-realm-id="{$item.realm_id}"
    data-category-id="{$item.category_id}"
    data-group-id="{$item.group_id}"
    data-name="{$item.name} {$item.description}"
    data-item-tooltip-url="{$item.tooltip_url}"
>
    <img src="{$item.icon_url}" alt="" width="56" height="56" loading="lazy" decoding="async">
    <div class="store-item__content">
        <h3>{$item.name}</h3>
        {if $item.description}<p>{$item.description}</p>{/if}
        <div class="store-item__actions">
            {if $item.vp_price == 0 && $item.dp_price == 0}
                <button
                    class="store-item__buy"
                    type="button"
                    data-store-add
                    data-id="{$item.id}"
                    data-currency="free"
                    data-name="{$item.name}"
                    data-price="0"
                >{$text.free}</button>
            {elseif $item.vp_price > 0}
                <button
                    class="store-item__buy"
                    type="button"
                    data-store-add
                    data-id="{$item.id}"
                    data-currency="vp"
                    data-name="{$item.name}"
                    data-price="{$item.vp_price}"
                >{$text.buyVp}: {$item.vp_price} {$text.vp}</button>
            {/if}
            {if !($item.vp_price == 0 && $item.dp_price == 0) && $item.dp_price > 0}
                <button
                    class="store-item__buy"
                    type="button"
                    data-store-add
                    data-id="{$item.id}"
                    data-currency="dp"
                    data-name="{$item.name}"
                    data-price="{$item.dp_price}"
                >{$text.buyDp}: {$item.dp_price} {$text.dp}</button>
            {/if}
        </div>
    </div>
</article>
