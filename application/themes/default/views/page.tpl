{*
 * Default Theme Series
 * Templates / Module Page
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<section class="page">
    {if !empty($headline)}
        <header class="page-header">
            <div class="fgen-page-headline">{$headline}</div>
        </header>
    {/if}

    <div id="page-page" class="page-content">
        {$content}
    </div>
</section>
