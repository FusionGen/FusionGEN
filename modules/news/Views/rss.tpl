<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
    <channel>
        <title>{$title}</title>
        <link>{$homeUrl}</link>
        <description>{$description}</description>
        <language>{$language}</language>
        <lastBuildDate>{$lastBuildDate}</lastBuildDate>
        <generator>FusionGEN</generator>
        <atom:link href="{$feedUrl}" rel="self" type="application/rss+xml" />
        {foreach $articles as $article}
            <item>
                <title>{$article.headline}</title>
                <link>{$article.url}</link>
                <guid isPermaLink="true">{$article.url}</guid>
                <description>{$article.description}</description>
                <pubDate>{$article.publishedAt}</pubDate>
                <dc:creator>{$article.author}</dc:creator>
            </item>
        {/foreach}
    </channel>
</rss>
