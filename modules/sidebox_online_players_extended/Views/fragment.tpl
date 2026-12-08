{if !$hasRealms}
    <p>{lang('noRealms', 'sidebox_online_players_extended')}</p>
{else}
    <p>{lang('online', 'sidebox_online_players_extended')}: {$total}</p>
    {foreach $realms as $realm}
        <section class="sidebox-online-players-extended__realm">
            <h3>{$realm.name}</h3>
            {if !$realm.online}
                <p>{lang('offline', 'sidebox_online_players_extended')}</p>
            {else}
                {if $realm.hasUptime}
                    <p>{lang('uptime', 'sidebox_online_players_extended')}: {$realm.uptime}</p>
                {/if}
                {if !$realm.hasPopulation}
                    <p>{lang('unavailable', 'sidebox_online_players_extended')}</p>
                {else}
                    <p>{lang('online', 'sidebox_online_players_extended')}: {$realm.total}</p>
                    <dl class="sidebox-online-players-extended__factions">
                        <div>
                            <dt>{lang('alliance', 'sidebox_online_players_extended')}</dt>
                            <dd>{$realm.alliance}</dd>
                            <progress
                                class="sidebox-online-players-extended__bar sidebox-online-players-extended__bar--alliance"
                                max="100"
                                value="{$realm.alliancePercent}"
                            >{$realm.alliancePercent}%</progress>
                        </div>
                        <div>
                            <dt>{lang('horde', 'sidebox_online_players_extended')}</dt>
                            <dd>{$realm.horde}</dd>
                            <progress
                                class="sidebox-online-players-extended__bar sidebox-online-players-extended__bar--horde"
                                max="100"
                                value="{$realm.hordePercent}"
                            >{$realm.hordePercent}%</progress>
                        </div>
                    </dl>
                {/if}
            {/if}
        </section>
    {/foreach}
{/if}
{if $realmlist !== ''}
    <p>{lang('realmlist', 'sidebox_online_players_extended')}: {$realmlist}</p>
{/if}
