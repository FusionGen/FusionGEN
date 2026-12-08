<div
    class="store-panel"
    data-checkout-url="{$checkoutUrl}"
    data-csrf-name="{$csrfName}"
    data-csrf-hash="{$csrfHash}"
    data-empty-cart="{$text.emptyCart}"
    data-remove="{$text.remove}"
    data-loading="{$text.loading}"
    data-request-failed="{$text.requestFailed}"
    data-items-count="{$text.itemsCount}"
    data-free="{$text.free}"
>
    <header class="store-panel__header">
        <p>{$text.intro}</p>
    </header>

    <section class="store-toolbar" aria-label="{$text.items}">
        <label class="store-filter">
            <span>{$text.realm}</span>
            <select class="js-store-realm-filter">
                <option value="">{$text.allRealms}</option>
                {foreach $realms as $realm}
                    <option value="{$realm.id}">{$realm.name}</option>
                {/foreach}
            </select>
        </label>

        <label class="store-filter">
            <span>{$text.group}</span>
            <select class="js-store-group-filter">
                <option value="">{$text.allItems}</option>
                {foreach $groupFilters as $group}
                    <option value="{$group.value}">{$group.title}</option>
                {/foreach}
            </select>
        </label>

        <label class="store-filter store-filter--search">
            <span>{$text.search}</span>
            <input class="js-store-search" type="search" placeholder="{$text.filterByName}" autocomplete="off">
        </label>

        <div class="store-balance" aria-label="{$text.balance}">
            <span class="store-balance__currency store-balance__currency--vp">
                <strong>{$text.vp}</strong>
                <span class="js-store-balance-vp">{$vp}</span>
            </span>
            <span class="store-balance__currency store-balance__currency--dp">
                <strong>{$text.dp}</strong>
                <span class="js-store-balance-dp">{$dp}</span>
            </span>
        </div>
    </section>

    <section class="store-cart" aria-labelledby="store-cart-title">
        <header class="store-cart__header">
            <h2 id="store-cart-title">{$text.cart} (<span class="js-store-cart-count">0</span>)</h2>
            <div class="store-cart__summary">
                <span><span class="js-store-total-vp">0</span> {$text.vp}</span>
                <span><span class="js-store-total-dp">0</span> {$text.dp}</span>
                <button class="js-store-checkout" type="button" disabled>{$text.checkout}</button>
            </div>
        </header>
        <p class="js-store-empty">{$text.emptyCart}</p>
        <ol class="store-cart__lines js-store-lines"></ol>
        <div class="store-checkout js-store-checkout-panel" aria-live="polite"></div>
    </section>

    {if $hasRealms}
        <div class="store-browser">
            <nav class="store-categories" aria-label="{$text.categories}">
                <h2>{$text.categories}</h2>
                <button class="store-category-link is-active" type="button" data-store-category data-realm-id="" data-category-id="" data-group-id="">
                    {$text.showAll}
                </button>
                {foreach $realms as $realm}
                    <section class="store-category-realm">
                        <h3>{$realm.name}</h3>
                        {foreach $realm.categories as $category}
                            <details class="store-category" {if !$minimize}open{/if}>
                                <summary>
                                    {if $category.iconClass}<i class="{$category.iconClass}" aria-hidden="true"></i>{/if}
                                    {$category.title}
                                </summary>
                                <div class="store-category__links">
                                    <button
                                        class="store-category-link"
                                        type="button"
                                        data-store-category
                                        data-realm-id="{$realm.id}"
                                        data-category-id="{$category.id}"
                                        data-group-id=""
                                    >
                                        {$text.allItems}
                                    </button>
                                    {foreach $category.groups as $group}
                                        <button
                                            class="store-category-link store-category-link--child"
                                            type="button"
                                            data-store-category
                                            data-realm-id="{$realm.id}"
                                            data-category-id="{$category.id}"
                                            data-group-id="{$group.id}"
                                        >
                                            {if $group.iconClass}<i class="{$group.iconClass}" aria-hidden="true"></i>{/if}
                                            <span>{$group.title}</span>
                                        </button>
                                    {/foreach}
                                </div>
                            </details>
                        {/foreach}
                    </section>
                {/foreach}
            </nav>

            <div class="store-results">
                {foreach $realms as $realm}
                    <section class="store-realm" data-store-collection data-realm-id="{$realm.id}">
                        <h2>{$realm.name}</h2>
                        {foreach $realm.categories as $category}
                            <section
                                class="store-category-result"
                                data-store-collection
                                data-realm-id="{$realm.id}"
                                data-category-id="{$category.id}"
                            >
                                <h3>
                                    {if $category.iconClass}<i class="{$category.iconClass} store-group__icon" aria-hidden="true"></i>{/if}
                                    {$category.title}
                                </h3>
                                {if $category.items}
                                    <div class="store-list">
                                        {foreach $category.items as $item}
                                            {include file='item_card.tpl' item=$item text=$text}
                                        {/foreach}
                                    </div>
                                {/if}
                                {foreach $category.groups as $group}
                                    <section
                                        class="store-group"
                                        data-store-collection
                                        data-realm-id="{$realm.id}"
                                        data-category-id="{$category.id}"
                                        data-group-id="{$group.id}"
                                    >
                                        <h4>
                                            {if $group.iconClass}<i class="{$group.iconClass} store-group__icon" aria-hidden="true"></i>{/if}
                                            {$group.title}
                                        </h4>
                                        <div class="store-list">
                                            {foreach $group.items as $item}
                                                {include file='item_card.tpl' item=$item text=$text}
                                            {/foreach}
                                        </div>
                                    </section>
                                {/foreach}
                            </section>
                        {/foreach}
                        {if $realm.items}
                            <section class="store-group" data-store-collection data-realm-id="{$realm.id}" data-category-id="0" data-group-id="0">
                                <h3>{$text.allItems}</h3>
                                <div class="store-list">
                                    {foreach $realm.items as $item}
                                        {include file='item_card.tpl' item=$item text=$text}
                                    {/foreach}
                                </div>
                            </section>
                        {/if}
                    </section>
                {/foreach}
                <p class="store-no-results js-store-no-results" hidden>{$text.noMatchingItems}</p>
            </div>
        </div>
    {else}
        <p>{$text.noItems}</p>
    {/if}
</div>
