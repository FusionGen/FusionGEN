<section class="widget-discord" aria-label="{$text.widgetTitle}">
    {if !$configured}
        <p class="widget-discord__empty">{$text.notConfigured}</p>
    {elseif $fullWidget}
        <iframe
            class="widget-discord__frame"
            src="{$widgetUrl}"
            title="{$text.widgetTitle}"
            width="350"
            height="500"
            loading="lazy"
            referrerpolicy="no-referrer"
            sandbox="allow-popups allow-popups-to-escape-sandbox allow-same-origin allow-scripts"
        ></iframe>
    {elseif $hasInvite}
        <a
            class="widget-discord__invite"
            href="{$inviteLink}"
            aria-label="{$text.widgetAlt}"
            target="_blank"
            rel="noopener noreferrer external"
        >
            <img
                class="widget-discord__banner"
                src="{$widgetUrl}"
                alt="{$text.widgetAlt}"
                width="320"
                height="120"
                loading="lazy"
                decoding="async"
                referrerpolicy="no-referrer"
            >
        </a>
    {else}
        <img
            class="widget-discord__banner"
            src="{$widgetUrl}"
            alt="{$text.widgetAlt}"
            width="320"
            height="120"
            loading="lazy"
            decoding="async"
            referrerpolicy="no-referrer"
        >
    {/if}
</section>
