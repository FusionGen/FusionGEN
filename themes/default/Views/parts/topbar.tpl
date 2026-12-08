<div class="section section-topbar">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-sm-12 col-md-5">
                <div class="social-media">
                    {foreach $social as $network => $url}
                        {if $url}
                            <a
                                href="{$url}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="social-btn btn-{$network}"
                                aria-label="{$network}"
                            ></a>
                        {/if}
                    {/foreach}
                </div>
            </div>

            <div class="col-sm-12 col-md-7" data-membership-bar>
                {if !$account.online}
                    <div class="membership-bar not-logged-in d-inline-flex flex-row align-items-center">
                        <a href="{$loginUrl}" class="nice_button btn-neon" title="{$text.login}">{$text.login}</a>
                        <span data-sep></span>
                        <a href="{$registerUrl}" class="nice_button btn-sky" title="{$text.register}">{$text.register}</a>
                    </div>
                {else}
                    <div class="membership-bar logged-in d-inline-flex flex-row align-items-center">
                        <div class="membership-bar-profile">
                            <a href="{$avatarUrl}" class="profile-avatar" title="{$account.nickname}">
                                {if $account.avatarUrl}<img src="{$account.avatarUrl}" alt="{$account.nickname}" width="52" height="52" loading="eager" decoding="async">{/if}
                            </a>
                        </div>
                        <div class="membership-bar-info">
                            <div class="info-welcome">{$text.welcome} <span>{$account.nickname}</span>!</div>
                            <div class="info-coins">
                                <span><i data-text-gold>{$account.dp}</i> {$text.donationPoints}</span>
                                &amp;
                                <span><i data-text-silver>{$account.vp}</i> {$text.votingPoints}</span>
                            </div>
                        </div>
                        <div class="membership-bar-nav">
                            <nav class="navbar" aria-label="{$text.account}">
                                <ul class="navbar-nav">
                                    <li class="nav-item"><a href="{$accountUrl}" class="nav-link">{$text.account}</a></li>
                                    {if $moduleAccess.vote}<li class="nav-item"><a href="{$voteUrl}" class="nav-link nav-animation">{$text.vote}</a></li>{/if}
                                    {if $moduleAccess.donate}<li class="nav-item"><a href="{$donateUrl}" class="nav-link">{$text.donate}</a></li>{/if}
                                    {if $moduleAccess.store}<li class="nav-item"><a href="{$storeUrl}" class="nav-link">{$text.store}</a></li>{/if}
                                    <li class="nav-item">
                                        <form action="{$logoutUrl}" method="post" class="logout-form">
                                            <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                                            <button type="submit" class="nav-link">{$text.logout}</button>
                                        </form>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>
