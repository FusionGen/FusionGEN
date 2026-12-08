<div class="guild-profile">
    <article>
        <header>
            <dl class="guild-summary">
                <div><dt>{$text.realm}</dt><dd>{$guild.realmName}</dd></div>
                <div><dt>{$text.members}</dt><dd>{$guild.memberCount}</dd></div>
                {if $guild.leaderName}<div><dt>{$text.leader}</dt><dd>{$guild.leaderName}</dd></div>{/if}
                {if $guild.createdAt}<div><dt>{$text.founded}</dt><dd>{$guild.createdAt}</dd></div>{/if}
                {if $guild.level !== null}<div><dt>{$text.guildLevel}</dt><dd>{$guild.level}</dd></div>{/if}
                {if $guild.experience !== null}<div><dt>{$text.experience}</dt><dd>{$guild.experience}</dd></div>{/if}
            </dl>
        </header>

        <section>
            <h2>{$text.motd}</h2>
            {if $guild.motd}
                <p class="guild-motd">{$guild.motd}</p>
            {else}
                <p>{$text.no_motd}</p>
            {/if}
        </section>

        {if $guild.info}
            <section>
                <h2>{$text.information}</h2>
                <p class="guild-info">{$guild.info}</p>
            </section>
        {/if}

        <section>
            <h2>{$text.members}</h2>
            <div class="table-responsive">
                <table class="nice_table">
                    <thead>
                        <tr>
                            <th>{$text.members}</th>
                            <th>{$text.race}</th>
                            <th>{$text.class}</th>
                            <th>{$text.faction}</th>
                            <th>{$text.level}</th>
                            <th>{$text.zone}</th>
                            <th>{$text.rank}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $members as $member}
                            <tr>
                                <td>
                                    {if $member.url}<a class="color-c{$member.classId|default:0}" href="{$member.url}">{$member.name}</a>{else}<span class="color-c{$member.classId|default:0}">{$member.name}</span>{/if}
                                    {if $member.isLeader} ({$text.leader}){/if}
                                </td>
                                <td>{$member.race}</td>
                                <td>{$member.class}</td>
                                <td>{$member.faction}</td>
                                <td>{$member.level}</td>
                                <td>{$member.zone}</td>
                                <td>{if $member.isLeader}{$text.leader}{else}{$member.rank}{/if}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </section>
    </article>
</div>
