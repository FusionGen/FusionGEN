<section class="admin-icon-picker mb-3" data-icon-picker>
    <label class="form-group admin-field" for="{$pickerId}-icon-value">
        <span>{$text.groupIcon}</span>
        <span class="admin-icon-picker-control">
            <span class="admin-icon-picker-preview" data-icon-preview aria-hidden="true">
                {if $iconClass}<i class="{$iconClass}"></i>{/if}
            </span>
            <input
                id="{$pickerId}-icon-value"
                type="text"
                value="{$icon}"
                placeholder="{$text.noIcon}"
                readonly
                data-icon-display
            >
            <input name="icon" type="hidden" value="{$icon}" data-icon-input>
            <button
                type="button"
                aria-controls="{$pickerId}-icon-picker-panel"
                aria-expanded="false"
                data-icon-picker-toggle
            >{$text.chooseIcon}</button>
        </span>
    </label>
    <div id="{$pickerId}-icon-picker-panel" class="admin-icon-picker-panel" data-icon-picker-panel hidden>
        <label class="form-group admin-field" for="{$pickerId}-icon-search">
            <span>{$text.searchIcons}</span>
            <input
                id="{$pickerId}-icon-search"
                type="search"
                autocomplete="off"
                placeholder="{$text.searchIcons}"
                data-icon-search
            >
        </label>
        <div
            class="admin-icon-picker-grid"
            role="listbox"
            aria-label="{$text.chooseIcon}"
            data-icon-picker-options
            data-icon-template-id="store-group-icon-options"
        ></div>
        <button type="button" class="admin-button-secondary" data-icon-picker-close>
            {$text.closeIconPicker}
        </button>
    </div>
</section>
