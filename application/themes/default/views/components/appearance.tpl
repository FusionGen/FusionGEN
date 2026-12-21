{*
 * Default Theme Series
 * Components / Appearance
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{if $fgen_can_change_appearance}
    <div class="dropdown fgen-appearance-selector">
        <button
            class="btn btn-outline-primary"
            type="button"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            aria-label="{$fgen_lang.change_appearance|escape:'html'}"
            title="{$fgen_lang.change_appearance|escape:'html'}">
            <i class="fa-solid fa-palette" aria-hidden="true"></i>
        </button>

        <ul class="dropdown-menu dropdown-menu-lg-end">
            <li>
                <h6 class="dropdown-header">{$fgen_lang.appearance|escape:'html'}</h6>
            </li>

            {foreach from=$theme_config.appearances key=appearance item=label}
                <li>
                    <button
                        type="button"
                        class="dropdown-item d-flex align-items-center gap-2"
                        data-fgen-appearance="{$appearance|escape:'html'}">
                        <span
                            class="fgen-appearance-swatch"
                            aria-hidden="true">
                        </span>
                        <span>{$label|escape:'html'}</span>
                    </button>
                </li>
            {/foreach}
        </ul>
    </div>
{/if}
