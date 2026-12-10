{include file='parts/head.tpl'}

<body
    class="gb ltr is-homepage is-compact is-fullwidth has-padding{if $hasSlider} has-slider{/if}"
    data-mail-queue-url="{$mailQueueUrl}"
    data-background-error="{$text.backgroundRequestFailed}"
    data-csrf-name="{$csrfName}"
    data-csrf-hash="{$csrfHash}"
>
    {include file='parts/topbar.tpl'}
    {include file='parts/header.tpl'}

    {if $hasSlider}
        {include file='parts/slider.tpl'}
    {/if}

    <section class="section section-content" content>
        <div class="container">
            <div class="row">
                <div
                    id="left"
                    class="col-sm-12{if $hasSideboxes} col-lg-8{/if}"
                    data-mainbar
                >
                    <div id="content_ajax">
                        <section class="section section-pageheader visible">
                            <div class="container">
                                <div class="row align-items-center">
                                    <div class="{if $breadcrumbs}col-md-12 col-lg-7{else}col-12{/if}">
                                        <h1
                                            id="page-title"
                                            class="pageheader-title text-ellipsis"
                                            title="{$title}"
                                        >{$title}</h1>
                                    </div>
                                    {if $breadcrumbs}
                                        <div class="col-md-12 col-lg-5">
                                            {include file='parts/breadcrumbs.tpl'}
                                        </div>
                                    {/if}
                                </div>
                            </div>
                        </section>

                        <div
                            id="page-{$moduleSlug}"
                            class="pagebody page page-{$moduleSlug}"
                            data-module="{$moduleSlug}"
                            role="region"
                            aria-labelledby="page-title"
                        >
                            {page_content item=$page}
                        </div>
                    </div>
                </div>

                {if $hasSideboxes}
                    <div id="right" class="col-sm-12 col-lg-4" data-sidebar>
                        {if $menuSide}
                            <nav class="navbar navbar-side" aria-label="{$text.sideboxes}">
                                <ul class="navbar-nav">
                                    {foreach $menuSide as $menu}
                                        <li class="nav-item">
                                            <a
                                                href="{$menu.url}"
                                                class="nav-link{if $menu.active} nav-active{/if}"
                                                title="{$menu.name}"
                                            >
                                                {if $menu.iconClass}
                                                    <i class="{$menu.iconClass} navigation-icon" aria-hidden="true"></i>
                                                {else}
                                                    <i class="arrow" aria-hidden="true"></i>
                                                {/if}
                                                <span>{$menu.name}</span>
                                            </a>
                                        </li>
                                    {/foreach}
                                </ul>
                            </nav>
                        {/if}

                        {include file='parts/sideboxes.tpl'}
                    </div>
                {/if}
            </div>
        </div>
    </section>

    {if $voteReminder.show}
        {include file='parts/vote_reminder.tpl'}
    {/if}

    {if $analytics.configured}
        {include file='parts/analytics_consent.tpl'}
    {/if}

    {include file='parts/footer.tpl'}
    {include file='parts/scripts.tpl'}
</body>
</html>
