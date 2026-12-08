<section
    class="sidebox-online-players-extended"
    data-sidebox-online-players-extended
    data-refresh-url="{$refreshUrl}"
    data-refresh-interval="{$refreshInterval}"
    data-auto-refresh="{if $autoRefresh}1{else}0{/if}"
    data-bar-height="{$barHeight}"
>
    <div data-sidebox-online-players-extended-content>
        <p data-sidebox-online-players-extended-loading>{$loading}</p>
    </div>
    <p data-sidebox-online-players-extended-error hidden>{$unavailable}</p>
</section>
