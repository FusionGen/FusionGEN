{*
 * Default Theme Series
 * Components / Account
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{if !$isOnline}

    <div class="d-flex flex-wrap align-items-center gap-2">

        <a href="{$url}login" class="btn btn-outline-primary">

            {lang("login", "main")}

        </a>

        <a href="{$url}register" class="btn btn-primary">

            {lang("register", "main")}

        </a>

    </div>

{else}

    <div class="dropdown">

        <button class="btn fgen-account-trigger dropdown-toggle d-flex align-items-center gap-2" type="button"
            data-bs-toggle="dropdown" aria-expanded="false">

            <img src="{$CI->user->getAvatar()|escape:'html'}" alt="" class="rounded-circle" width="36" height="36">

            <span>
                {$CI->user->getNickname()|escape:'html'}
            </span>

        </button>

        <ul class="dropdown-menu dropdown-menu-lg-end">

            <li class="px-3 py-2">

                <div class="d-flex flex-column gap-1 small">

                    <span>
                        {$CI->user->getDp()}
                        {lang("donation_points", "main")}
                    </span>

                    <span>
                        {$CI->user->getVp()}
                        {lang("voting_points", "main")}
                    </span>

                </div>
            </li>

            {* Navigation permissions *}

            {assign var="canAccount" value=hasPermission("view", "ucp")}
            {assign var="canSettings" value=hasPermission("canUpdateAccountSettings", "ucp")}
            {assign var="canDonate" value=hasPermission("view", "donate")}
            {assign var="canStore" value=hasPermission("view", "store")}
            {assign var="canTeleport" value=hasPermission("view", "teleport")}
            {assign var="canVote" value=hasPermission("view", "vote")}
            {assign var="canAdmin" value=hasPermission("view", "admin")}
            {assign var="canModerate" value=hasPermission("view", "mod")}

            {* Account *}

            {if $canAccount}
                <li>
                    <hr class="dropdown-divider">
                </li>

                <li>
                    <h6 class="dropdown-header">
                        {lang("account", "main")}
                    </h6>
                </li>

                <li>
                    <a class="dropdown-item" href="{$url}ucp">
                        {lang("account_overview", "main")}
                    </a>
                </li>

                {if $canSettings}
                    <li>
                        <a class="dropdown-item" href="{$url}ucp/settings">
                            {lang("account_settings", "main")}
                        </a>
                    </li>
                {/if}
            {/if}

            {* Player tools *}

            {if $canDonate || $canStore || $canTeleport || $canVote}
                <li>
                    <hr class="dropdown-divider">
                </li>

                <li>
                    <h6 class="dropdown-header">
                        {$fgen_lang.player_tools|escape:'html'}
                    </h6>
                </li>

                {if $canDonate}
                    <li>
                        <a class="dropdown-item" href="{$url}donate">
                            {lang("donate", "main")}
                        </a>
                    </li>
                {/if}

                {if $canStore}
                    <li>
                        <a class="dropdown-item" href="{$url}store">
                            {lang("store", "main")}
                        </a>
                    </li>
                {/if}

                {if $canTeleport}
                    <li>
                        <a class="dropdown-item" href="{$url}teleport">
                            {lang("teleport_hub", "main")}
                        </a>
                    </li>
                {/if}

                {if $canVote}
                    <li>
                        <a class="dropdown-item" href="{$url}vote">
                            {lang("vote", "main")}
                        </a>
                    </li>
                {/if}
            {/if}

            {* Staff tools *}

            {if $canAdmin || $canModerate}
                <li>
                    <hr class="dropdown-divider">
                </li>

                <li>
                    <h6 class="dropdown-header">
                        {$fgen_lang.staff_tools|escape:'html'}
                    </h6>
                </li>

                {if $canAdmin}
                    <li>
                        <a class="dropdown-item" href="{$url}admin">
                            {lang("admin_panel", "main")}
                        </a>
                    </li>
                {/if}

                {if $canModerate}
                    <li>
                        <a class="dropdown-item" href="{$url}mod">
                            {lang("mod_panel", "main")}
                        </a>
                    </li>
                {/if}
            {/if}

            {* Session controls *}

            <li>
                <hr class="dropdown-divider">
            </li>

            <li>
                <a class="dropdown-item" href="{$url}logout">
                    {lang("logout", "main")}
                </a>
            </li>

        </ul>

    </div>

{/if}
