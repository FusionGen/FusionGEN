<!doctype html>
<html lang="{$locale}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csp-style-nonce" {literal}{csp-style-nonce}{/literal}>
    <title>{$title} — {$siteTitle}</title>
    {if $siteDescription}<meta name="description" content="{$siteDescription}">{/if}
    {if $siteKeywords}<meta name="keywords" content="{$siteKeywords}">{/if}
    <meta property="og:title" content="{$title}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{$homeUrl}">
    <meta property="og:description" content="{$siteDescription}">
    <meta property="og:site_name" content="{$serverName}">
    {foreach $alternateLinks as $alternateLink}
        <link rel="alternate" type="{$alternateLink.type}" title="{$alternateLink.title}" href="{$alternateLink.href}">
    {/foreach}

    {if isset($assets['images/favicon.ico'])}
        <link rel="icon" type="image/x-icon" href="{$assets['images/favicon.ico']}">
    {/if}
    {if isset($assets['vendor/Bootstrap/css/bootstrap.min.css'])}
        <link rel="stylesheet" href="{$assets['vendor/Bootstrap/css/bootstrap.min.css']}">
    {/if}
    {if isset($assets['vendor/font-awesome/css/font-awesome.min.css'])}
        <link rel="stylesheet" href="{$assets['vendor/font-awesome/css/font-awesome.min.css']}">
    {/if}
    {if isset($assets['vendor/AnimateCSS/4.1.1/animate.min.css'])}
        <link rel="stylesheet" href="{$assets['vendor/AnimateCSS/4.1.1/animate.min.css']}">
    {/if}
    {if isset($assets['vendor/OwlCarousel2/css/owl.carousel.min.css'])}
        <link rel="stylesheet" href="{$assets['vendor/OwlCarousel2/css/owl.carousel.min.css']}">
    {/if}
    {if isset($assets['vendor/OwlCarousel2/css/owl.theme.default.min.css'])}
        <link rel="stylesheet" href="{$assets['vendor/OwlCarousel2/css/owl.theme.default.min.css']}">
    {/if}
    {if isset($assets['vendor/MagnificPopup/css/magnific-popup.css'])}
        <link rel="stylesheet" href="{$assets['vendor/MagnificPopup/css/magnific-popup.css']}">
    {/if}
    {if isset($assets['vendor/SweetAlert2/sweetalert2.min.css'])}
        <link rel="stylesheet" href="{$assets['vendor/SweetAlert2/sweetalert2.min.css']}">
    {/if}
    {if isset($assets['css/core/default.css'])}
        <link rel="stylesheet" href="{$assets['css/core/default.css']}">
    {/if}
    {if isset($assets['css/core/tooltip.css'])}
        <link rel="stylesheet" href="{$assets['css/core/tooltip.css']}">
    {/if}
    {if $assetStyleUrl}<link rel="stylesheet" href="{$assetStyleUrl}">{/if}
    {foreach $styleUrls as $styleUrl}<link rel="stylesheet" href="{$styleUrl}">{/foreach}
    {if isset($assets['js/csp-style-nonce.js'])}<script src="{$assets['js/csp-style-nonce.js']}" defer></script>{/if}
    {if isset($assets['vendor/SweetAlert2/sweetalert2.min.js'])}<script src="{$assets['vendor/SweetAlert2/sweetalert2.min.js']}" defer></script>{/if}
    {if isset($assets['js/alerts.js'])}<script src="{$assets['js/alerts.js']}" defer></script>{/if}
    {foreach $scriptUrls as $scriptUrl}<script src="{$scriptUrl}" defer></script>{/foreach}
</head>
