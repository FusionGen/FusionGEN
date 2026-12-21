{*
 * Default Theme Series
 * Components / Site Header
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<header class="fgen-header">
    <nav class="navbar navbar-expand-lg navbar-dark" aria-label="{$fgen_lang.primary_navigation|escape:'html'}">

        <div class="container-fluid fgen-container">

            {* Branding *}
            <a class="navbar-brand fgen-brand" href="{$url}" aria-label="{lang("button_home", "error")|escape:'html'} — {$serverName|escape:'html'}">

                <span class="fgen-brand-name{if $serverName == 'FusionGEN'} fgen-brand-wordmark{/if}">
                    <span class="fgen-brand-text">
                        {if $serverName == 'FusionGEN'}
                            <span class="fgen-brand-initial">F</span>usion<span class="fgen-brand-suffix">GEN</span>
                        {else}
                            {$serverName|escape:'html'}
                        {/if}
                    </span>
                </span>

                {if !empty($theme_config.custom_logo)}
                    <img class="fgen-brand-logo" src="{$fgen_theme_url|escape:'html'}{$theme_config.custom_logo|escape:'html'}" alt=""
                        aria-hidden="true">
                {/if}

            </a>

            {* Responsive navigation toggle *}
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#fgen-navbar"
                aria-controls="fgen-navbar" aria-expanded="false" aria-label="{$fgen_lang.toggle_navigation|escape:'html'}">

                <span class="navbar-toggler-icon"></span>

            </button>

            {* Shared desktop and mobile navigation *}
            <div class="collapse navbar-collapse" id="fgen-navbar">

                {include file="{$theme_path}views/components/navigation.tpl"}

                <div class="ms-lg-auto py-3 py-lg-0 d-flex align-items-center gap-3">
                    {include file="{$theme_path}views/components/appearance.tpl"}
                    {include file="{$theme_path}views/components/account.tpl"}
                </div>

            </div>

        </div>

    </nav>
</header>
