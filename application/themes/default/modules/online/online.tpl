{*
 * Default Theme Series
 * Modules / Online Players
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<div class="accordion accordion-flush" id="online_page">
    {foreach from=$realms item=realm}
        <div class="accordion-item mb-3">
            <h2 class="accordion-header" id="online-heading-{$realm->getId()}">
                {if $realm->isOnline()}
                    <button
                        class="accordion-button text-center{if count($realms) != 1} collapsed{/if}"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#realm-{$realm->getId()}"
                        aria-expanded="{if count($realms) == 1}true{else}false{/if}"
                        aria-controls="realm-{$realm->getId()}">
                        {$realm->getName()|escape:'html'} ({$realm->getOnline()})
                    </button>
                {else}
                    <span class="d-block text-center p-3 text-fgen-muted">
                        {$realm->getName()|escape:'html'} ({lang("offline", "online")})
                    </span>
                {/if}
            </h2>

            {if $realm->isOnline()}
                <div
                    id="realm-{$realm->getId()}"
                    class="accordion-collapse collapse{if count($realms) == 1} show{/if}"
                    aria-labelledby="online-heading-{$realm->getId()}"
                    data-bs-parent="#online_page">

                    <div class="accordion-body p-0" id="online_realm_{$realm->getId()}">
                        {if $realm->getOnline() > 0}
                            <div class="table-responsive text-nowrap">
                                <table class="nice_table">
                                    <thead>
                                        <tr>
                                            <th><a href="javascript:void(0)" onClick="Sort.name({$realm->getId()})">{lang("character", "online")}</a></th>
                                            <th>{lang("race", "online")}</th>
                                            <th>{lang("class", "online")}</th>
                                            <th><a href="javascript:void(0)" onClick="Sort.level({$realm->getId()})">{lang("level", "online")}</a></th>
                                            <th><a href="javascript:void(0)" onClick="Sort.location({$realm->getId()})">{lang("location", "online")}</a></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {foreach from=$realm->getCharacters()->getOnlinePlayers() item=character}
                                            <tr>
                                                <td><a class="color-c{$character.class}" data-tip="{lang("view_profile", "online")}" href="{$url}character/{$realm->getId()}/{$character.guid}">{$character.name|escape:'html'}</a></td>
                                                <td><img src="{$image_path|regex_replace:'~application/themes/[^/]+/assets/images/$~':''|escape:'html'}application/assets/images/stats/{$character.race}-{$character.gender}.gif" class="pe-none user-select-none" alt="{$realmsObj->getRace($character.race)|escape:'html'}"></td>
                                                <td><img src="{$image_path|regex_replace:'~application/themes/[^/]+/assets/images/$~':''|escape:'html'}application/assets/images/stats/{$character.class}.gif" class="pe-none user-select-none" alt="{$realmsObj->getClass($character.class)|escape:'html'}"></td>
                                                <td>{$character.level}</td>
                                                <td>{$realmsObj->getZone($character.zone)}</td>
                                            </tr>
                                        {/foreach}
                                    </tbody>
                                </table>
                            </div>
                        {else}
                            <div class="text-center fw-bold my-4">
                                {lang("no_players", "online")}
                            </div>
                        {/if}
                    </div>
                </div>
            {/if}
        </div>
    {/foreach}
</div>
