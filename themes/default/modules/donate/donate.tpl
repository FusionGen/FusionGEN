<section class="module-donate">
    <header class="news-header">
        <p>{$text.intro}</p>
    </header>

    {if $status == 'success'}
        <div class="alert alert-success" role="status">{$text.success}</div>
    {elseif $status == 'cancelled'}
        <div class="alert alert-info" role="status">{$text.cancelled}</div>
    {elseif $status == 'error'}
        <div class="alert alert-danger" role="alert">{$errorMessage}</div>
    {/if}

    {if $hasMethods}
        <ul class="nav nav-tabs border-secondary" role="tablist">
            {foreach $methods as $method}
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link{if $method.selected} active{/if}"
                        id="gateway-{$method.slug}-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#gateway-{$method.slug}"
                        type="button"
                        role="tab"
                        aria-controls="gateway-{$method.slug}"
                        aria-selected="{if $method.selected}true{else}false{/if}"
                    >{$method.name}</button>
                </li>
            {/foreach}
        </ul>

        <div class="tab-content">
            {foreach $methods as $method}
                <div
                    class="tab-pane{if $method.selected} active{/if}"
                    id="gateway-{$method.slug}"
                    role="tabpanel"
                    aria-labelledby="gateway-{$method.slug}-tab"
                >
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 my-3 text-center justify-content-center">
                        {foreach $method.packages as $package}
                            <form
                                class="col donate-package js-donate-checkout"
                                method="post"
                                action="{$checkoutUrl}"
                            >
                                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                <input type="hidden" name="gateway" value="{$method.slug}">
                                <input type="hidden" name="package" value="{$package.id}">
                                <div class="card mb-4 rounded-3 shadow-sm">
                                    <div class="card-header py-3">
                                        <h2 class="my-0 fw-normal">
                                            {$method.currencySign}{$package.price} {$method.currency}
                                        </h2>
                                    </div>
                                    <div class="card-body">
                                        <strong class="card-title pricing-card-title donate-package__points">
                                            {$package.points}
                                        </strong>
                                        <p>{$text.points}</p>
                                        <button
                                            type="submit"
                                            class="w-100 nice_button rounded donate-package__button"
                                            data-processing="{$method.processingText}"
                                        >{$method.payText}</button>
                                        <span class="donate-package__error" role="alert" hidden>
                                            {$text.checkoutFailed}
                                        </span>
                                    </div>
                                </div>
                            </form>
                        {/foreach}
                    </div>
                </div>
            {/foreach}
        </div>
    {else}
        <div class="text-center fw-bold py-5" role="status">{$text.noMethods}</div>
    {/if}
</section>
