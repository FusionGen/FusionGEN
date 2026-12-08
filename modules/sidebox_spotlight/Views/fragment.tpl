<section
    class="spotlight"
    id="{$spotlightId}"
    data-spotlight
    data-rotation-seconds="{$rotationSeconds}"
>
    {if $hasItems}
        <div class="spotlight-items">
            {foreach $items as $item}
                <article
                    class="spotlight-item{if $item.active} is-active{/if}"
                    id="{$spotlightId}-item-{$item@iteration}"
                    data-spotlight-item
                    aria-hidden="{if $item.active}false{else}true{/if}"
                    {if !$item.active}hidden{/if}
                >
                    {if $item.image}
                        <img
                            class="item-image"
                            src="{$item.image}"
                            alt=""
                            width="320"
                            height="100"
                            loading="lazy"
                            decoding="async"
                            referrerpolicy="no-referrer"
                        >
                    {/if}
                    {if $item.title}<h3 class="item-title" title="{$item.title}">{$item.title}</h3>{/if}
                    {if $item.contents}<p class="item-contents">{$item.contents}</p>{/if}
                </article>
            {/foreach}
        </div>

        {if $hasPagination}
            <nav class="spotlight-pagination" aria-label="{$text.pagination}">
                {foreach $items as $item}
                    <button
                        class="spotlight-pagination__button{if $item.active} is-active{/if}"
                        type="button"
                        aria-label="{$item.buttonLabel}"
                        aria-controls="{$spotlightId}-item-{$item@iteration}"
                        aria-pressed="{if $item.active}true{else}false{/if}"
                        data-spotlight-target="{$item@iteration-1}"
                    ></button>
                {/foreach}
            </nav>
        {/if}
    {else}
        <p class="spotlight-error">{$text.empty}</p>
    {/if}
</section>
