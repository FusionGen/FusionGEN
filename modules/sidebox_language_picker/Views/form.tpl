<div class="language-picker-page" data-locale="{$locale}">
    {if $hasErrors}
        <div role="alert">
            {foreach $errors as $error}<p>{$error}</p>{/foreach}
        </div>
    {/if}
    <form action="{$action}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="return_to" value="{$returnTo}">
        {foreach $languages as $language}
            <label>
                <input
                    type="radio"
                    name="locale"
                    value="{$language.code}"
                    {if $language.code == $locale}checked{/if}
                >
                {$language.name}
            </label>
        {/foreach}
        <button type="submit">{lang('save', 'sidebox_language_picker')}</button>
    </form>
</div>
