<header class="header">
    <div class="container">
        <div class="row">
            <div class="col-sm-12">
                <nav class="navbar navbar-expand-xl" aria-label="{$text.home}">
                    <a href="{$homeUrl}" class="navbar-brand" title="{$serverName}">
                        <span data-gradient></span>
                        <span data-glows>{$serverName}</span>
                    </a>
                    <button
                        class="navbar-toggler"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#theme-navigation"
                        aria-controls="theme-navigation"
                        aria-expanded="false"
                        aria-label="{$text.home}"
                    >
                        <span data-line data-line-t></span>
                        <span data-line data-line-m></span>
                        <span data-line data-line-b></span>
                    </button>
                    <div id="theme-navigation" class="navbar-collapse collapse">
                        <ul class="navbar-nav ms-auto">
                            {foreach $menuTop as $menu}
                                {if $menu.dropdown && $menu.children}
                                    <li class="nav-item dropdown text-center">
                                        <a
                                            href="#"
                                            class="nav-link dropdown-toggle{if $menu.active} nav-active{/if}"
                                            title="{$menu.name}"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                        >
                                            {if $menu.iconClass}<i class="{$menu.iconClass} navigation-icon" aria-hidden="true"></i>{/if}
                                            <span>{$menu.name}</span>
                                        </a>
                                        <ul class="dropdown-menu">
                                            {foreach $menu.children as $child}
                                                <li>
                                                    <a
                                                        href="{$child.url}"
                                                        class="dropdown-item{if $child.active} nav-active{/if}"
                                                        title="{$child.name}"
                                                    >
                                                        {if $child.iconClass}<i class="{$child.iconClass} navigation-icon" aria-hidden="true"></i>{/if}
                                                        <span>{$child.name}</span>
                                                    </a>
                                                </li>
                                            {/foreach}
                                        </ul>
                                    </li>
                                {else}
                                    <li class="nav-item text-center">
                                        <a
                                            href="{$menu.url}"
                                            class="nav-link{if $menu.active} nav-active{/if}"
                                            title="{$menu.name}"
                                        >
                                            {if $menu.iconClass}<i class="{$menu.iconClass} navigation-icon" aria-hidden="true"></i>{/if}
                                            <span>{$menu.name}</span>
                                        </a>
                                    </li>
                                {/if}
                            {/foreach}
                            <li class="nav-item text-center">
                                <a href="{$localeUrl}" class="nav-link" title="{$text.language}">{$text.language}</a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>
