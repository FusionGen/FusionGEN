<header class="admin-page-header">
    <div><h1>{$heading}</h1></div>
    <a class="btn btn-secondary admin-button admin-button-secondary" href="{$indexUrl}">{$text.back}</a>
</header>

{if $hasErrors}
    <div class="alert alert-danger admin-alert" role="alert">
        {foreach $errors as $error}<p>{$error}</p>{/foreach}
    </div>
{/if}

{if $hasRealms}
    <form class="card admin-card admin-form" action="{$action}" method="post" autocomplete="off" data-teleport-admin-form>
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

        <div class="tabs admin-language-tabs mb-3" data-language-tabs>
            <ul class="nav nav-tabs mb-3" role="tablist">
                {foreach $locales as $locale}
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link{if $locale@first} active{/if}"
                            id="teleport-language-tab-{$locale}"
                            data-bs-toggle="tab"
                            data-bs-target="#teleport-language-{$locale}"
                            type="button"
                            role="tab"
                            aria-controls="teleport-language-{$locale}"
                            aria-selected="{if $locale@first}true{else}false{/if}"
                        >{$locale|upper}</button>
                    </li>
                {/foreach}
            </ul>
            <div class="tab-content">
                {foreach $locales as $locale}
                    <section
                        class="tab-pane fade{if $locale@first} show active{/if}"
                        id="teleport-language-{$locale}"
                        role="tabpanel"
                        aria-labelledby="teleport-language-tab-{$locale}"
                        tabindex="0"
                        data-language-pane
                    >
                        <h2 class="h5 mb-3">{$locale|upper}</h2>
                        <label class="form-group admin-field">
                            <span>{$text.section}</span>
                            <input name="section_{$locale}" type="text" value="{$input["section_{$locale}"]|default:''}" maxlength="100">
                            <small class="form-text admin-help">{$text.sectionHelp}</small>
                        </label>
                        <label class="form-group admin-field">
                            <span>{$text.name}{if $locale === 'en'} *{/if}</span>
                            <input name="name_{$locale}" type="text" value="{$input["name_{$locale}"]|default:''}" maxlength="255"{if $locale === 'en'} required{/if}>
                        </label>
                        <label class="form-group admin-field">
                            <span>{$text.description}</span>
                            <input name="description_{$locale}" type="text" value="{$input["description_{$locale}"]|default:''}" maxlength="255">
                        </label>
                    </section>
                {/foreach}
            </div>
        </div>
        <label class="form-group admin-field">
            <span>{$text.realm}</span>
            <select name="realm" data-teleport-realm required>
                {foreach $realms as $realm}
                    <option value="{$realm.id}" data-expansion="{$realm.expansion}"{if $realm.selected} selected{/if}>{$realm.name}</option>
                {/foreach}
            </select>
        </label>

        <fieldset>
            <legend>{$text.coordinates}</legend>
            <div class="teleport-coordinate-grid">
                <label class="form-group admin-field"><span>{$text.x}</span><input name="x" type="text" value="{$input.x}" inputmode="decimal" maxlength="30" required></label>
                <label class="form-group admin-field"><span>{$text.y}</span><input name="y" type="text" value="{$input.y}" inputmode="decimal" maxlength="30" required></label>
                <label class="form-group admin-field"><span>{$text.z}</span><input name="z" type="text" value="{$input.z}" inputmode="decimal" maxlength="30" required></label>
                <label class="form-group admin-field"><span>{$text.orientation}</span><input name="orientation" type="text" value="{$input.orientation}" inputmode="decimal" maxlength="30" required></label>
                <label class="form-group admin-field">
                    <span>{$text.mapPreset}</span>
                    <select data-teleport-map-preset>
                        <option value="">{$text.customMap}</option>
                        {foreach $mapOptions as $map}
                            <option
                                value="{$map.id}"
                                data-minimum-expansion="{$map.minimumExpansion}"
                                {if $map.selected} selected{/if}
                            >{$map.name} ({$map.id})</option>
                        {/foreach}
                    </select>
                    <small>{$text.mapHelp}</small>
                </label>
                <label class="form-group admin-field">
                    <span>{$text.mapId}</span>
                    <input type="number" name="map_id" value="{$input.map_id}" min="0" max="32767" data-teleport-map-id required>
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend>{$text.price}</legend>
            <div class="teleport-price-grid">
                <div class="form-group admin-field">
                    <label for="teleport-price-type">{$text.priceType}</label>
                    <select class="form-control" id="teleport-price-type" name="price_type" data-price-type required>
                        {foreach $priceTypes as $type}
                            <option value="{$type.value}"{if $type.selected} selected{/if}>{$type.label}</option>
                        {/foreach}
                    </select>
                </div>
                <div class="form-group admin-field">
                    <label for="teleport-price">{$text.price}</label>
                    <input
                        class="form-control"
                        id="teleport-price"
                        type="number"
                        name="price"
                        value="{$input.price}"
                        min="0"
                        max="2000000000"
                        aria-describedby="teleport-price-help"
                        data-price
                        required
                    >
                    <small class="form-text admin-help" id="teleport-price-help">{$text.priceHelp}</small>
                </div>
            </div>
        </fieldset>

        <label class="form-group admin-field">
            <span>{$text.faction}</span>
            <select name="required_faction" required>
                {foreach $factions as $faction}
                    <option value="{$faction.value}"{if $faction.selected} selected{/if}>{$faction.label}</option>
                {/foreach}
            </select>
        </label>

        <label class="form-group admin-field">
            <span>{$text.requiredLevel}</span>
            <input
                type="number"
                name="required_level"
                value="{$input.required_level}"
                min="0"
                max="255"
                required
            >
            <small class="form-text admin-help">{$text.requiredLevelHelp}</small>
        </label>

        <button class="btn btn-primary" type="submit">{$text.save}</button>
    </form>
{else}
    <p class="card admin-card admin-empty">{$text.noRealms}</p>
{/if}
