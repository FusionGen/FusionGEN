{foreach $sideboxes as $sidebox}
    <section class="sidebox sidebox-{$sidebox->type}{if $sidebox@last} last-row{/if}">
        <h3 class="sidebox-head text-ellipsis">{$sidebox->title}</h3>
        <div class="sidebox-body">{sidebox_content item=$sidebox}</div>
    </section>
{/foreach}
