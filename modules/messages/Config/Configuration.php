<?php

return [
    'messages_per_page' => [
        'file' => 'Config/Messages.php',
        'type' => 'integer',
        'label' => 'Messages.configMessagesPerPage',
        'min' => 1,
        'max' => 100,
    ],
    'conversation_limit' => [
        'file' => 'Config/Messages.php',
        'type' => 'integer',
        'label' => 'Messages.configConversationLimit',
        'min' => 10,
        'max' => 500,
    ],
    'recipient_suggestion_limit' => [
        'file' => 'Config/Messages.php',
        'type' => 'integer',
        'label' => 'Messages.configRecipientSuggestionLimit',
        'min' => 1,
        'max' => 20,
    ],
    'title_max_length' => [
        'file' => 'Config/Messages.php',
        'type' => 'integer',
        'label' => 'Messages.configTitleMaxLength',
        'min' => 10,
        'max' => 50,
    ],
    'message_max_length' => [
        'file' => 'Config/Messages.php',
        'type' => 'integer',
        'label' => 'Messages.configMessageMaxLength',
        'min' => 100,
        'max' => 16_000,
    ],
    'minimum_send_interval_seconds' => [
        'file' => 'Config/Messages.php',
        'type' => 'integer',
        'label' => 'Messages.configMinimumSendInterval',
        'min' => 0,
        'max' => 300,
    ],
];
