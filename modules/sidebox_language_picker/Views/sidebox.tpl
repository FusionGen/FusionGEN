<section class="sidebox-language-picker">
    <form action="{$action}" method="post" data-sidebox-language-picker>
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="return_to" value="{$returnTo}">
        {foreach $languages as $language}
            <button
                type="submit"
                name="locale"
                value="{$language.code}"
                class="sidebox-language-picker__option{if $language.current} sidebox-language-picker__option--current{/if}"
            >{$language.name}</button>
        {/foreach}
    </form>
</section>
