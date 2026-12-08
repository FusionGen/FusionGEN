{if isset($assets['vendor/jQuery/jquery.min.js'])}
    <script src="{$assets['vendor/jQuery/jquery.min.js']}"></script>
{/if}
{if isset($assets['vendor/Bootstrap/js/bootstrap.bundle.min.js'])}
    <script src="{$assets['vendor/Bootstrap/js/bootstrap.bundle.min.js']}"></script>
{/if}
{if isset($assets['vendor/OwlCarousel2/js/owl.carousel.min.js'])}
    <script src="{$assets['vendor/OwlCarousel2/js/owl.carousel.min.js']}"></script>
{/if}
{if isset($assets['vendor/MagnificPopup/js/jquery.magnific-popup.min.js'])}
    <script src="{$assets['vendor/MagnificPopup/js/jquery.magnific-popup.min.js']}"></script>
{/if}
{if isset($assets['js/main.js'])}<script src="{$assets['js/main.js']}"></script>{/if}
{if isset($assets['js/tooltip.js'])}<script src="{$assets['js/tooltip.js']}"></script>{/if}
{if $analytics.configured && isset($assets['js/analytics.js'])}
    <script src="{$assets['js/analytics.js']}"></script>
{/if}
{if $hasSlider && isset($assets['js/slider.js'])}<script src="{$assets['js/slider.js']}"></script>{/if}
