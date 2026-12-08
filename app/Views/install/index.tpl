{include file='install/header.tpl'}

<section class="installer-section">
    <div class="installer-section-heading">
        <span class="installer-kicker">{lang('stepChecks', 'installer')}</span>
        <h1>{lang('installHeading', 'installer')}</h1>
        <p>{lang('serverChecksIntro', 'installer')}</p>
    </div>

    <div class="installer-summary{if $ready} is-success{else} is-warning{/if}">
        <span class="installer-summary-icon" aria-hidden="true">{if $ready}✓{else}!{/if}</span>
        <div>
            <strong>{$checksSummary}</strong>
            <span>{if $ready}{lang('passed', 'installer')}{else}{lang('resolveChecks', 'installer')}{/if}</span>
        </div>
    </div>

    <div class="row g-3 installer-check-grid">
        {foreach $checks as $name => $passed}
            <div class="col-md-6">
                <div class="installer-check{if $passed} is-success{else} is-failed{/if}">
                    <span class="installer-check-icon" aria-hidden="true">{if $passed}✓{else}×{/if}</span>
                    <span>{$name}</span>
                    <span class="visually-hidden">{if $passed}{lang('passed', 'installer')}{else}{lang('missing', 'installer')}{/if}</span>
                </div>
            </div>
        {/foreach}
    </div>

    <div class="installer-actions">
        {if $ready}
            <a class="btn btn-primary btn-lg" href="{$databaseUrl}" data-installer-link>
                {lang('configureDatabases', 'installer')}
                <span aria-hidden="true">→</span>
            </a>
        {else}
            <p class="text-warning-emphasis mb-0">{lang('resolveChecks', 'installer')}</p>
        {/if}
    </div>
</section>

{include file='install/_footer.tpl'}
