{if $navigationAvatarUrl|default:'' !== ''}
    <a href="{$navigationAvatarPageUrl}" class="ucp-avatar-link">
        <img
            src="{$navigationAvatarUrl}"
            alt="{$navigationAvatarAlt}"
            width="150"
            height="150"
        >
    </a>
{/if}
<nav class="ucp-navigation" aria-label="{$navigationLabel}">
    <ul>
        {foreach $navigation as $item}
            <li{if $item.groupStart|default:false} class="ucp-navigation-group-start"{/if}>
                <a
                    href="{$item.url}"
                    data-ucp-menu-group="{$item.group|default:1}"
                    {if $item.description|default:'' !== ''}title="{$item.description}"{/if}
                    {if $item.active}aria-current="page" class="active"{/if}
                >
                    {if $item.iconClass|default:'' !== ''}<i class="{$item.iconClass}" aria-hidden="true"></i>{/if}
                    <span>{$item.label}</span>
                </a>
            </li>
        {/foreach}
    </ul>
</nav>
