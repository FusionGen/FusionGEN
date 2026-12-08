<header class="admin-page-header">
    <div><h1>{$text.adminTitle}</h1></div>
    {if $canAdd}<a class="btn btn-primary admin-button" href="{$createUrl}">{$text.newItem}</a>{/if}
</header>

{if $notice}<div class="alert alert-info admin-alert admin-status" role="status"><p>{$notice}</p></div>{/if}

{if $hasItems}
    <div
        class="table-responsive admin-table-wrap"
        data-spotlight-admin
        data-move-failed="{$text.moveFailed}"
    >
        <table class="table table-responsive-md mb-0 admin-table">
            <thead>
                <tr>
                    <th>{$text.preview}</th>
                    <th>{$text.title}</th>
                    <th>{$text.contents}</th>
                    <th>{$text.actions}</th>
                </tr>
            </thead>
            <tbody>
                {foreach $items as $item}
                    <tr data-spotlight-row="{$item.id}">
                        <td>
                            {if $item.image}
                                <img
                                    class="spotlight-admin-preview"
                                    src="{$item.image}"
                                    alt=""
                                    width="96"
                                    height="48"
                                    loading="lazy"
                                    decoding="async"
                                    referrerpolicy="no-referrer"
                                >
                            {else}—{/if}
                        </td>
                        <td><strong>{$item.title}</strong></td>
                        <td>{$item.contents}</td>
                        <td>
                            <div class="admin-actions spotlight-admin-actions">
                                {if $canEdit}
                                    <form action="{$item.moveUrl}" method="post" data-spotlight-move>
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-csrf>
                                        <input type="hidden" name="direction" value="up">
                                        <button
                                            class="btn btn-secondary admin-button-secondary"
                                            type="submit"
                                            title="{$text.moveUp}"
                                            aria-label="{$text.moveUp}"
                                        >↑</button>
                                    </form>
                                    <form action="{$item.moveUrl}" method="post" data-spotlight-move>
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-csrf>
                                        <input type="hidden" name="direction" value="down">
                                        <button
                                            class="btn btn-secondary admin-button-secondary"
                                            type="submit"
                                            title="{$text.moveDown}"
                                            aria-label="{$text.moveDown}"
                                        >↓</button>
                                    </form>
                                    <a
                                        class="btn btn-secondary admin-button-secondary"
                                        href="{$item.editUrl}"
                                    >{$text.edit}</a>
                                {/if}
                                {if $canRemove}
                                    <form
                                        action="{$item.deleteUrl}"
                                        method="post"
                                        data-confirm-title="{$text.confirmDeleteTitle}"
                                        data-confirm="{$text.confirmDelete}"
                                        data-confirm-button="{$text.confirmDeleteButton}"
                                        data-cancel-button="{$text.cancel}"
                                    >
                                        <input type="hidden" name="{$csrfName}" value="{$csrfHash}" data-csrf>
                                        <input type="hidden" name="confirm" value="delete">
                                        <button
                                            class="btn btn-danger admin-button-danger"
                                            type="submit"
                                        >{$text.delete}</button>
                                    </form>
                                {/if}
                            </div>
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p class="card admin-card admin-empty">{$text.noItems}</p>
{/if}
