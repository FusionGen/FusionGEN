{*
 * Default Theme Series
 * Templates / Language
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{if !isset($fgen_lang)}
    {$locale = $CI->language->getLanguage()}

    {if $locale != 'english' && $locale != 'french' && $locale != 'romanian' && $locale != 'spanish'}
        {$locale = 'english'}
    {/if}

    {$language_path = $APPPATH|cat:$CI->template->theme_path|cat:"language/"}
    {assign var="fgen_lang" value=_Modules::load_file($locale, $language_path, 'lang') scope="global"}
{/if}
