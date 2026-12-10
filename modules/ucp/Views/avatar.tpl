<main class="ucp-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <p id="ucp-avatar-status" role="status" aria-live="polite">{$message}</p>
            <form
                id="ucp-avatar-form"
                action="{$changeUrl}"
                method="post"
                data-saved="{$text.changesSaved}"
                data-invalid="{$text.avatarInvalid}"
                data-unavailable="{$text.unavailable}"
            >
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <h2>{$text.playerAvatars}</h2>
                <div class="ucp-avatar-grid">
                    {foreach $playerAvatars as $avatar}
                        <button
                            type="submit"
                            name="avatar_id"
                            value="{$avatar.id}"
                            class="ucp-avatar {if $avatar.selected}selected{/if}"
                            aria-label="{$text.changeAvatar}"
                        >
                            <img
                                src="{$avatar.url}"
                                alt=""
                                width="120"
                                height="120"
                                loading="lazy"
                                decoding="async"
                            >
                        </button>
                    {/foreach}
                </div>
                {if $staffAvatars}
                    <h2>{$text.staffAvatars}</h2>
                    <div class="ucp-avatar-grid">
                        {foreach $staffAvatars as $avatar}
                            <button
                                type="submit"
                                name="avatar_id"
                                value="{$avatar.id}"
                                class="ucp-avatar {if $avatar.selected}selected{/if}"
                                aria-label="{$text.changeAvatar}"
                            >
                                <img
                                    src="{$avatar.url}"
                                    alt=""
                                    width="120"
                                    height="120"
                                    loading="lazy"
                                    decoding="async"
                                >
                            </button>
                        {/foreach}
                    </div>
                {/if}
            </form>
        </section>
    </div>
</main>
