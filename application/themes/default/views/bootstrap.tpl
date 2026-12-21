{*
 * Default Theme Series
 * Templates / Bootstrap
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{include file="{$theme_path}views/language.tpl"}

{$config_path = $APPPATH|cat:$CI->template->theme_path|cat:"config/"}

{assign var="theme_config" value=_Modules::load_file('theme', $config_path, 'config') scope="global"}

{assign var="fgen_theme_url" value=$image_path|regex_replace:'~assets/images/$~':'' scope="global"}

{assign var="fgen_can_change_appearance" value=false scope="global"}

{if $theme_config.appearance_access == 'public'}
    {assign var="fgen_can_change_appearance" value=true scope="global"}
{elseif $theme_config.appearance_access == 'staff' && $CI->user->isOnline()}
    {if hasPermission("view", "admin") || hasPermission("view", "mod")}
        {assign var="fgen_can_change_appearance" value=true scope="global"}
    {/if}
{/if}
