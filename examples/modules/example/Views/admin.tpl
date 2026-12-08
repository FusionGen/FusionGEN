<header class="admin-page-header">
    <div>
        <h1>{$text.adminTitle}</h1>
        <p>{$text.adminDescription}</p>
    </div>
</header>

<section class="card admin-card example-admin-card">
    {if $hasMessage}
        <p class="alert alert-success" role="status">{$message}</p>
    {/if}

    {if $hasErrors}
        <div class="alert alert-danger" role="alert">
            <ul>
                {foreach $errors as $error}
                    <li>{$error}</li>
                {/foreach}
            </ul>
        </div>
    {/if}

    <form class="admin-form" action="{$action}" method="post">
        <input type="hidden" name="{$csrfName}" value="{$csrfHash}">

        <label class="form-group admin-field" for="example-enabled">
            <span>{$text.configEnabled}</span>
            <select id="example-enabled" name="enabled" required>
                <option value="1"{if $values.enabled === '1'} selected{/if}>{$text.yes}</option>
                <option value="0"{if $values.enabled === '0'} selected{/if}>{$text.no}</option>
            </select>
        </label>

        <label class="form-group admin-field" for="example-max-name-length">
            <span>{$text.configMaxNameLength}</span>
            <input
                id="example-max-name-length"
                name="max_name_length"
                type="number"
                min="2"
                max="80"
                value="{$values.max_name_length}"
                required
            >
        </label>

        <button class="btn btn-primary" type="submit">{$text.save}</button>
    </form>
</section>
