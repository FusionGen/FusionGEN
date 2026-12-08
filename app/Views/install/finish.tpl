{include file='install/header.tpl'}

<section class="installer-section installer-section-narrow text-center">
    <div class="installer-finish-mark{if $ready} is-ready{/if}" aria-hidden="true">{if $ready}✓{else}…{/if}</div>
    <div class="installer-section-heading align-items-center">
        <span class="installer-kicker">{lang('stepFinish', 'installer')}</span>
        <h1>{lang('finishHeading', 'installer')}</h1>
        <p>{$message}</p>
    </div>

    {include file='install/_errors.tpl'}

    <div class="installer-security-note text-start mb-4">
        <span aria-hidden="true">◆</span>
        <span>{lang('finishSecurity', 'installer')}</span>
    </div>

    {if $ready}
        <form action="{$finishUrl}" method="post" data-installer-form>
            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
            <input type="hidden" name="confirm" value="finish">
            <div class="installer-actions justify-content-center">
                <button class="btn btn-success btn-lg" type="submit">
                    <span data-button-label>{lang('activateLock', 'installer')}</span>
                    <span class="spinner-border spinner-border-sm d-none" data-button-spinner aria-hidden="true"></span>
                </button>
            </div>
        </form>
    {/if}
</section>

{include file='install/_footer.tpl'}
