<main
    class="ucp-page unstuck-page"
    data-unstuck-root
    data-csrf-name="{$csrfName}"
    data-error="{$text.actionFailed}"
    data-confirm-title="{$text.confirm}"
    data-confirm-action="{$text.confirmAction}"
    data-cancel="{$text.cancel}"
>
    <div class="ucp-layout">
        <aside>{include file="navigation.tpl"}</aside>

        <section>
            <header class="unstuck-header">
                <div>
                    <h1>{$text.title}</h1>
                    <p>{$text.intro}</p>
                </div>
                <dl class="unstuck-balance">
                    <dt>{$text.votePoints}</dt>
                    <dd data-balance-vp>{$balance.vp}</dd>
                </dl>
            </header>

            <p class="unstuck-status" role="status" aria-live="polite"></p>
            <div class="unstuck-service-note">
                {if $price > 0}
                    {$text.serviceCost}: <strong>{$price} {$text.votePoints}</strong>
                {else}
                    {$text.freeService}
                {/if}
            </div>

            <section class="unstuck-characters">
                <h2>{$text.characters}</h2>
                {if $hasCharacters}
                    {foreach $realms as $realm}
                        <section class="unstuck-realm">
                            <h3>{$realm.realmName}</h3>
                            <div class="unstuck-character-grid">
                                {foreach $realm.characters as $character}
                                    <form action="{$submitUrl}" method="post" data-unstuck-form>
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                        <input type="hidden" name="request_key" value="{$requestKey}">
                                        <input type="hidden" name="realm_id" value="{$realm.realmId}">
                                        <input type="hidden" name="guid" value="{$character.guid}">
                                        <div class="unstuck-character-copy">
                                            <div class="unstuck-character-heading">
                                                <strong
                                                    class="color-c{$character.classId|default:0}"
                                                    {if $character.tooltipUrl|default:''}
                                                        data-character-tooltip-url="{$character.tooltipUrl}"
                                                    {/if}
                                                >{$character.name}</strong>
                                                <span
                                                    class="unstuck-character-state"
                                                    data-online="{if $character.online}true{else}false{/if}"
                                                >
                                                    {if $character.online}{$text.online}{else}{$text.offline}{/if}
                                                </span>
                                            </div>
                                            <span>{$character.raceName} · {$character.className}</span>
                                            <span>{$text.level} {$character.level}</span>
                                            <span>{$text.zone}: {$character.zoneName}</span>
                                        </div>
                                        <button
                                            type="submit"
                                            {if $character.online}disabled title="{$text.mustBeOffline}"{/if}
                                        >
                                            <span aria-hidden="true">↥</span>
                                            {$text.takeMeHome}
                                        </button>
                                    </form>
                                {/foreach}
                            </div>
                        </section>
                    {/foreach}
                {else}
                    <p class="unstuck-empty">{$text.noCharacters}</p>
                {/if}
            </section>
        </section>
    </div>
</main>
