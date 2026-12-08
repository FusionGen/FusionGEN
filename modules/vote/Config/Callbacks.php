<?php

return [
    'xtremetop100' => [
        'site_host' => 'xtremetop100.com',
        'callback_host' => 'xtremetop100.com',
        'method' => 'GET',
        'account_source' => 'query',
        'account_parameter' => 'custom',
        'link_mode' => 'query',
        'link_parameter' => 'postback',
    ],
    'topg' => [
        'site_host' => 'topg.org',
        'callback_host' => 'monitor.topg.org',
        'method' => 'GET',
        'account_source' => 'query',
        'account_parameter' => 'p_resp',
        'link_mode' => 'path_suffix',
        'link_parameter' => '',
    ],
    'topserver' => [
        'site_host' => 'topserver.live',
        'callback_host' => 'callback.topserver.live',
        'method' => 'POST',
        'account_source' => 'query',
        'account_parameter' => 'reward',
        'link_mode' => 'path_segment',
        'link_parameter' => '',
    ],
    'top100arena' => [
        'site_host' => 'top100arena.com',
        'callback_host' => 'api.top100arena.com',
        'method' => 'POST',
        'account_source' => 'body',
        'account_parameter' => 'postback',
        'link_mode' => 'query',
        'link_parameter' => 'incentive',
    ],
];
