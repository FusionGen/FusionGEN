{if !$hasRealms}
    <p class="alert alert-info">{$text.noRealms}</p>
{else}
    <div class="accordion accordion-flush" id="online-page">
        {foreach $realms as $realm}
            <div
                data-online-realm
                data-content-url="{$realm.contentUrl}"
                data-load-failed="{$text.loadFailed}"
                aria-live="polite"
            >
                <section class="accordion-item mb-3">
                    <h2 class="accordion-header">
                        <span class="accordion-button text-center{if !$realm@first} collapsed{/if}">
                            {$realm.name} ({$text.loading})
                        </span>
                    </h2>
                </section>
            </div>
        {/foreach}
    </div>
{/if}
