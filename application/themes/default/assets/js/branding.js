/*
 * Default Theme Series
 * Branding / Server Identity
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

(() => {
    "use strict";

    const stylesheet = document.getElementById("fgen-appearance");

    document.querySelectorAll(".fgen-brand").forEach((brand) => {
        const logo = brand.querySelector(".fgen-brand-logo");
        const name = brand.querySelector(".fgen-brand-name");
        const text = brand.querySelector(".fgen-brand-text");

        let frame;

        const fitBranding = () => {
            if (!name || !text || brand.classList.contains("has-logo")) {
                return;
            }

            name.style.removeProperty("font-size");

            const maximum = parseFloat(
                getComputedStyle(name).fontSize
            );

            const minimum = Math.min(maximum, 16);

            let size = maximum;

            while (
                text.scrollWidth > text.clientWidth &&
                size > minimum
            ) {
                size = Math.max(minimum, size - 1);
                name.style.fontSize = `${size}px`;
            }
        };

        const scheduleFit = () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(fitBranding);
        };

        const updateBranding = () => {
            brand.classList.toggle(
                "has-logo",
                Boolean(logo && logo.complete && logo.naturalWidth > 0)
            );

            scheduleFit();
        };

        if (logo) {
            logo.addEventListener("load", updateBranding);
            logo.addEventListener("error", updateBranding);
        }

        const observer = new ResizeObserver(scheduleFit);
        observer.observe(brand);

        if (stylesheet) {
            stylesheet.addEventListener("load", scheduleFit);
        }

        const appearanceObserver = new MutationObserver(scheduleFit);

        appearanceObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ["data-fgen-appearance"]
        });

        if (document.fonts) {
            document.fonts.ready.then(scheduleFit);
        }

        updateBranding();
    });
})();
