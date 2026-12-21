{*
 * Default Theme Series
 * Components / Navigation
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0 gap-lg-2">

    {foreach from=$menu_top item=menu}

        {if $menu.dropdown_id != 0}
            {continue}
        {/if}

        {if $menu.lrd == "D"}

            <li class="nav-item dropdown">

                <button
                    class="nav-link dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">

                    {$menu.name|escape:'html'}

                </button>

                <ul class="dropdown-menu">

                    {foreach from=$menu_top item=child}

                        {if $child.dropdown_id == $menu.id}

                            <li>
                                <a {$child.link}
                                   class="dropdown-item{if $child.active} active{/if}"
                                   {if $child.active}aria-current="page"{/if}>

                                    {$child.name|escape:'html'}

                                </a>
                            </li>

                        {/if}

                    {/foreach}

                </ul>

            </li>

        {else}

            <li class="nav-item">

                <a {$menu.link}
                   class="nav-link{if $menu.active} active{/if}"
                   {if $menu.active}aria-current="page"{/if}>

                    {$menu.name|escape:'html'}

                </a>

            </li>

        {/if}

    {/foreach}

</ul>
