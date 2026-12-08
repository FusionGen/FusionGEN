<main
    class="ucp-page teleport-page"
    data-teleport-root
    data-csrf-name="{$csrfName}"
    data-error="{$text.actionFailed}"
>
    <div class="ucp-layout">
        <aside>
            <nav class="ucp-navigation" aria-label="{$navigationLabel}">
                <ul>
                    {foreach $navigation as $item}
                        <li><a href="{$item.url}"{if $item.active} class="active" aria-current="page"{/if}>{$item.label}</a></li>
                    {/foreach}
                </ul>
            </nav>
        </aside>

        <section>
            <header class="teleport-header">
                <div>
                    <h1>{$text.title}</h1>
                    <p>{$text.intro}</p>
                </div>
                <dl class="teleport-balances">
                    <div><dt>{$text.vp}</dt><dd data-balance-vp>{$points.vp}</dd></div>
                    <div><dt>{$text.dp}</dt><dd data-balance-dp>{$points.dp}</dd></div>
                </dl>
            </header>
            <p class="teleport-status" role="status" aria-live="polite"></p>

            <div class="teleport-grid">
                <section>
                    <h2>{$text.characters}</h2>
                    {if $hasCharacters}
                        <div class="teleport-character-list">
                            {foreach $characters as $realm}
                                <section class="teleport-realm">
                                    <h3>{$realm.realmName}</h3>
                                    {foreach $realm.characters as $character}
                                        <label class="teleport-character{if $character.online} teleport-character-online{/if}">
                                            <input
                                                type="radio"
                                                name="teleport_character"
                                                value="{$character.guid}"
                                                data-character
                                                data-realm="{$realm.realmId}"
                                                data-faction="{$character.faction}"
                                                data-level="{$character.level}"
                                                data-gold="{$character.gold}"
                                                {if $character.online}disabled{/if}
                                            >
                                            <span>
                                                <strong
                                                    class="color-c{$character.classId|default:0}"
                                                    {if $character.tooltipUrl|default:''}data-character-tooltip-url="{$character.tooltipUrl}"{/if}
                                                >{$character.name}</strong>
                                                <small>{$character.raceName} · {$character.className} · {$text.level} {$character.level}</small>
                                                <small>{$text.zone}: {$character.zoneName}</small>
                                                {if $character.online}<small>{$text.mustBeOffline}</small>{/if}
                                            </span>
                                            <span><strong data-character-gold="{$character.guid}">{$character.gold}</strong> {$text.gold}</span>
                                        </label>
                                    {/foreach}
                                </section>
                            {/foreach}
                        </div>
                    {else}
                        <p class="teleport-empty">{$text.noCharacters}</p>
                    {/if}
                </section>

                <section>
                    <h2>{$text.locations}</h2>
                    {if $hasLocations}
                        <div class="teleport-tabs" role="tablist" aria-label="{$text.locations}">
                            {foreach $locationSections as $section}
                                <button
                                    type="button"
                                    role="tab"
                                    id="{$section.id}-tab"
                                    aria-controls="{$section.id}"
                                    aria-selected="{if $section@first}true{else}false{/if}"
                                    class="{if $section@first}active{/if}"
                                    data-teleport-tab="{$section.id}"
                                >{$section.label}</button>
                            {/foreach}
                        </div>
                        <div class="teleport-location-sections">
                            {foreach $locationSections as $section}
                                <section
                                    id="{$section.id}"
                                    role="tabpanel"
                                    aria-labelledby="{$section.id}-tab"
                                    tabindex="0"
                                    data-teleport-panel
                                    {if !$section@first}hidden{/if}
                                >
                                    <div class="teleport-location-list">
                                        {foreach $section.locations as $location}
                                            <form
                                                action="{$submitUrl}"
                                                method="post"
                                                data-teleport-form
                                                data-realm="{$location.realm}"
                                                data-faction="{$location.required_faction}"
                                                data-required-level="{$location.requiredLevel}"
                                            >
                                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                                <input type="hidden" name="request_key" value="{$requestKey}">
                                                <input type="hidden" name="location_id" value="{$location.id}">
                                                <input type="hidden" name="guid" value="">
                                                <div>
                                                    <strong>{$location.name}</strong>
                                                    {if $location.description}<p>{$location.description}</p>{/if}
                                                    {if $location.requiredLevel > 0}
                                                        <small>{$text.requiredLevel}: {$location.requiredLevel}</small>
                                                    {/if}
                                                    <small data-level-warning hidden>{$text.levelTooLow}</small>
                                                </div>
                                                <button type="submit" disabled>
                                                    {$text.teleport} ·
                                                    {if $location.currency == 'free'}
                                                        {$text.free}
                                                    {elseif $location.currency == 'vp'}
                                                        {$location.cost} {$text.vp}
                                                    {elseif $location.currency == 'dp'}
                                                        {$location.cost} {$text.dp}
                                                    {else}
                                                        {$location.cost} {$text.gold}
                                                    {/if}
                                                </button>
                                            </form>
                                        {/foreach}
                                    </div>
                                </section>
                            {/foreach}
                        </div>
                        <p class="teleport-empty" data-select-character>{$text.selectCharacter}</p>
                        <p class="teleport-empty" data-no-matching-location hidden>{$text.noLocations}</p>
                    {else}
                        <p class="teleport-empty">{$text.noLocations}</p>
                    {/if}
                </section>
            </div>
        </section>
    </div>
</main>
