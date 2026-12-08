{if !$hasRealms}
    <p>{$text.noRealms}</p>
{else}
    <div
        class="sidebox-toppvp__realms"
        data-sidebox-toppvp
        data-toppvp-kills="{$text.kills}"
    >
        {foreach $realms as $realm}
            <section
                class="sidebox-toppvp__realm"
                data-toppvp-realm
                data-toppvp-url="{$realm.url}"
                {if !$realm@first}hidden{/if}
            >
                <h3 class="sidebox-toppvp__realm-name">{$realm.name}</h3>
                <p class="sidebox-toppvp__loading" data-toppvp-loading>{$text.loading}</p>
                <ol class="sidebox-toppvp__players" data-toppvp-players hidden></ol>
                <p class="sidebox-toppvp__empty" data-toppvp-empty hidden>{$text.noStats}</p>
                <p class="sidebox-toppvp__error" data-toppvp-error hidden>{$text.unavailable}</p>
            </section>
        {/foreach}
        {if $hasMultipleRealms}
            <div class="sidebox-toppvp__navigation">
                <button type="button" data-toppvp-previous aria-label="{$text.previous}">‹</button>
                <span data-toppvp-position>1 / {$realmCount}</span>
                <button type="button" data-toppvp-next aria-label="{$text.next}">›</button>
            </div>
        {/if}
    </div>
{/if}
