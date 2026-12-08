<article class="character-tooltip">
    {if $character.face}<img class="character-tooltip__portrait" src="{$character.face}" alt="" width="56" height="56" decoding="async">{/if}
    <div>
        <strong class="character-tooltip__name color-c{$character.classId}">{$character.name}</strong>
        <span>{$levelLabel}: {$character.level}</span>
        <span>{$character.race}</span>
        <span class="color-c{$character.classId}">{$character.class}</span>
        <span>{$zoneLabel}: {$character.zone}</span>
        {if $character.guild}<span>❮{$character.guild}❯</span>{/if}
        <span>{$character.realm}</span>
    </div>
</article>
