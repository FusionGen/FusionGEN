<div class="character-profile" data-character-profile>
    <header class="character-profile__header">
        {if $character.face}<img src="{$character.face}" alt="" width="88" height="88" loading="eager" decoding="async" fetchpriority="high">{/if}
        <div>
            <h2
                class="character-profile__name color-c{$character.classId|default:0}"
                data-character-tooltip-url="{$character.tooltipUrl|default:''}"
                tabindex="0"
            >{$character.name}</h2>
            <p>{$character.race} {$character.class} · {$character.level}</p>
            <p>{$text.zone}: {$character.zone}</p>
            <p>{if $character.guild}❮{$character.guild.name}❯ · {/if}{$character.realm}</p>
        </div>
    </header>

    <section class="character-equipment" aria-labelledby="character-equipment-title">
        <h2 id="character-equipment-title" class="visually-hidden">{$text.equipment}</h2>
        <div class="character-equipment__column character-equipment__column--left">
            {foreach ['head', 'neck', 'shoulders', 'back', 'chest', 'body', 'tabard', 'wrists'] as $slot}
                {include file='item.tpl' item=$items[$slot] slot=$slot}
            {/foreach}
        </div>

        <div class="character-equipment__center">
            <span class="character-equipment__portrait">
                {if $character.face}<img src="{$character.face}" alt="" width="148" height="148" loading="lazy" decoding="async">{/if}
                <strong>{$character.level}</strong>
            </span>
            <span class="character-equipment__character-name color-c{$character.classId|default:0}">{$character.name}</span>
        </div>

        <div class="character-equipment__column character-equipment__column--right">
            {foreach ['hands', 'waist', 'legs', 'feet', 'finger1', 'finger2', 'trinket1', 'trinket2'] as $slot}
                {include file='item.tpl' item=$items[$slot] slot=$slot}
            {/foreach}
        </div>

        <div class="character-equipment__weapons">
            {foreach ['mainhand', 'offhand', 'ranged'] as $slot}
                {include file='item.tpl' item=$items[$slot] slot=$slot}
            {/foreach}
        </div>
    </section>

    {if isset($character.stats.maxhealth) || isset($character.stats.maxpower1)}
        <div class="character-bars">
            {if isset($character.stats.maxhealth)}
                <div><span>{$text.health}</span><strong>{$character.stats.maxhealth}</strong><i></i></div>
            {/if}
            {if isset($character.stats.maxpower1)}
                <div><span>{$text.power}</span><strong>{$character.stats.maxpower1}</strong><i></i></div>
            {/if}
        </div>
    {/if}

    <div class="character-details">
        <section class="section-body">
            <h2 class="section-header">{$text.attributes}</h2>
            <dl class="character-stats">
                {foreach $character.attributes|default:[] as $attribute}
                    <dt>{$attribute.label}</dt><dd>{$attribute.value}</dd>
                {/foreach}
            </dl>
        </section>

        <section class="section-body">
            <h2 class="section-header">{$text.pvp}</h2>
            <dl class="character-stats">
                <dt>{$text.kills}</dt><dd>{$character.pvp.kills|default:$text.unknown}</dd>
                {if $character.pvp.showHonor}
                    <dt>{$text.honor}</dt><dd>{$character.pvp.honor|default:$text.unknown}</dd>
                {/if}
                {if $character.pvp.showArena}
                    <dt>{$text.arena}</dt><dd>{$character.pvp.arena|default:$text.unknown}</dd>
                {/if}
            </dl>
        </section>
    </div>
</div>
