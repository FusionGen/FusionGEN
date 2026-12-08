<section class="store-checkout-card" aria-labelledby="store-checkout-title">
    <h2 id="store-checkout-title">{$text.checkoutTitle}</h2>
    <form class="js-store-pay" method="post" action="{$payUrl}">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <input type="hidden" name="reference" value="{$reference}">
        <div class="table-responsive store-checkout-card__table-wrap">
            <table class="store-checkout-card__table">
                <thead>
                    <tr>
                        <th>{$text.item}</th>
                        <th>{$text.realm}</th>
                        <th>{$text.price}</th>
                        <th>{$text.character}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $lines as $line}
                        <tr>
                            <td data-label="{$text.item}">{$line.name}</td>
                            <td data-label="{$text.realm}">{$line.realm_name}</td>
                            <td data-label="{$text.price}">
                                {if $line.currency == 'free'}
                                    {$text.free}
                                {elseif $line.currency == 'vp'}
                                    {$line.price} {$text.vp}
                                {else}
                                    {$line.price} {$text.dp}
                                {/if}
                            </td>
                            <td data-label="{$text.character}">
                                {if $line.needs_character}
                                    <select class="store-checkout-card__character" name="character[{$line.index}]" required>
                                        <option value="">{$text.selectCharacter}</option>
                                        {foreach $line.characters as $character}
                                            <option value="{$character.guid}">{$character.name} — {$character.zone}</option>
                                        {/foreach}
                                    </select>
                                    {if !$line.characters}<span class="store-checkout-card__empty">{$text.noCharacters}</span>{/if}
                                {else}
                                    &mdash;
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        <p class="store-checkout-card__total"><strong>{$text.total}:</strong> {$vp} {$text.vp}, {$dp} {$text.dp}</p>
        <div class="store-checkout-card__actions">
            <button type="submit">{$text.confirmPurchase}</button>
            <button class="js-store-cancel" type="button">{$text.cancel}</button>
        </div>
    </form>
</section>
