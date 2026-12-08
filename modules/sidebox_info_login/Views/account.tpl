<section class="sidebox-info-login__account">
    <p class="sidebox-info-login__username">{lang('account', 'sidebox_info_login')}: <strong>{$username}</strong></p>
    <dl class="sidebox-info-login__details">
        {if $hasLastIp}<dt>{lang('lastIp', 'sidebox_info_login')}</dt><dd>{$lastIp}</dd>{/if}
        <dt>{lang('currentIp', 'sidebox_info_login')}</dt><dd>{$currentIp}</dd>
        <dt>{lang('vp', 'sidebox_info_login')}</dt><dd>{$vp}</dd>
        <dt>{lang('dp', 'sidebox_info_login')}</dt><dd>{$dp}</dd>
    </dl>
    <a class="sidebox-info-login__account-link" href="{$accountUrl}">{lang('userPanel', 'sidebox_info_login')}</a>
    <form class="sidebox-info-login__logout" action="{$logoutUrl}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <button type="submit">{lang('logOut', 'sidebox_info_login')}</button>
    </form>
</section>
