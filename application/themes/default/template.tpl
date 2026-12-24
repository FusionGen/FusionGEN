{*
 * Default Theme Series
 * Templates / Site
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{$head}

{* Sidebox visibility *}
{$moduleName = $CI->router->fetch_module()}
{$showSidebox = in_array($moduleName, $theme_config.sidebox_modules)}

{if isset($is404) && in_array('errors', $theme_config.sidebox_modules)}
    {$showSidebox = true}
{/if}

<body class="fgen-theme fgen-shell">

    {include file="{$theme_path}views/components/site-header.tpl"}

    <main id="content" class="fgen-content flex-grow-1 py-4">

        <div class="container-fluid fgen-container">

            {if $show_slider && $slider && (!isset($is404) || !$is404)}
                {include file="{$theme_path}views/components/hero.tpl"}
            {/if}


            <div class="row g-4">

                <div id="left"
                     class="{if $showSidebox}col-12 col-lg-8{else}col-12{/if} fgen-main">

                    {$page}

                </div>

                {if $showSidebox}

                    <aside id="right"
                           class="col-12 col-lg-4 fgen-sidebar">

                        {include file="{$theme_path}views/components/sidebar.tpl"}

                    </aside>

                {/if}

            </div>

        </div>

    </main>

    {include file="{$theme_path}views/components/footer.tpl"}

    {$modals}

</body>
</html>
