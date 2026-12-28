<!doctype html>
<html class="fixed dark" data-bs-theme="dark" lang="{$locale}" data-swal2-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    {if $styleNonceEnabled}
        <meta name="csp-style-nonce" {literal}{csp-style-nonce}{/literal}>
    {/if}
    <title>{$title} · {$siteTitle}</title>
    {if $faviconUrl !== ''}
        <link rel="icon" type="image/png" href="{$faviconUrl}">
    {/if}
    {foreach $styleUrls as $styleUrl}
        <link rel="stylesheet" href="{$styleUrl}">
    {/foreach}
</head>
<body
    class="fg-admin"
    data-action-confirm-title="{$text.actionConfirmTitle}"
    data-action-confirm-text="{$text.actionConfirmText}"
    data-action-confirm-button="{$text.actionConfirmButton}"
    data-action-cancel-button="{$text.cancel}"
    data-action-succeeded="{$text.actionSucceeded}"
    data-action-failed="{$text.actionFailed}"
    data-account-table-error="{$text.accountTableLoadFailed}"
    data-mail-queue-url="{$mailQueueUrl}"
    data-mail-queue-error="{$text.mailQueueRunFailed}"
    data-mail-queue-admin-url="{$mailQueueAdminUrl|default:''}"
    data-mail-queue-link-label="{$text.mailQueue|default:''}"
    data-fusion-editor-base-url="{$fusionEditorBaseUrl}"
    data-fusion-editor-version="{$fusionEditorVersion}"
    data-csrf-name="{$csrfName}"
    data-csrf-hash="{$csrfHash}"
>
    <a class="admin-skip-link" href="#admin-content">{$title}</a>
    <section class="body admin-shell">
        <header class="header admin-topbar">
            <div class="logo-container admin-brand">
                <a href="{$dashboardUrl}" class="logo" aria-label="{$serverName}">
                    {if $logoUrl !== ''}
                        <img src="{$logoUrl}" alt="" width="35" height="35">
                    {/if}
                    <span class="admin-brand-name" title="{$serverName}">{$serverName}</span>
                </a>
                <button
                    class="admin-menu-toggle toggle-sidebar-left d-md-none"
                    type="button"
                    aria-controls="sidebar-left"
                    aria-expanded="false"
                    aria-label="{$text.openNavigation}"
                    data-open-label="{$text.openNavigation}"
                    data-close-label="{$text.closeNavigation}"
                >
                    <i class="bx bx-menu" aria-hidden="true"></i>
                </button>
            </div>

            <div class="header-right admin-account">
                <label class="acp-find">
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input type="search" autocomplete="off" placeholder="{$text.search}" aria-label="{$text.search}" aria-controls="menu">
                    <kbd>Ctrl K</kbd>
                </label>
                <a class="admin-site-link" href="{$homeUrl}" title="{$text.viewWebsite}">
                    <i class="bx bx-world" aria-hidden="true"></i>
                    <span class="sr-only">{$text.viewWebsite}</span>
                </a>
                <span class="separator"></span>

                <div class="userbox" id="userbox">
                    <button
                        class="admin-userbox-toggle"
                        type="button"
                        aria-controls="admin-user-menu"
                        aria-expanded="false"
                        data-admin-account-toggle
                    >
                        <span class="profile-picture admin-profile-picture" aria-hidden="true">
                            <i class="bx bx-user"></i>
                        </span>
                        <span class="profile-info">
                            <span class="name">{$accountName}</span>
                            <span class="admin-account-position">{$text.administration}</span>
                        </span>
                        <i class="bx bx-chevron-down custom-caret" aria-hidden="true"></i>
                    </button>

                    <div class="dropdown-menu admin-user-menu" id="admin-user-menu" hidden>
                        <ul class="list-unstyled mb-2">
                            <li>
                                <a href="{$homeUrl}">
                                    <i class="bx bx-world" aria-hidden="true"></i>
                                    {$text.viewWebsite}
                                </a>
                            </li>
                            <li>
                                <form action="{$logoutUrl}" method="post">
                                    <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                    <button class="admin-user-menu-action" type="submit">
                                        <i class="bx bx-power-off" aria-hidden="true"></i>
                                        {$text.logout}
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </header>

        <div class="inner-wrapper">
            <aside class="sidebar-left admin-sidebar" id="sidebar-left">
                <div class="sidebar-header">
                    <div class="sidebar-title">{$text.navigation}</div>
                    <button
                        class="sidebar-toggle admin-sidebar-collapse d-none d-md-block"
                        type="button"
                        aria-controls="sidebar-left"
                        aria-expanded="true"
                        data-open-label="{$text.openNavigation}"
                        data-close-label="{$text.closeNavigation}"
                    >
                        <i class="bx bx-chevron-left" aria-hidden="true"></i>
                        <span class="sr-only">{$text.closeNavigation}</span>
                    </button>
                </div>

                <div class="nano">
                    <div class="nano-content">
                        <nav class="nav-main" id="menu" aria-label="{$text.navigation}">
                            <ul class="nav nav-main">
                                {foreach $navigation as $section}
                                    {if $section.direct}
                                        <li class="{if $section.active}nav-active {/if}admin-nav-direct">
                                            <a
                                                href="{$section.links[0].url}"
                                                aria-label="{$section.label}"
                                                class="nav-link"
                                                {if $section.active}aria-current="page"{/if}
                                            >
                                                <i class="bx {$section.iconClass} admin-nav-icon" aria-hidden="true"></i>
                                                <span>{$section.label}</span>
                                            </a>
                                        </li>
                                    {else}
                                        <li class="nav-parent {if $section.active}nav-expanded nav-active{/if} admin-nav-section">
                                            <a
                                                class="nav-link admin-nav-heading"
                                                aria-label="{$section.label}"
                                                href="#{$section.id}"
                                                aria-controls="{$section.id}"
                                                aria-expanded="{if $section.active}true{else}false{/if}"
                                                data-admin-nav-toggle
                                            >
                                                <i class="bx {$section.iconClass} admin-nav-icon" aria-hidden="true"></i>
                                                <span>{$section.label}</span>
                                            </a>
                                            <ul
                                                class="nav nav-children admin-section"
                                                id="{$section.id}"
                                                {if !$section.active}hidden{/if}
                                            >
                                                {foreach $section.links as $link}
                                                    <li{if $link.active} class="nav-active"{/if}>
                                                        <a
                                                            href="{$link.url}"
                                                            class="nav-link"
                                                            {if $link.active}aria-current="page"{/if}
                                                        >
                                                            {$link.label}
                                                        </a>
                                                    </li>
                                                {/foreach}
                                            </ul>
                                        </li>
                                    {/if}
                                {/foreach}
                            </ul>
                            <p class="text-muted text-center my-3" data-nav-empty hidden role="status">{$text.search}: 0</p>
                        </nav>
                    </div>
                </div>
            </aside>

            <section class="content-body admin-workspace" role="main">
                <header class="page-header">
                    <h2>{$title}</h2>
                    <div class="right-wrapper text-end">
                        <ol class="breadcrumbs">
                            <li>
                                <a href="{$dashboardUrl}" title="{$text.administration}">
                                    <i class="bx bx-home-alt" aria-hidden="true"></i>
                                    <span class="sr-only">{$text.administration}</span>
                                </a>
                            </li>
                            <li><span>{$title}</span></li>
                        </ol>
                    </div>
                </header>

                <main class="admin-content" id="admin-content" tabindex="-1">
                    {page_content item=$page}
                </main>
            </section>
        </div>
    </section>

    {foreach $scriptUrls as $scriptUrl}
        <script src="{$scriptUrl}" defer></script>
    {/foreach}
</body>
</html>
