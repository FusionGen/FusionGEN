{if $realms === []}
    <p>{lang('noRealms', 'sidebox_status')}</p>
{else}
    {foreach $realms as $realm}
        <section class="sidebox-status__realm{if !$realm.online} sidebox-status__realm--offline{/if}">
            <header class="sidebox-status__header">
                <h3>{$realm.name}</h3>
                <span class="sidebox-status__indicator" aria-hidden="true"></span>
            </header>
            {if isset($realm.hasUptime) && $realm.hasUptime}
                <p class="sidebox-status__uptime">{lang('uptime', 'sidebox_status')}: <span data-sidebox-status-uptime data-uptime-seconds="{$realm.uptimeSeconds}">{$realm.uptime}</span></p>
            {/if}
            {if !$realm.online}
                <p class="sidebox-status__message">{lang('offline', 'sidebox_status')}</p>
            {elseif $realm.count === null}
                <p class="sidebox-status__message">{lang('unavailable', 'sidebox_status')}</p>
            {elseif $realm.hasCapacity}
                <p class="sidebox-status__population">{lang('players', 'sidebox_status')}: {$realm.count} / {$realm.capacity}</p>
                <progress
                    class="sidebox-status__progress"
                    max="100"
                    value="{$realm.percentage}"
                >{$realm.percentage}%</progress>
            {else}
                <p class="sidebox-status__population">{lang('players', 'sidebox_status')}: {$realm.count}</p>
            {/if}
        </section>
    {/foreach}
{/if}
{if $realmlist !== ''}
    <p class="sidebox-status__realmlist">
        {lang('realmlist', 'sidebox_status')}: <strong>{$realmlist}</strong>
    </p>
{/if}
