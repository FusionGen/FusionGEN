{if !$hasRealms}
    <p class="alert alert-info">{$text.noRealms}</p>
{else}
    <div class="accordion accordion-flush" id="online-page">
        {foreach $realms as $realm}
            <section class="accordion-item mb-3">
                <h2 class="accordion-header" id="online-realm-heading-{$realm.id}">
                    <button
                        class="accordion-button text-center{if !$realm@first} collapsed{/if}"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#online-realm-{$realm.id}"
                        aria-expanded="{if $realm@first}true{else}false{/if}"
                        aria-controls="online-realm-{$realm.id}"
                    >
                        {$realm.name} ({if $realm.online}{$realm.count}{else}{$text.offline}{/if})
                    </button>
                </h2>
                <div
                    id="online-realm-{$realm.id}"
                    class="accordion-collapse collapse{if $realm@first} show{/if}"
                    aria-labelledby="online-realm-heading-{$realm.id}"
                    data-bs-parent="#online-page"
                >
                    <div class="accordion-body p-0">
                        {if $realm.online && $realm.hasPlayers}
                            <div class="table-responsive text-nowrap">
                                <table class="nice_table online-table" data-online-table>
                                    <thead>
                                        <tr>
                                            <th>
                                                <button type="button" data-sort="name">{$text.character}</button>
                                            </th>
                                            <th>{$text.race}</th>
                                            <th>{$text.class}</th>
                                            <th>
                                                <button type="button" data-sort="level">{$text.level}</button>
                                            </th>
                                            <th>
                                                <button type="button" data-sort="location">{$text.location}</button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {foreach $realm.players as $player}
                                            <tr>
                                                <td data-sort-value="{$player.name}">
                                                    <a class="color-c{$player.classId|default:0}" href="{$player.url}" title="{$text.viewProfile}">
                                                        {$player.name}
                                                    </a>
                                                </td>
                                                <td>{$player.race}</td>
                                                <td>{$player.class}</td>
                                                <td data-sort-value="{$player.level}">{$player.level}</td>
                                                <td data-sort-value="{$player.location}">{$player.location}</td>
                                            </tr>
                                        {/foreach}
                                    </tbody>
                                </table>
                            </div>
                        {elseif $realm.online}
                            <p class="text-center fw-bold my-4">{$text.noPlayers}</p>
                        {/if}
                    </div>
                </div>
            </section>
        {/foreach}
    </div>
{/if}
