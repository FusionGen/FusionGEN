{* Shared navigation can be rendered outside the UCP controller. *}
{$ucp_links_loaded = $CI->config->load("links", false, false, "ucp")}
{if !isset($link_active)}{$link_active = ""}{/if}

{if $link_active != 'ucp'}<link rel="stylesheet" href="{$url}application/modules/ucp/css/ucp.css">{/if}

<div class="col-lg-4 py-5 pe-lg-5">
	<div class="w-100 text-center mb-5">

		<a href="{$url}ucp/avatar" class="user-avatar">
			<img src="{$CI->user->getAvatar()}" alt="avatar" class="rounded-circle pe-none user-select-none">
			<div class="avatar-change-text">
				{lang("change_avatar", "main")}
			</div>
		</a>

	</div>
	<div class="section-header"></div>
	<div class="section-body mt-3">
		<div class="list-group">
			<a href="#" class="list-group-item list-group-item-action disabled bg-transparent text-center">Navigation</a>
		</div>

		<div class="list-group">
			<a href="{$url}ucp" class="list-group-item list-group-item-action {if $link_active == 'ucp'}active disabled{/if}">{lang("account_overview", "main")}</a>
			{if $CI->config->item('ucp_settings') && hasPermission('canUpdateAccountSettings', 'ucp')}<a href="{$url}{$CI->config->item('ucp_settings')|escape:'html'}" class="list-group-item list-group-item-action {if $link_active == 'settings'}active disabled{/if}">{lang("account_settings", "main")}</a>{/if}
		</div>

		{* <div class="list-group mt-3">
			{if hasPermission('canChangeExpansion', "ucp")}<a href="{$url}ucp/expansion" class="list-group-item list-group-item-action  {if $link_active == 'expansion'}active disabled{/if}">{lang("change_expansion", "main")}</a>{/if}
			{if $CI->config->item('ucp_teleport') && hasModulePermission('view', 'teleport')}<a href="{$url}{$CI->config->item('ucp_teleport')|escape:'html'}" class="list-group-item list-group-item-action  {if $link_active == 'teleport'}active disabled{/if}">{lang("teleport_hub", "main")}</a>{/if}
		</div> *}

		<div class="list-group mt-3">
			{if $CI->config->item('ucp_teleport') && hasModulePermission('view', 'teleport')}<a href="{$url}{$CI->config->item('ucp_teleport')|escape:'html'}" class="list-group-item list-group-item-action  {if $link_active == 'teleport'}active disabled{/if}">{lang("teleport_hub", "main")}</a>{/if}
			{if $CI->config->item('ucp_vote') && hasModulePermission('view', 'vote')}<a href="{$url}{$CI->config->item('ucp_vote')|escape:'html'}" class="list-group-item list-group-item-action  {if $link_active == 'vote'}active disabled{/if}">{lang("vote", "main")}</a>{/if}
			{if $CI->config->item('ucp_donate') && hasModulePermission('view', 'donate')}<a href="{$url}{$CI->config->item('ucp_donate')|escape:'html'}" class="list-group-item list-group-item-action  {if $link_active == 'donate'}active disabled{/if}">{lang("donate", "main")}</a>{/if}
			{if $CI->config->item('ucp_store') && hasModulePermission('view', 'store')}<a href="{$url}{$CI->config->item('ucp_store')|escape:'html'}" class="list-group-item list-group-item-action  {if $link_active == 'store'}active disabled{/if}">{lang("store", "main")}</a>{/if}
		</div>

		<div class="list-group mt-3">
			{if $CI->config->item('ucp_mod') && hasModulePermission('view', 'mod')}<a href="{$url}{$CI->config->item('ucp_mod')|escape:'html'}" class="list-group-item list-group-item-action">{lang("mod_panel", "main")}</a>{/if}
			{if $CI->config->item('ucp_admin') && hasModulePermission('view', 'admin')}<a href="{$url}{$CI->config->item('ucp_admin')|escape:'html'}" class="list-group-item list-group-item-action">{lang("admin_panel", "main")}</a>{/if}
		</div>
	</div>
</div>
