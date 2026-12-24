/*
 * Default Theme Series
 * Appearance / Selection and Persistence
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

(() => {
    "use strict";

    const stylesheet = document.getElementById("fgen-appearance");

    if (!stylesheet) {
        return;
    }

    let appearances = ["neutral"];

    try {
        const configured = JSON.parse(stylesheet.dataset.appearances);

        if (Array.isArray(configured)) {
            appearances = configured.filter(
                (appearance) =>
                    typeof appearance === "string" &&
                    /^[a-z][a-z0-9_-]*$/.test(appearance)
            );
        }
    } catch {
        // Fall back to Neutral when configuration is unavailable.
    }

    if (!appearances.includes("neutral")) {
        appearances.push("neutral");
    }

    const selector = ".fgen-appearance-selector [data-fgen-appearance]";
    const storageKey = "fgen-appearance";
    const basePath = stylesheet.dataset.base;

    const defaultAppearance = appearances.includes(stylesheet.dataset.default)
        ? stylesheet.dataset.default
        : "neutral";

    let currentAppearance = defaultAppearance;

    function getSavedAppearance() {
        try {
            const saved = localStorage.getItem(storageKey);

            return appearances.includes(saved)
                ? saved
                : defaultAppearance;
        } catch {
            return defaultAppearance;
        }
    }

    function saveAppearance(appearance) {
        try {
            localStorage.setItem(storageKey, appearance);
        } catch {
            // Appearance switching remains available without storage.
        }
    }

    function updateSelector() {
        document.querySelectorAll(selector).forEach((button) => {
            const active =
                button.dataset.fgenAppearance === currentAppearance;

            button.classList.toggle("active", active);
            button.setAttribute("aria-pressed", String(active));
        });
    }

    function applyAppearance(appearance, persist = false) {
        if (!appearances.includes(appearance)) {
            return;
        }

        if (appearance === "neutral") {
            stylesheet.removeAttribute("href");
        } else {
            stylesheet.href =
                `${basePath}${appearance}/appearance.css`;
        }

        currentAppearance = appearance;

        document.documentElement.dataset.fgenAppearance =
            appearance;

        if (persist) {
            saveAppearance(appearance);
        }

        updateSelector();
    }

    // Restore the saved appearance before the body renders.
    applyAppearance(getSavedAppearance());

    document.addEventListener("DOMContentLoaded", () => {
        updateSelector();

        document.querySelectorAll(selector).forEach((button) => {
            button.addEventListener("click", () => {
                applyAppearance(
                    button.dataset.fgenAppearance,
                    true
                );
            });
        });
    });
})();
