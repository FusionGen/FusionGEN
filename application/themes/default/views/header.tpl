{*
 * Default Theme Series
 * Templates / Document Head
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{* Preserve the cookie-gated reminder decision before modal rendering. *}
{assign var="theme_vote_reminder" value=$vote_reminder scope="global"}
{include file="{$theme_path}views/bootstrap.tpl"}

{assign var="fgen_shared_assets" value=$path}
{if $cdn_link}
    {assign var="fgen_shared_assets" value=$cdn_link|cat:"application/"}
{/if}

<!DOCTYPE html>
<html lang="{lang('abbreviation', 'main')|escape:'html'}" data-fgen-appearance="{$theme_config.appearance_default|escape:'html'}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{$title|escape:'html'}</title>
    <meta name="description" content="{$description|escape:'html'}">
    <meta name="keywords" content="{$keywords|escape:'html'}">

    <meta property="og:title" content="{$title|escape:'html'}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{$url|escape:'html'}">
    <meta property="og:description" content="{$description|escape:'html'}">
    <meta property="og:site_name" content="{$serverName|escape:'html'}">

    <link rel="icon" type="image/x-icon" href="{$image_path|escape:'html'}favicon.ico">

    {* Bootstrap *}
    <link rel="stylesheet" href="{$fgen_shared_assets|escape:'html'}assets/vendor/bootstrap/css/bootstrap.min.css">

    {* Vendor styles *}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="{$fgen_shared_assets|escape:'html'}assets/vendor/sweetalert2/css/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-1.13.11/datatables.min.css">

    {* FusionGEN core styles *}
    <link rel="stylesheet" href="{$path|escape:'html'}assets/css/default.css">
    <link rel="stylesheet" href="{$path|escape:'html'}assets/css/tooltip.css">

    {* Theme styles *}
    <link rel="stylesheet" href="{$fgen_theme_url|escape:'html'}assets/css/main.css">

    <link
        rel="stylesheet"
        id="fgen-appearance"
        data-base="{$fgen_theme_url|escape:'html'}assets/appearances/"
        data-default="{$theme_config.appearance_default|escape:'html'}"
        data-appearances="{array_keys($theme_config.appearances)|json_encode|escape:'html'}"
        {if $theme_config.appearance_default != 'neutral'
            && isset($theme_config.appearances[$theme_config.appearance_default])}
            href="{$fgen_theme_url|escape:'html'}assets/appearances/{$theme_config.appearance_default}/appearance.css"
        {/if}
    >

    {if $fgen_can_change_appearance}
        <script src="{$fgen_theme_url|escape:'html'}assets/js/appearance.js"></script>
    {/if}

    {* Module-specific styles *}
    {if $extra_css}
        {if is_array($extra_css)}
            {foreach from=$extra_css item=css}
                <link rel="stylesheet" href="{$path}{$css|escape:'html'}">
            {/foreach}
        {else}
            <link rel="stylesheet" href="{$path}{$extra_css|escape:'html'}">
        {/if}
    {/if}

    {* Core JavaScript dependencies *}
    <script src="{$fgen_shared_assets|escape:'html'}assets/vendor/jquery/jquery.min.js"></script>
    <script src="{$fgen_shared_assets|escape:'html'}assets/js/jquery.sort.js"></script>
    <script src="{$fgen_shared_assets|escape:'html'}assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="{$fgen_shared_assets|escape:'html'}assets/vendor/sweetalert2/js/sweetalert2.min.js"></script>
    <script src="https://cdn.datatables.net/v/bs5/dt-1.13.11/datatables.min.js"></script>

    {* FusionGEN JavaScript *}
    <script src="{$fgen_shared_assets|escape:'html'}assets/js/cookie.js"></script>
    <script src="{$fgen_shared_assets|escape:'html'}assets/js/ui.js"></script>
    <script src="{$fgen_shared_assets|escape:'html'}assets/js/language.js"></script>
    <script src="{$fgen_shared_assets|escape:'html'}assets/js/tooltip.js"></script>

    {if !$use_fgen_tooltip}
        <script>
            const whTooltips = { colorLinks: false, iconizeLinks: false, renameLinks: false };
        </script>
        <script src="https://wow.zamimg.com/js/tooltips.js"></script>
    {/if}

    <script>
        var Config = {
            URL: {$url|json_encode nofilter},
            image_path: {$image_path|json_encode nofilter},
            CSRF: getCookie("csrf_cookie_name"),
            language: {$activeLanguage|json_encode nofilter},
            voteReminder: {if $theme_vote_reminder}true{else}false{/if},
            UseFusionTooltip: {if $use_fgen_tooltip}true{else}false{/if}
        };

        $(function () {
            {if $client_language}
                Language.set({$client_language|json_encode nofilter});
            {/if}

            UI.initialize();
        });
    </script>

    {* Theme scripts *}
    <script defer src="{$fgen_theme_url|escape:'html'}assets/js/branding.js"></script>
    <script defer src="{$fgen_theme_url|escape:'html'}assets/js/hero.js"></script>
    <script defer src="{$fgen_theme_url|escape:'html'}assets/js/ucp-navigation.js"></script>

    {* Module-specific scripts *}
    {if $extra_js}
        {if is_array($extra_js)}
            {foreach from=$extra_js item=js}
                <script src="{$path}{$js|escape:'html'}"></script>
            {/foreach}
        {else}
            <script src="{$path}{$extra_js|escape:'html'}"></script>
        {/if}
    {/if}

    {if $analytics}
        <script async src="https://www.googletagmanager.com/gtag/js?id={$analytics|escape:'url'}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag() {
                dataLayer.push(arguments);
            }
            gtag("js", new Date());
            gtag("config", {$analytics|json_encode nofilter});
        </script>
    {/if}
    {* Theme typography: CDN-first *}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
</head>
