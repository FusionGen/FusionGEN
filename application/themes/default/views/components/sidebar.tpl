{*
 * Default Theme Series
 * Components / Sidebar
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{if !empty($menu_side)}
    <nav class="side-navigation" aria-label="{$fgen_lang.secondary_navigation|escape:'html'}">
        {foreach from=$menu_side item=menu}
            <a {$menu.link} class="side-navigation-link{if $menu.active} is-active{/if}"
                {if $menu.active}aria-current="page"{/if}>
                {$menu.name|escape:'html'}
            </a>
        {/foreach}
    </nav>
{/if}

{if !empty($sideboxes)}
    <div class="sidebox-list">
        {foreach from=$sideboxes item=sidebox}
            <section class="sidebox{if isset($sidebox.type)} sidebox-{$sidebox.type|escape:'html'}{/if}">
                <h2 class="sidebox-title">{$sidebox.name|escape:'html'}</h2>
                <div class="sidebox-content">
                    {$sidebox.data}
                </div>
            </section>
        {/foreach}
    </div>
{/if}
