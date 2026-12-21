/*
 * Default Theme Series
 * User Control Panel / Navigation
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

(() => {
    "use strict";

    function initialize() {
        if (!window.bootstrap || !window.bootstrap.Collapse) {
            return;
        }

        document.querySelectorAll(
            ".fgen-main .col-lg-4 .user-avatar"
        ).forEach((avatar, index) => {
            const sidebar = avatar.closest(".col-lg-4");
            const navigation = sidebar.querySelector(".section-body");

            if (!navigation || sidebar.classList.contains("fgen-ucp-nav")) {
                return;
            }

            const heading = navigation.querySelector(
                ".list-group:first-child .disabled"
            );

            if (!heading) {
                return;
            }

            const panelId = `fgen-ucp-navigation-${index}`;
            const toggle = document.createElement("button");
            const panel = document.createElement("div");

            toggle.type = "button";
            toggle.className =
                "btn fgen-ucp-nav-toggle d-lg-none w-100";

            toggle.setAttribute("data-bs-toggle", "collapse");
            toggle.setAttribute("data-bs-target", `#${panelId}`);
            toggle.setAttribute("aria-expanded", "false");
            toggle.setAttribute("aria-controls", panelId);

            const label = document.createElement("span");
            label.textContent = heading.textContent.trim();

            const icon = document.createElement("i");
            icon.className = "fas fa-chevron-down";
            icon.setAttribute("aria-hidden", "true");

            toggle.append(label, icon);

            panel.id = panelId;
            panel.className = "collapse d-lg-block fgen-ucp-nav-panel";

            const groups = Array.from(navigation.children);

            groups.forEach((group) => {
                panel.appendChild(group);
            });

            heading.parentElement.classList.add("d-none", "d-lg-flex");

            navigation.append(toggle, panel);
            sidebar.classList.add("fgen-ucp-nav");
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initialize);
    } else {
        initialize();
    }
})();
