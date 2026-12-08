<main class="ucp-page">
    <div class="ucp-layout">
        <aside>
            {include file='navigation.tpl'}
        </aside>

        <section>
            <dl class="ucp-account-grid">
                <dt>{$text.username}</dt><dd>{$account.username}</dd>
                <dt>{$text.nickname}</dt>
                <dd class="ucp-account-value-action">
                    <span>{$account.nickname}</span>
                    <a href="{$account.settingsUrl}">{$text.edit}</a>
                </dd>
                <dt>{$text.email}</dt><dd>{$account.email}</dd>
                <dt>{$text.password}</dt>
                <dd class="ucp-account-value-action">
                    <span class="ucp-account-password">••••••••</span>
                    <a href="{$account.settingsUrl}">{$text.edit}</a>
                </dd>
                <dt>{$text.location}</dt><dd>{$account.location}</dd>
                <dt>{$text.accountStatus}</dt><dd>{$account.status}</dd>
                <dt>{$text.memberSince}</dt><dd>{$account.memberSince}</dd>
                <dt>{$text.expansion}</dt><dd>{$account.expansion}</dd>
                <dt>{$text.accountRank}</dt>
                <dd>
                    {foreach $account.groups as $group}
                        <span
                            class="ucp-account-group"
                            {if $group.color}data-group-color="{$group.color}"{/if}
                        >
                            {$group.name}
                        </span>
                    {foreachelse}—{/foreach}
                </dd>
                <dt>{$text.votingPoints}</dt>
                <dd>{$account.vp}</dd>
                <dt>{$text.donationPoints}</dt>
                <dd>{$account.dp}</dd>
                <dt>{$text.totalVotes}</dt><dd>{$account.totalVotes}</dd>
            </dl>

            <section class="ucp-activity" aria-labelledby="ucp-recent-activity">
                <h2 id="ucp-recent-activity">{$text.recentActivity}</h2>
                {if $activities}
                    <ul class="ucp-activity-list">
                        {foreach $activities as $activity}
                            <li>
                                <span class="ucp-activity-icon" aria-hidden="true">
                                    <i class="fa fa-{$activity.icon}"></i>
                                </span>
                                <span class="ucp-activity-title">{$activity.title}</span>
                                <span class="ucp-activity-meta">
                                    <time>{$activity.time}</time>
                                    {if $activity.ip}
                                        <span>{$text.activityIp}: {$activity.ip}</span>
                                    {/if}
                                </span>
                            </li>
                        {/foreach}
                    </ul>
                {else}
                    <p class="ucp-empty-state">{$text.noRecentActivity}</p>
                {/if}
            </section>

            {if $realms}
                <h2>{$text.characters}</h2>
                {foreach $realms as $realm}
                    <section class="ucp-realm">
                        <h3>{$realm.realmName}</h3>
                        <div class="ucp-table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th>{$text.characters}</th>
                                        <th>{$text.race}</th>
                                        <th>{$text.class}</th>
                                        <th>{$text.level}</th>
                                        <th>{$text.zone}</th>
                                        <th>{$text.money}</th>
                                        <th>{$text.accountStatus}</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $realm.characters as $character}
                                        <tr>
                                            <td>
                                                {if $character.url}
                                                    <a class="color-c{$character.classId|default:0}" href="{$character.url}">{$character.name}</a>
                                                {else}
                                                    <span class="color-c{$character.classId|default:0}">{$character.name}</span>
                                                {/if}
                                            </td>
                                            <td>{$character.race}</td>
                                            <td>{$character.class}</td>
                                            <td>{$character.level}</td>
                                            <td>{$character.zone}</td>
                                            <td>
                                                {$character.money.gold} {$text.gold}
                                                {$character.money.silver} {$text.silver}
                                                {$character.money.copper} {$text.copper}
                                            </td>
                                            <td>
                                                {if $character.online}
                                                    {$text.online}
                                                {else}
                                                    {$text.offline}
                                                {/if}
                                            </td>
                                            <td>
                                                {if $character.url}
                                                    <a href="{$character.url}">{$text.view}</a>
                                                {/if}
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                    </section>
                {/foreach}
            {/if}
        </section>
    </div>
</main>
