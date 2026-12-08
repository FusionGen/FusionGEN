<div class="changelog-page">
    {if $canAddCategory}
        <form class="changelog-form" action="{$categoryAction}" method="post" data-changelog-form>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <label for="changelog-category-name">{$text.categoryName}</label>
            <input
                id="changelog-category-name"
                class="form-control"
                name="name"
                type="text"
                maxlength="50"
                required
            >
            <button class="nice_button rounded" type="submit">{$text.newCategory}</button>
        </form>
    {/if}

    {if $canAddChange && $hasCategories}
        <form class="changelog-form" action="{$changeAction}" method="post" data-changelog-form>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <label for="changelog-category">{$text.categoryName}</label>
            <select id="changelog-category" class="form-select" name="category" required>
                {foreach $categories as $category}
                    <option value="{$category.id}">{$category.typeName}</option>
                {/foreach}
            </select>
            <label for="changelog-message">{$text.changeMessage}</label>
            <textarea
                id="changelog-message"
                class="form-control"
                name="message"
                maxlength="65000"
                required
            ></textarea>
            <button class="nice_button rounded" type="submit">{$text.newChange}</button>
        </form>
    {/if}

    {if $hasGroups}
        <div class="changelog-groups">
            {foreach $groups as $date => $types}
                <section class="changelog-day">
                    <h2>{$date}</h2>
                    {foreach $types as $type => $changes}
                        <h3>{$type}</h3>
                        <ul>
                            {foreach $changes as $change}
                                <li>
                                    <span>{$change.message}</span>
                                    <small>{$change.author}</small>
                                </li>
                            {/foreach}
                        </ul>
                    {/foreach}
                </section>
            {/foreach}
        </div>
        <p class="alert alert-danger" role="alert" data-changelog-error hidden></p>
    {else}
        <p class="alert alert-info">{$text.noChanges}</p>
    {/if}
</div>
