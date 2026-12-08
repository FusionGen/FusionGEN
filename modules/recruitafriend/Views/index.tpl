<main class="ucp-page raf-page" data-raf-root data-copied="{$text.copied}" data-copy-failed="{$text.copyFailed}">
    <div class="ucp-layout">
        <aside>{include file="navigation.tpl"}</aside>
        <section>
            <header class="raf-header">
                <h1>{$text.title}</h1>
                <p>{$text.intro}</p>
            </header>
            <section class="raf-panel">
                <h2>{$text.referralLink}</h2>
                <div class="raf-copy-row">
                    <input id="raf-referral-url" type="text" value="{$referralUrl}" readonly aria-label="{$text.referralLink}">
                    <button type="button" data-raf-copy>{$text.copy}</button>
                </div>
                <p data-raf-copy-status role="status" aria-live="polite"></p>
            </section>
            <section class="raf-panel">
                <h2>{$text.recruits} <span>{$recruitCount}</span></h2>
                {if $recruitCount > 0}
                    <div class="table-responsive">
                        <table class="table raf-table">
                            <thead><tr><th>{$text.account}</th><th>{$text.joined}</th></tr></thead>
                            <tbody>
                                {foreach $recruits as $recruit}
                                    <tr><td>{$recruit.username}</td><td>{$recruit.joined}</td></tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                {else}
                    <p>{$text.noRecruits}</p>
                {/if}
            </section>
        </section>
    </div>
</main>
