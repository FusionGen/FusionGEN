<?php

declare(strict_types=1);

namespace Modules\Messages\Infrastructure;

final class MessagesConfiguration
{
    public readonly int $messagesPerPage;
    public readonly int $conversationLimit;
    public readonly int $recipientSuggestionLimit;
    public readonly int $titleMaxLength;
    public readonly int $messageMaxLength;
    public readonly int $minimumSendIntervalSeconds;

    /** @param array<string, mixed> $settings */
    public function __construct(array $settings)
    {
        $this->messagesPerPage = $this->bounded($settings, 'messages_per_page', 5, 1, 100);
        $this->conversationLimit = $this->bounded($settings, 'conversation_limit', 100, 10, 500);
        $this->recipientSuggestionLimit = $this->bounded(
            $settings,
            'recipient_suggestion_limit',
            8,
            1,
            20,
        );
        $this->titleMaxLength = $this->bounded($settings, 'title_max_length', 50, 10, 50);
        $this->messageMaxLength = $this->bounded($settings, 'message_max_length', 5_000, 100, 16_000);
        $this->minimumSendIntervalSeconds = $this->bounded(
            $settings,
            'minimum_send_interval_seconds',
            3,
            0,
            300,
        );
    }

    /** @param array<string, mixed> $settings */
    private function bounded(
        array $settings,
        string $key,
        int $default,
        int $minimum,
        int $maximum,
    ): int {
        $value = $settings[$key] ?? null;

        return is_int($value) && $value >= $minimum && $value <= $maximum
            ? $value
            : $default;
    }
}
