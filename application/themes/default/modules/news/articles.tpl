{*
 * Default Theme Series
 * Modules / News Articles
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}
{include file="{$theme_path}views/language.tpl"}

{strip}

	{* is single? *}
	{$is_single = !isset($single)}


	<div class="news-header">
		<div class="row">
			<div class="col-sm-12">
				{if $is_single}
					<a href="{$url|escape:'html'}news" class="nice_button rounded" title="See all news">See all news</a>
				{else}
					<h3 class="header-text" title="News">News</h3>
				{/if}
			</div>
		</div>
	</div>

	{foreach from=$articles key=key item=article}
		{* Check for read more *}
		{if !$is_single && $article.content|strip_tags|count_characters >= 255}
			{$article.readMore = true}
		{/if}

		<article class="pagebody news-article">

			<div class="row">
				{if $article.type == '1'}
					{if count($article.type_content) >= 2}
						<div class="col-md-12 col-lg-4" thumbnail>
							<div id="news-carousel-{$article.id|escape:'html'}" class="carousel slide news-carousel" data-bs-ride="carousel"
								data-bs-interval="false" data-bs-wrap="false" data-bs-touch="true">

								<div class="carousel-indicators">
									{foreach from=$article.type_content item=image name=slides}
										<button type="button" data-bs-target="#news-carousel-{$article.id|escape:'html'}"
											data-bs-slide-to="{$smarty.foreach.slides.index}" {if $smarty.foreach.slides.first}
											class="active" aria-current="true" {/if} aria-label="{$fgen_lang.slide|escape:'html'} {$smarty.foreach.slides.iteration}">
										</button>
									{/foreach}
								</div>

								<div class="carousel-inner">
									{foreach from=$article.type_content item=image name=images}
										<div class="carousel-item{if $smarty.foreach.images.first} active{/if}">
											<figure class="article-thumbnail">
												<img src="{$image_path|regex_replace:'~application/themes/[^/]+/assets/images/$~':''|escape:'html'}uploads/news/{$image|escape:'html'}" class="d-block w-100" alt="">
											</figure>
										</div>
									{/foreach}
								</div>
							</div>
						</div>
					{else}
						<div class="col-md-12 col-lg-4" thumbnail>
							<figure class="article-thumbnail">
								<img src="{$image_path|regex_replace:'~application/themes/[^/]+/assets/images/$~':''|escape:'html'}uploads/news/{$article.type_content[0]|escape:'html'}" width="100%" height="auto" alt="">
							</figure>
						</div>
					{/if}
				{elseif $article.type == '2'}
					<div class="article-thumbnail"><iframe title="{$article.headline|escape:'html'}" src="{$article.type_content|escape:'html'}" width="100%" height="100%"
							allowfullscreen></iframe></div>
				{/if}

				<div class="col-md-12 {if $article.type == '0'}col-lg-12{else}col-lg-8{/if}">
					<div class="article-head">
						<div class="article-title text-ellipsis"><a href="{$url|escape:'html'}news/view/{$article.id|escape:'html'}"
								title="{$article.headline|escape:'html'}">{$article.headline|escape:'html'}</a></div>
						<div class="article-metadata">{lang("posted_by", "news")} <a href="{$url|escape:'html'}profile/{$article.author_id|escape:'html'}"
								data-tip="{lang('view_profile', 'news')|escape:'html'}">{$article.author|escape:'html'}</a>,{" "}
							{lang("on", "news")}{" "}{$article.date}
							{if $is_single && $article.comments != -1} - <a {$article.link}
								{$article.comments_button_id}>{lang("comments", "news")} {$article.comments}</a>{/if}</div>
					</div>

					{if $is_single}<div class="divider"></div>{/if}

					<div class="article-body">
						<div class="article-content">{$article.content}</div>
					</div>

					{if isset($article.readMore)}
						<div class="article-foot">
							<a href="{$url|escape:'html'}news/view/{$article.id|escape:'html'}" class="nice_button btn-readmore rounded"
								title="{lang("read_more", "news")|escape:'html'}">{lang("read_more", "news")}</a>
						</div>
					{/if}
				</div>
			</div>
		</article>

		{if $is_single && $article.comments != -1}<div class="news-comments" {$article.comments_id}></div>{/if}
	{/foreach}

	{if $pagination}{$pagination}{/if}

{/strip}
