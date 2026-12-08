'use strict';

(() => {
    const slider = document.querySelector('.main-slider');
    if (!slider || typeof window.jQuery !== 'function' || typeof window.jQuery.fn.owlCarousel !== 'function') {
        return;
    }

    const interval = Number.parseInt(slider.dataset.sliderInterval ?? '5000', 10);
    window.jQuery(slider).owlCarousel({
        items: 1,
        nav: true,
        dots: false,
        autoplay: true,
        autoplayTimeout: Number.isFinite(interval) && interval >= 1000 ? interval : 5000,
        animateOut: 'animate__fadeOut',
        animateIn: 'animate__fadeIn',
        loop: false,
        mouseDrag: false,
        touchDrag: true,
        pullDrag: false,
    });
})();
