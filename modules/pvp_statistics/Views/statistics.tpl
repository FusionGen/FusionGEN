{if $unavailable}
    <p class="alert alert-danger" role="alert">{$text.unavailable}</p>
{elseif !$supported}
    <p class="alert alert-warning" role="alert">{$text.unsupported}</p>
{else}
    <section class="pvp-statistics-section">
        <h2>{$text.topKills}</h2>
        {if $hasHonorableKills}
            <div class="table-responsive">
                <table class="nice_table">
                    <thead>
                        <tr>
                            <th>{$text.rank}</th>
                            <th>{$text.character}</th>
                            <th>{$text.level}</th>
                            <th>{$text.kills}</th>
                            <th>{$text.race}</th>
                            <th>{$text.class}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $honorableKills as $player}
                            <tr>
                                <td>{$player.rank}</td>
                                <td><a class="color-c{$player.classId|default:0}" href="{$player.url}">{$player.name}</a></td>
                                <td>{$player.level}</td>
                                <td>{$player.kills}</td>
                                <td>{$player.race}</td>
                                <td>{$player.class}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}
            <p>{$text.noKills}</p>
        {/if}
    </section>

    <section class="pvp-statistics-section">
        <h2>{$text.arena2}</h2>
        {if $hasTeams2}
            {include file='teams.tpl' teams=$teams2 capabilities=$teams2Capabilities}
        {else}
            <p>{$text.no2}</p>
        {/if}
    </section>
    <section class="pvp-statistics-section">
        <h2>{$text.arena3}</h2>
        {if $hasTeams3}
            {include file='teams.tpl' teams=$teams3 capabilities=$teams3Capabilities}
        {else}
            <p>{$text.no3}</p>
        {/if}
    </section>
    <section class="pvp-statistics-section">
        <h2>{$text.arena5}</h2>
        {if $hasTeams5}
            {include file='teams.tpl' teams=$teams5 capabilities=$teams5Capabilities}
        {else}
            <p>{$text.no5}</p>
        {/if}
    </section>
{/if}
