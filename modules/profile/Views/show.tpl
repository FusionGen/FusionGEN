<div class="account-profile">
    <article>
        <header>
            {if $account.avatarUrl}
                <img src="{$account.avatarUrl}" alt="" width="150" height="150" loading="eager" decoding="async" fetchpriority="high">
            {/if}
        </header>

        <section>
            <dl>
                <dt>{$text.nickname}</dt>
                <dd>{$account.nickname}</dd>
                <dt>{$text.account_status}</dt>
                <dd>{$account.status}</dd>
                <dt>{$text.member_since}</dt>
                <dd>{$account.memberSince}</dd>
                <dt>{$text.account_rank}</dt>
                <dd>{$account.groupNames}</dd>
                <dt>{$text.location}</dt>
                <dd>{$account.location}</dd>
            </dl>
        </section>

        <section>
            <h2>{$text.characters}</h2>
            {foreach $realms as $realm}
                <h3>{$realm.realmName}</h3>
                <div class="table-responsive">
                    <table class="nice_table">
                        <thead>
                            <tr>
                                <th>{$text.name}</th>
                                <th>{$text.race}</th>
                                <th>{$text.class}</th>
                                <th>{$text.level}</th>
                                <th>{$text.zone}</th>
                                <th>{$text.account_status}</th>
                                {if $showCharInfos}<th>{$text.money}</th>{/if}
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $realm.characters as $character}
                                <tr>
                                    <td>{if $character.url}<a class="color-c{$character.classId|default:0}" href="{$character.url}">{$character.name}</a>{else}<span class="color-c{$character.classId|default:0}">{$character.name}</span>{/if}</td>
                                    <td>{$character.race}</td>
                                    <td>{$character.class}</td>
                                    <td>{$character.level}</td>
                                    <td>{$character.zone}</td>
                                    <td>{if $character.online}{$text.online}{else}{$text.offline}{/if}</td>
                                    {if $showCharInfos}
                                        <td>
                                            {$character.money.gold} {$text.gold}
                                            {$character.money.silver} {$text.silver}
                                            {$character.money.copper} {$text.copper}
                                        </td>
                                    {/if}
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
            {/foreach}
        </section>
    </article>
</div>
