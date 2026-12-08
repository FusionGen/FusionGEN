{if $hasErrors}
    <div class="alert alert-danger installer-alert" role="alert" aria-label="{lang('errors', 'installer')}" data-installer-alert tabindex="-1">
        <ul class="mb-0">
            {foreach $errors as $error}
                <li>{$error}</li>
            {/foreach}
        </ul>
    </div>
{/if}
