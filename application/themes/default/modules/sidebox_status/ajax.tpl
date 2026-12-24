{*
 * Default Theme Series
 * Modules / Basic Realm Status
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

<section id="update_status_basic">
    <div class="text-center my-4">
        <i class="fas fa-spinner fa-pulse fa-xl"></i>
    </div>
</section>

<script>
    var BasicServerStatus = {
        statusField: $("#update_status_basic"),

        update: function () {
            $.get(Config.URL + "sidebox_status/status_refresh", function (data) {
                BasicServerStatus.statusField.fadeOut(300, function () {
                    BasicServerStatus.statusField.html(data);
                    BasicServerStatus.statusField.fadeIn(300);
                });
            });
        }
    };

    BasicServerStatus.update();
</script>
