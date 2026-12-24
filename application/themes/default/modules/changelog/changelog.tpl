{*
 * Default Theme Series
 * Modules / Changelog
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<div class="fgen-changelog">

    {if hasPermission("canAddChange") || hasPermission("canAddCategory")}
        <div class="changelog-actions">
            {if hasPermission("canAddChange")}
                <button type="button" class="btn btn-primary btn-sm"
                    onclick="$('#category_form').hide();$('#change_form').fadeToggle(150)">
                    {lang("new_change", "changelog")}
                </button>
            {/if}

            {if hasPermission("canAddCategory")}
                <button type="button" class="btn btn-primary btn-sm"
                    onclick="$('#change_form').hide();$('#category_form').fadeToggle(150)">
                    {lang("new_category", "changelog")}
                </button>
            {/if}
        </div>

        <div id="changelog_add">
            {if hasPermission("canAddChange")}
                <form id="change_form"
                    onsubmit="Changelog.addChange(); return false"
                    style="display:none;">

                    {if $categories}
                        <div class="changelog-form">
                            <select class="form-select" name="category" id="changelog_types"
                                aria-label="{lang('category_name', 'changelog')|escape:'html'}">
                                {foreach from=$categories item=category}
                                    <option value="{$category.id}">
                                        {$category.typeName|escape:'html'}
                                    </option>
                                {/foreach}
                            </select>

                            <input class="form-control" type="text"
                                placeholder="{lang('change_info', 'changelog')}"
                                aria-label="{lang('change_info', 'changelog')|escape:'html'}"
                                id="change_text" name="change" required>

                            <button class="btn btn-primary" type="submit">
                                {lang("add", "changelog")}
                            </button>
                        </div>
                    {else}
                        <p>Please add a category first.</p>
                    {/if}
                </form>
            {/if}

            {if hasPermission("canAddCategory")}
                {form_open('changelog/addCategory', $attributes)}
                    <div class="changelog-form changelog-category-form">
                        <input class="form-control" type="text"
                            placeholder="{lang('category_name', 'changelog')}"
                            aria-label="{lang('category_name', 'changelog')|escape:'html'}"
                            name="category" required>

                        <button class="btn btn-primary" type="submit">
                            {lang("add", "changelog")}
                        </button>
                    </div>
                </form>
            {/if}
        </div>
    {/if}

    <div id="changelog">
        {if $changes}
            {foreach from=$changes key=day item=change_time}
                <section class="changelog-day">
                    <h3 class="changelog-date">
                        {lang("changes_made_on", "changelog")} {$day}
                    </h3>

                    <ul class="changelog-list">
                        {foreach from=$change_time key=category item=change_type}
                            {foreach from=$change_type item=change}
                                <li class="changelog-entry">
                                    <span class="changelog-type"
                                        data-category="{$category|lower|escape:'html'}">
                                        {$category|escape:'html'}
                                    </span>

                                    <span class="changelog-description">
                                        {$change.changelog|escape:'html'}
                                    </span>

                                    {if hasPermission("canRemoveChange")}
                                        <a class="changelog-delete"
                                            href="{$url}changelog/remove/{$change.change_id}"
                                            title="Delete change"
                                            aria-label="Delete change">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </a>
                                    {/if}
                                </li>
                            {/foreach}
                        {/foreach}
                    </ul>
                </section>
            {/foreach}
        {else}
            <p class="changelog-empty">
                {lang("no_changes", "changelog")}
            </p>
        {/if}
    </div>
</div>
