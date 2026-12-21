{*
 * Default Theme Series
 * Templates / Modals
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<div id="popup_bg" class="popup-overlay" style="display:none"></div>

{* Confirmation dialog *}
<div id="confirm" class="popup-dialog" role="dialog"
     aria-modal="true" aria-labelledby="confirm_question"
     style="display:none">

    <div id="confirm_question" class="popup-message"></div>

    <div class="popup_links popup-links">
        <button id="confirm_button" type="button"
                class="btn btn-primary"></button>

        <button id="confirm_hide" type="button"
                class="btn btn-outline-primary"
                onclick="UI.hidePopup()">
            Cancel
        </button>
    </div>
</div>

{* Alert dialog *}
<div id="alert" class="popup-dialog" role="alertdialog"
     aria-modal="true" aria-labelledby="alert_message"
     style="display:none">

    <div id="alert_message" class="popup-message"></div>

    <div class="popup_links popup-links">
        <button id="alert_button" type="button"
                class="btn btn-primary">
            OK
        </button>
    </div>
</div>

{* Optional voting reminder *}
{if $vote_reminder}
<div id="vote_reminder" class="popup-dialog vote-reminder"
     role="dialog" aria-modal="true"
     aria-label="Vote reminder"
     style="display:none">

    {if $vote_reminder_image}
        <a href="{$url|escape:'html'}vote">
            <img src="{$vote_reminder_image|escape:'html'}"
                 alt="Vote reminder">
        </a>
    {/if}

    <button type="button" class="popup-button"
            onclick="UI.hidePopup()">
        Close
    </button>
</div>
{/if}
