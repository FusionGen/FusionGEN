<?php

return [
    'articles_per_page' => [
        'file' => 'Config/News.php',
        'type' => 'integer',
        'label' => 'News.configArticlesPerPage',
        'min' => 1,
        'max' => 50,
    ],
    'excerpt_characters' => [
        'file' => 'Config/News.php',
        'type' => 'integer',
        'label' => 'News.configExcerptCharacters',
        'min' => 100,
        'max' => 5000,
    ],
    'cache_seconds' => [
        'file' => 'Config/News.php',
        'type' => 'integer',
        'label' => 'News.configCacheSeconds',
        'min' => 0,
        'max' => 3600,
    ],
    'rss_limit' => [
        'file' => 'Config/News.php',
        'type' => 'integer',
        'label' => 'News.configRssLimit',
        'min' => 1,
        'max' => 50,
    ],
    'rss_description' => [
        'file' => 'Config/News.php',
        'type' => 'string',
        'label' => 'News.configRssDescription',
        'min' => 0,
        'max' => 500,
    ],
];
