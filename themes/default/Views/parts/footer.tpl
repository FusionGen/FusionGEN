<footer class="footer">
    <div class="container-fluid">
        <div class="row row-1">
            <div class="col-sm-12">
                {if $menuBottom}
                    <nav class="navbar navbar-bottom" aria-label="{$text.home}">
                        <ul class="navbar-nav">
                            {foreach $menuBottom as $menu}
                                <li class="nav-item">
                                    <a
                                        href="{$menu.url}"
                                        class="nav-link{if $menu.active} nav-active{/if}"
                                        title="{$menu.name}"
                                    >
                                        {if $menu.iconClass}<i class="{$menu.iconClass} navigation-icon" aria-hidden="true"></i>{/if}
                                        <span>{$menu.name}</span>
                                    </a>
                                </li>
                            {/foreach}
                        </ul>
                    </nav>
                {/if}
                <div data-line><div data-line-glow></div></div>
            </div>
        </div>
        <div class="row row-2">
            <div class="col-sm-12"><p class="footer-text">{$text.footerLegal}</p></div>
        </div>
        <div class="row row-3">
            <div class="col-sm-12">
                <div class="footer-copyright">
                    {$text.copyright} © <strong>{$serverName}</strong>
                    {if $analytics.configured}
                        <button type="button" class="analytics-preferences" data-analytics-preferences>
                            {$text.analyticsPreferences}
                        </button>
                    {/if}
                </div>
            </div>
        </div>
    </div>
</footer>
