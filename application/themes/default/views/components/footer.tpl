{*
 * Default Theme Series
 * Components / Footer
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<footer class="site-footer">
    <div class="site-container">

        {if !empty($menu_bottom)}
            <nav class="footer-navigation" aria-label="{$fgen_lang.footer_navigation|escape:'html'}">
                <ul class="footer-navigation-list">
                    {foreach from=$menu_bottom item=menu}
                        <li>
                            <a {$menu.link} class="footer-navigation-link{if $menu.active} is-active{/if}">
                                {$menu.name|escape:'html'}
                            </a>
                        </li>
                    {/foreach}
                </ul>
            </nav>
        {/if}

        <div class="footer-divider" aria-hidden="true"></div>

        <p class="footer-disclaimer">
        {$fgen_lang.footer_disclaimer|escape:'html'}
    </p>

        <p class="footer-copyright">
            &copy; {date("Y")} {$serverName|escape:'html'}.
            {$fgen_lang.rights_reserved|escape:'html'}
        </p>

    </div>
</footer>
