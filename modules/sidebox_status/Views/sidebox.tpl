<section
    class="sidebox-status"
    data-sidebox-status
    data-refresh-url="{$refreshUrl}"
    data-refresh-interval="{$refreshInterval}"
    data-auto-refresh="{if $autoRefresh}1{else}0{/if}"
>
    <div data-sidebox-status-content>
        <p data-sidebox-status-loading>{$loading}</p>
    </div>
    <p data-sidebox-status-error hidden>{$unavailable}</p>
</section>
