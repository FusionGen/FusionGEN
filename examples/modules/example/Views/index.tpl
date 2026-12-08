<header class="pageheader">
    <h1>{$text.title}</h1>
</header>

<section class="pagebody example-page">
    <p>{$text.intro}</p>

    {if $hasErrors}
        <div class="alert alert-danger" role="alert">
            <ul>
                {foreach $errors as $error}
                    <li>{$error}</li>
                {/foreach}
            </ul>
        </div>
    {/if}

    <form
        class="example-form"
        action="{$action}"
        method="post"
        data-example-form
        data-status-url="{$statusUrl}"
        data-checking-status="{$text.checkingStatus}"
        data-status-unavailable="{$text.statusUnavailable}"
    >
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

        <label for="example-name">{$text.name}</label>
        <input
            id="example-name"
            class="form-control"
            name="name"
            type="text"
            value="{$name}"
            maxlength="{$maxNameLength}"
            required
        >
        <small>{$text.nameHelp}</small>

        <button class="nice_button rounded" type="submit">{$text.submit}</button>
    </form>

    <p class="example-result" data-example-result aria-live="polite">{$message}</p>
    <p class="example-status" data-example-status aria-live="polite"></p>
</section>
