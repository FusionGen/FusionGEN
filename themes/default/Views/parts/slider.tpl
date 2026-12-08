<section id="section-slider" class="section section-text-slider visible" slider="homepage">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-12">
                <div id="slider" class="slider">
                    <div class="main-slider owl-carousel fluxslider" data-slider-interval="{$sliderInterval}">
                        {foreach $slides as $slide}
                            <div class="surface">
                                {if $slide.link}<a href="{$slide.link}" class="caption">{else}<div class="caption">{/if}
                                    {if $slide.header}<span>{$slide.header}</span>{/if}
                                    {if $slide.body}<i>{$slide.body}</i>{/if}
                                    {if $slide.footer}<p>{$slide.footer}</p>{/if}
                                {if $slide.link}</a>{else}</div>{/if}
                            </div>
                        {/foreach}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
