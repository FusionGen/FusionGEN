/*
 * Default Theme Series
 * Hero / Carousel Controls
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    const hero = document.getElementById("fgen-hero");

    if (!hero) {
        return;
    }

    // Artwork loading is independent of carousel playback.

    function updateArtwork(image) {
        const loaded = image.complete && image.naturalWidth > 0;

        image.classList.toggle("is-loaded", loaded);
    }

    hero.querySelectorAll(
        ".fgen-hero-image, .fgen-hero-sprite"
    ).forEach(image => {
        image.addEventListener("load", () => {
            updateArtwork(image);
        });

        image.addEventListener("error", () => {
            image.classList.remove("is-loaded");
        });

        updateArtwork(image);
    });

    if (typeof bootstrap === "undefined") {
        return;
    }

    if (hero.querySelectorAll(".carousel-item").length < 2) {
        return;
    }

    const playback = hero.querySelector("[data-fgen-hero-playback]");
    const icon = playback?.querySelector("i");
    const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const configuredInterval = Number(hero.dataset.bsInterval);

    const carousel = bootstrap.Carousel.getOrCreateInstance(hero, {
        interval: configuredInterval > 0 ? configuredInterval : 5000,
        ride: false,
        pause: false,
        keyboard: true,
        touch: true,
        wrap: true
    });

    let playing = !motion.matches;
    let hovered = false;
    let focused = false;

    function updatePlayback() {
        if (playing && !hovered && !focused && !document.hidden) {
            carousel.cycle();
        } else {
            carousel.pause();
        }

        if (playback) {
            playback.setAttribute(
                "aria-label",
                playing ? playback.dataset.labelPause : playback.dataset.labelPlay
            );

            if (icon) {
                icon.classList.toggle("fa-pause", playing);
                icon.classList.toggle("fa-play", !playing);
            }
        }
    }

    if (playback) {
        playback.hidden = false;

        playback.addEventListener("click", () => {
            playing = !playing;
            updatePlayback();
        });
    }

    hero.addEventListener("mouseenter", () => {
        hovered = true;
        updatePlayback();
    });

    hero.addEventListener("mouseleave", () => {
        hovered = false;
        updatePlayback();
    });

    hero.addEventListener("focusin", () => {
        focused = true;
        updatePlayback();
    });

    hero.addEventListener("focusout", (event) => {
        focused = hero.contains(event.relatedTarget);
        updatePlayback();
    });

    motion.addEventListener("change", (event) => {
        if (event.matches) {
            playing = false;
        }

        updatePlayback();
    });

    document.addEventListener("visibilitychange", updatePlayback);

    updatePlayback();
});
