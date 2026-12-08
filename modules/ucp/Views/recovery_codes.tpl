<main class="ucp-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section class="ucp-recovery-codes">
            <h2>{$text.recoveryCodesHeading}</h2>
            <p role="status">{$message}</p>
            <p>{$text.recoveryCodesDescription}</p>
            <p class="ucp-recovery-warning" role="alert">{$text.recoveryCodesOneTimeWarning}</p>
            <ul id="ucp-recovery-code-list" class="ucp-recovery-code-list">
                {foreach $codes as $code}
                    <li><code>{$code}</code></li>
                {/foreach}
            </ul>
            <p class="ucp-recovery-actions">
                <button
                    type="button"
                    data-copy-recovery-codes
                    data-copied="{$text.recoveryCodesCopied}"
                >{$text.copyRecoveryCodes}</button>
                <button type="button" data-print-recovery-codes>{$text.printRecoveryCodes}</button>
                <a href="{$securityUrl}">{$text.backToSecurity}</a>
            </p>
        </section>
    </div>
</main>
