<main class="ucp-page">
    <div class="ucp-layout">
        <aside>{include file='navigation.tpl'}</aside>
        <section>
            <p>{$text.expansionHelp}</p>
            {if $message}<p role="status">{$message}</p>{/if}
            <form action="{$action}" method="post">
                <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
                <p>
                    <label for="ucp-expansion">{$text.changeExpansion}</label>
                    <select id="ucp-expansion" name="expansion" required>
                        {foreach $expansions as $expansion}
                            <option
                                value="{$expansion.id}"
                                {if $expansion.selected}selected{/if}
                            >{$expansion.name}</option>
                        {/foreach}
                    </select>
                </p>
                <button type="submit">{$text.save}</button>
            </form>
        </section>
    </div>
</main>
