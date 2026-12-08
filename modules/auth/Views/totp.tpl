<div class="auth-totp">
    <p>{$text.instructions}</p>
    <p>{$text.recoveryInstructions}</p>
    {if $hasErrors}
        <ul role="alert">
            {foreach $errors as $error}<li>{$error}</li>{/foreach}
        </ul>
    {/if}
    <form action="{$action}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">
        <p>
            <label>
                {$text.code}
                <input
                    name="code"
                    type="text"
                    inputmode="text"
                    autocomplete="one-time-code"
                    pattern="{$codePattern}"
                    maxlength="14"
                    required
                    autofocus
                >
            </label>
        </p>
        <button type="submit">{$text.submit}</button>
    </form>
</div>
