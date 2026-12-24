{*
 * Default Theme Series
 * Components / Hero
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}



{if $show_slider && $slider}
    {$slideCount = count($slider)}

    <section
        id="fgen-hero"
        class="fgen-hero carousel carousel-fade mb-4"
        aria-label="{$fgen_lang.featured_content|escape:'html'}"
        data-bs-interval="{$CI->config->item('slider_interval')}"
        data-bs-touch="true"
        data-bs-wrap="true"
    >

        {if $slideCount > 1}
            <div class="carousel-indicators">
                {foreach from=$slider item=slide name=indicators}
                    <button
                        type="button"
                        data-bs-target="#fgen-hero"
                        data-bs-slide-to="{$smarty.foreach.indicators.index}"
                        {if $smarty.foreach.indicators.first}
                            class="active"
                            aria-current="true"
                        {/if}
                        aria-label="{$fgen_lang.slide|escape:'html'} {$smarty.foreach.indicators.iteration}"
                    ></button>
                {/foreach}
            </div>
        {/if}

        <div class="carousel-inner">
            {foreach from=$slider item=slide name=slides}

                {$slideAppearance = ''}

                {$heroSlideNumbers = ['vanilla' => 1, 'tbc' => 2, 'wotlk' => 3, 'cata' => 4, 'mop' => 5]}

                {foreach from=$theme_config.hero_appearances item=appearance}
                    {if !isset($heroSlideNumbers[$appearance])}
                        {continue}
                    {/if}
                    {$appearancePath = "{$fgen_theme_url}assets/images/slides/{$heroSlideNumbers[$appearance]}.webp"}

                    {if $slide.image == $appearancePath}
                        {$slideAppearance = $appearance}
                        {break}
                    {/if}
                {/foreach}

                <div
                    class="carousel-item{if $smarty.foreach.slides.first} active{/if}"
                    {if $slideAppearance}
                        data-fgen-hero-appearance="{$slideAppearance|escape:'html'}"
                    {/if}
                >

                    <div class="fgen-hero-fallback" aria-hidden="true"></div>

                    {if $slide.image}
                        <img
                            class="fgen-hero-image"
                            src="{$slide.image|escape:'html'}"
                            alt=""
                            {if $smarty.foreach.slides.first}
                                fetchpriority="high"
                            {else}
                                loading="lazy"
                            {/if}
                        >
                    {/if}

                    {if $slideAppearance || $slide.header || $slide.body || $slide.footer}
                        <div class="fgen-hero-overlay" aria-hidden="true"></div>
                    {/if}

                    {if $slideAppearance}
                        <img
                            class="fgen-hero-sprite"
                            src="{$fgen_theme_url|escape:'html'}assets/appearances/{$slideAppearance}/images/sprite.webp"
                            alt=""
                            aria-hidden="true"
                            {if !$smarty.foreach.slides.first}
                                loading="lazy"
                            {/if}
                        >
                    {/if}

                    {if $slide.header || $slide.body || $slide.footer}

                        <div class="carousel-caption fgen-hero-caption">

                            {if $slide.header}
                                <h2 class="fgen-hero-title">
                                    {$slide.header|escape:'html'}
                                </h2>
                            {/if}

                            {if $slide.body}
                                <p class="fgen-hero-description">
                                    {$slide.body|escape:'html'}
                                </p>
                            {/if}

                            {if $slide.footer}
                                <p class="fgen-hero-footer">
                                    {$slide.footer|escape:'html'}
                                </p>
                            {/if}

                        </div>
                    {/if}

                </div>
            {/foreach}
        </div>

        {if $slideCount > 1}

            <button
                class="carousel-control-prev"
                type="button"
                data-bs-target="#fgen-hero"
                data-bs-slide="prev"
            >
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">{$fgen_lang.previous|escape:'html'}</span>
            </button>

            <button
                class="carousel-control-next"
                type="button"
                data-bs-target="#fgen-hero"
                data-bs-slide="next"
            >
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">{$fgen_lang.next|escape:'html'}</span>
            </button>

            <button
                type="button"
                class="btn btn-sm fgen-hero-playback"
                aria-label="{$fgen_lang.pause_slideshow|escape:'html'}"
            data-label-pause="{$fgen_lang.pause_slideshow|escape:'html'}"
            data-label-play="{$fgen_lang.play_slideshow|escape:'html'}"
                data-fgen-hero-playback
                hidden
            >
                <i class="fa-solid fa-pause" aria-hidden="true"></i>
            </button>

        {/if}

    </section>
{/if}
