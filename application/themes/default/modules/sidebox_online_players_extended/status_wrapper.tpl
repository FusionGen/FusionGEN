{*
 * Default Theme Series
 * Modules / Extended Realm Status
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<section id="update_status_extended">
    <div class="text-center my-4">
        <i class="fas fa-spinner fa-pulse fa-xl"></i>
    </div>
</section>

<script>
    var ExtendedServerStatus = {
        statusField: $("#update_status_extended"),

        update: function () {
            $.get(Config.URL + "sidebox_online_players_extended/status", function (data) {
                ExtendedServerStatus.statusField.html(data);
            });
        }
    };

    ExtendedServerStatus.update();

    {if $auto_refresh}
        setInterval(ExtendedServerStatus.update, {$auto_refresh_interval} * 1000);
    {/if}
</script>
