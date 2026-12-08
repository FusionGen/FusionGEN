<main
    class="ucp-page levelup-page"
    data-levelup-root
    data-csrf-name="{$csrfName}"
    data-error="{$text.actionFailed}"
    data-confirm-title="{$text.confirm}"
    data-confirm-action="{$text.confirmAction}"
    data-cancel="{$text.cancel}"
    data-maximum-reached="{$text.maximumReached}"
>
    <div class="ucp-layout">
        <aside>{include file="navigation.tpl"}</aside>

        <section>
            <header class="levelup-header">
                <div>
                    <h1>{$text.title}</h1>
                    <p>{$text.intro}</p>
                </div>
                <dl class="levelup-balance">
                    <dt>{$text.donationPoints}</dt>
                    <dd data-balance-dp>{$balance.dp}</dd>
                </dl>
            </header>

            <p class="levelup-status" role="status" aria-live="polite"></p>
            <section class="levelup-characters">
                <h2>{$text.characters}</h2>
                {if $hasCharacters}
                    {foreach $realms as $realm}
                        <section class="levelup-realm">
                            <h3>{$realm.realmName}</h3>
                            <div class="levelup-character-grid">
                                {foreach $realm.characters as $character}
                                    <form action="{$submitUrl}" method="post" data-levelup-form>
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                        <input type="hidden" name="request_key" value="{$requestKey}">
                                        <input type="hidden" name="realm_id" value="{$realm.realmId}">
                                        <input type="hidden" name="guid" value="{$character.guid}">

                                        <div class="levelup-character-copy">
                                            <div class="levelup-character-heading">
                                                <strong
                                                    class="color-c{$character.classId|default:0}"
                                                    {if $character.tooltipUrl|default:''}
                                                        data-character-tooltip-url="{$character.tooltipUrl}"
                                                    {/if}
                                                >{$character.name}</strong>
                                                <span
                                                    class="levelup-character-state"
                                                    data-online="{if $character.online}true{else}false{/if}"
                                                >
                                                    {if $character.online}{$text.online}{else}{$text.offline}{/if}
                                                </span>
                                            </div>
                                            <span>{$character.raceName} · {$character.className}</span>
                                            <span>{$text.level} <b data-character-level>{$character.level}</b></span>
                                            <span>{$text.zone}: {$character.zoneName}</span>
                                        </div>

                                        {if $character.hasPlans}
                                            <label>
                                                <span>{$text.targetLevel}</span>
                                                <select name="target_level" data-level-plan>
                                                    {foreach $character.plans as $plan}
                                                        <option value="{$plan.level}" data-price="{$plan.price}">
                                                            {$text.level} {$plan.level} · {$plan.price} {$text.donationPoints}
                                                        </option>
                                                    {/foreach}
                                                </select>
                                            </label>
                                            <button
                                                type="submit"
                                                {if $character.online}disabled title="{$text.mustBeOffline}"{/if}
                                            >
                                                {$text.purchase}
                                            </button>
                                        {else}
                                            <p class="levelup-maximum">{$text.maximumReached}</p>
                                        {/if}
                                    </form>
                                {/foreach}
                            </div>
                        </section>
                    {/foreach}
                {else}
                    <p class="levelup-empty">{$text.noCharacters}</p>
                {/if}
            </section>
        </section>
    </div>
</main>
