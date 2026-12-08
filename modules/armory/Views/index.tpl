<div class="armory-search-page">
    <form
        id="armory-search"
        class="armory-search-form"
        data-url="{$searchUrl}"
        data-empty="{$text.empty}"
        data-unavailable="{$text.unavailable}"
    >
        <label>
            <span class="sr-only">{$text.search}</span>
            <input
                type="search"
                name="search"
                placeholder="{$text.placeholder}"
                required
                minlength="2"
                maxlength="100"
                autocomplete="off"
            >
        </label>

        <select name="realm">
            {foreach $realms as $realm}
                <option value="{$realm.id}">{$realm.name}</option>
            {/foreach}
        </select>

        <select name="type">
            <option value="characters">{$text.characters}</option>
            <option value="guilds">{$text.guilds}</option>
            <option value="items">{$text.items}</option>
        </select>

        <button type="submit">{$text.search}</button>
    </form>

    <p id="armory-status" aria-live="polite"></p>
    <ul id="armory-results"></ul>
</div>
