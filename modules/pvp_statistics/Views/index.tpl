{if !$hasRealms}
    <p class="alert alert-info">{$text.noRealms}</p>
{else}
    <nav class="pvp-realm-navigation" aria-label="{$text.realm}">
        <select class="form-select pvp-realm-select" aria-label="{$text.realm}" data-pvp-realm-select>
            {foreach $realms as $realm}
                <option value="{$realm.url}" data-content-url="{$realm.dataUrl}"{if $realm.selected} selected{/if}>{$realm.name}</option>
            {/foreach}
        </select>
        <ul class="nav nav-pills mb-3">
            {foreach $realms as $realm}
                <li class="nav-item">
                    <a class="nav-link{if $realm.selected} active{/if}" href="{$realm.url}" data-pvp-realm-link data-content-url="{$realm.dataUrl}">
                        {$realm.name}
                    </a>
                </li>
            {/foreach}
        </ul>
    </nav>

    <div
        data-pvp-statistics
        data-content-url="{$dataUrl}"
        data-load-failed="{$text.loadFailed}"
        aria-live="polite"
    >
        <p class="text-center">{$text.loading}</p>
    </div>
{/if}
