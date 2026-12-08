<div class="item-tooltip">
    <img class="item-tooltip__icon" src="{$iconUrl}" alt="" width="44" height="44" loading="eager" decoding="async">
    <div class="item-tooltip__content">
        <span class="item-tooltip__name q{$item.quality}">{$item.name}</span><br>

        {if $item.transmog}
            <span class="item-tooltip__transmog">
                {$text.transmogrified_to}<br>
                <span class="q{$item.transmog.quality}">{$item.transmog.name}</span>
            </span><br>
        {/if}

        {if $item.heroic}
            <span class="q2">{$text.heroic}</span><br>
        {/if}
        {if $item.level}
            <span class="q">{$text.item_level} {$item.level}</span><br>
        {/if}

    {if $item.accountBound}
        {$text.account_bound}<br>
    {/if}
    {if $item.bind}
        {$item.bind}<br>
    {/if}
    {if $item.uniqueEquipped}
        {$text.unique_equipped}<br>
    {/if}
    {if $item.uniqueCount}
        {$text.unique}{if $item.uniqueCount > 1} ({$item.uniqueCount}){/if}<br>
    {/if}
    {if $item.slot}
        <div class="item-tooltip__left">{$item.slot}</div>
    {/if}
    {if $item.type}
        <div class="item-tooltip__right">{$item.type}</div>
    {/if}
    <div class="item-tooltip__clear"></div>

    {if $item.armor}
        {$item.armor} {$text.armor}<br>
    {/if}
    {if $item.damages}
        <div class="item-tooltip__left">
            {foreach $item.damages as $damage}
                {$damage.minimum} - {$damage.maximum}{if $damage.type} {$damage.type}{/if} {$text.damage}{if !$damage@last}<br>{/if}
            {/foreach}
        </div>
        {if $item.speed}<div class="item-tooltip__right item-tooltip__speed">{$text.speed} {$item.speed}</div>{/if}
        {if $item.dps}<br>({$item.dps} {$text.dps}){/if}<br>
    {/if}

    {foreach $item.attributes as $attribute}
        {if $attribute.kind == 'regular'}
            +{$attribute.value} {$attribute.label}<br>
        {elseif $attribute.kind == 'restores'}
            <span class="q2">{$text.restores} {$attribute.value} {$attribute.label}</span><br>
        {else}
            <span class="q2">{$text.increases} {$attribute.label} {$text.by} {$attribute.value}.</span><br>
        {/if}
    {/foreach}

    {foreach $item.resistances as $resistance}
        + {$resistance.value} {$resistance.label}<br>
    {/foreach}
    {foreach $item.sockets as $socket}
        <span class="socket-slot {$socket.class}" data-socket-color="{$socket.color}">{$socket.label}</span><br>
    {/foreach}
    {if $item.socketBonus}
        <span class="q0" data-socket-bonus="{$item.socketBonus}">{$text.socket_bonus}: #{$item.socketBonus}</span><br>
    {/if}

    {if $item.durability}
        {$text.durability} {$item.durability} / {$item.durability}<br>
    {/if}
    {if $item.required}
        {$text.requires_level} {$item.required}<br>
    {/if}
    {if $item.requiredSpell}
        {$text.requires_spell}:
        <a class="q2" href="{$item.wowheadBaseUrl}/spell={$item.requiredSpell.id}" target="_blank" rel="noopener noreferrer">
            {if $item.requiredSpell.text}{$item.requiredSpell.text}{else}#{$item.requiredSpell.id}{/if}
        </a><br>
    {/if}
    {if $item.allowedClasses}
        {$text.classes}:
        {foreach $item.allowedClasses as $class}
            <span class="color-c{$class.id}">{$class.name}</span>{if !$class@last}, {/if}
        {/foreach}<br>
    {/if}
    {if $item.allowedRaces}
        {$text.races}:
        {foreach $item.allowedRaces as $race}
            {$race.name}{if !$race@last}, {/if}
        {/foreach}<br>
    {/if}
    {if $item.stackSize > 1}
        {$text.stack_count}: {$item.stackSize}<br>
    {/if}
    {if $item.containerSlots}
        {$text.container_slots}: {$item.containerSlots}<br>
    {/if}
    {if $item.duration}
        {$text.duration}: {$item.duration} {$text.seconds}<br>
    {/if}

    {foreach $item.spells as $spell}
        <a class="q2" href="{$item.wowheadBaseUrl}/spell={$spell.id}" target="_blank" rel="noopener noreferrer">
            {$spell.trigger}{if $spell.text}{$spell.text}{else}{$text.unknown_effect}{/if}
        </a><br>
    {/foreach}

        {if $item.remoteDescription}
            <span class="item-tooltip__remote-description">{$item.remoteDescription}</span>
        {elseif $item.description}
            <span class="item-tooltip__remote-description q2">{$item.description}</span>
        {/if}
    </div>
</div>
