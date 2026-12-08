<div class="donate-panel">
    <header class="donate-panel__header">
        <p>{$text.intro}</p>
    </header>

    {if $status == 'success'}
        <div class="donate-notice donate-notice--success" role="status">{$text.success}</div>
    {elseif $status == 'pending'}
        <div class="donate-notice" role="status">{$text.pending}</div>
    {elseif $status == 'cancelled'}
        <div class="donate-notice" role="status">{$text.cancelled}</div>
    {elseif $status == 'error'}
        <div class="donate-notice donate-notice--error" role="alert">{$errorMessage}</div>
    {/if}

    {if $hasMethods}
        <div class="donate-methods">
            {foreach $methods as $method}
                <section class="donate-method{if $method.selected} donate-method--selected{/if}">
                    <h2>{$method.name}</h2>
                    <div class="donate-packages">
                        {foreach $method.packages as $package}
                            <form class="donate-package js-donate-checkout" method="post" action="{$checkoutUrl}">
                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <input type="hidden" name="gateway" value="{$method.slug}">
                                <input type="hidden" name="package" value="{$package.id}">
                                <strong class="donate-package__points">{$package.points} {$text.points}</strong>
                                <span class="donate-package__price">{$method.currencySign}{$package.price} {$method.currency}</span>
                                <button
                                    type="submit"
                                    class="donate-package__button"
                                    data-processing="{$method.processingText}"
                                >{$method.payText}</button>
                                <span class="donate-package__error" role="alert" hidden>{$text.checkoutFailed}</span>
                            </form>
                        {/foreach}
                    </div>
                </section>
            {/foreach}
        </div>
    {else}
        <div class="donate-notice" role="status">{$text.noMethods}</div>
    {/if}
</div>
