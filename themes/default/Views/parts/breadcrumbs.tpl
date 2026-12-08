<nav class="pageheader-breadcrumb" aria-label="{$text.breadcrumb}">
    {foreach $breadcrumbs as $breadcrumb}
        {if !$breadcrumb@first}<i aria-hidden="true"></i>{/if}
        {if $breadcrumb.current}
            <span aria-current="page">{$breadcrumb.label}</span>
        {else}
            <a href="{$breadcrumb.url}">{$breadcrumb.label}</a>
        {/if}
    {/foreach}
</nav>
