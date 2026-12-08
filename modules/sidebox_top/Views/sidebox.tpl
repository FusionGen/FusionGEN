{if !$hasRealms}
    <p class="sidebox-top__empty">{$text.noRealms}</p>
{else}
    <section
        id="{$instanceId}"
        class="sidebox-top__app"
        data-sidebox-top
        data-label-kills="{$text.kills}"
        data-label-points="{$text.points}"
        data-label-level="{$text.level}"
        data-label-leader="{$text.leader}"
        data-label-no-players="{$text.noPlayers}"
        data-label-no-guilds="{$text.noGuilds}"
    >
        {if $hasMultipleRealms}
            <label class="sidebox-top__realm-label" for="{$instanceId}-realm">{$text.chooseRealm}</label>
            <select id="{$instanceId}-realm" class="sidebox-top__realm" data-top-realm>
                {foreach $realms as $realm}
                    <option value="{$realm.id}" data-url="{$realm.url}">{$realm.name}</option>
                {/foreach}
            </select>
        {else}
            <select data-top-realm hidden aria-hidden="true" tabindex="-1">
                {foreach $realms as $realm}
                    <option value="{$realm.id}" data-url="{$realm.url}">{$realm.name}</option>
                {/foreach}
            </select>
        {/if}

        <div class="sidebox-top__state" data-top-loading>{$text.loading}</div>
        <div class="sidebox-top__state sidebox-top__state--error" data-top-error hidden>{$text.unavailable}</div>

        <div data-top-content hidden>
            <nav class="sidebox-top__periods" aria-label="{$text.pvp}" data-top-periods>
                <button type="button" data-top-period="today">{$text.todayKills}</button>
                <button type="button" data-top-period="yesterday">{$text.yesterdayKills}</button>
                <button type="button" class="is-active" data-top-period="total">{$text.totalKills}</button>
            </nav>

            <div class="sidebox-top__list" data-top-list></div>

            <nav class="sidebox-top__types" aria-label="{$text.chooseRanking}">
                <button type="button" class="is-active" data-top-type="pvp">{$text.pvp}</button>
                <button type="button" data-top-type="achievements">{$text.achievements}</button>
                <button type="button" data-top-type="guilds">{$text.guilds}</button>
            </nav>

        </div>
    </section>
{/if}
