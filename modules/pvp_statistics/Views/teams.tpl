<div class="table-responsive">
    <table class="nice_table">
        <thead>
            <tr>
                <th>{$text.rank}</th>
                <th>{$text.name}</th>
                <th>{$text.members}</th>
                {if $capabilities.faction}<th>{$text.faction}</th>{/if}
                {if $capabilities.seasonWins}<th>{$text.seasonWins}</th>{/if}
                <th>{$text.rating}</th>
            </tr>
        </thead>
        <tbody>
            {foreach $teams as $team}
                <tr>
                    <td>{$team@iteration}</td>
                    <td>{$team.name}</td>
                    <td>
                        {foreach $team.members as $member}
                            <a class="color-c{$member.classId|default:0}" href="{$member.url}" title="{$member.summary}">{$member.name}</a>{if !$member@last}, {/if}
                        {/foreach}
                    </td>
                    {if $capabilities.faction}
                        <td><span class="pvp-faction pvp-faction--{$team.factionClass}">{$team.faction}</span></td>
                    {/if}
                    {if $capabilities.seasonWins}
                        <td>{if $team.hasSeasonWins}{$team.seasonWins}{else}—{/if}</td>
                    {/if}
                    <td>{$team.rating}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
</div>
