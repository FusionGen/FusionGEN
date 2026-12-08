<div
    class="analytics-consent{if ! $analytics.showPrompt} is-hidden{/if}"
    data-analytics-consent
    data-measurement-id="{$analytics.measurementId}"
    data-cookie-name="{$analytics.cookieName}"
    data-consent="{$analytics.consent}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="analytics-consent-title"
>
    <div class="analytics-consent__panel">
        <h2 id="analytics-consent-title">{$text.analyticsConsentTitle}</h2>
        <p>{$text.analyticsConsentMessage}</p>
        <div class="analytics-consent__actions">
            <button type="button" data-analytics-decline>{$text.analyticsDecline}</button>
            <button type="button" data-analytics-accept>{$text.analyticsAccept}</button>
        </div>
    </div>
</div>
