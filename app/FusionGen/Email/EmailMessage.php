<?php

namespace FusionGen\Email;

use InvalidArgumentException;

/** Immutable, plain-text notification input for a FusionGEN email template. */
final class EmailMessage
{
    public function __construct(
        public readonly string $recipient,
        public readonly string $subject,
        public readonly string $username,
        public readonly string $message,
        public readonly int $templateId,
        public readonly ?int $accountId = null,
        public readonly ?string $actionUrl = null,
        public readonly string $actionLabel = '',
        public readonly string $locale = 'en',
    ) {
        if (
            strlen($recipient) > 254
            || !filter_var($recipient, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException('Email recipient is invalid.');
        }
        if (
            trim($subject) === ''
            || mb_strlen($subject) > 255
            || preg_match('/[\r\n]/', $subject) === 1
            || trim($username) === ''
            || mb_strlen($username) > 64
            || $message === ''
            || strlen($message) > 32_768
            || $templateId <= 0
        ) {
            throw new InvalidArgumentException('Email message is invalid.');
        }
        if ($accountId !== null && $accountId <= 0) {
            throw new InvalidArgumentException('Email account ID is invalid.');
        }
        if ($actionUrl !== null) {
            try {
                $scheme = strtolower((string) parse_url($actionUrl, PHP_URL_SCHEME));
            } catch (\ValueError) {
                throw new InvalidArgumentException('Email action URL is invalid.');
            }
            if (
                !filter_var($actionUrl, FILTER_VALIDATE_URL)
                || !in_array($scheme, ['http', 'https'], true)
                || trim($actionLabel) === ''
                || mb_strlen($actionLabel) > 128
            ) {
                throw new InvalidArgumentException('Email action URL is invalid.');
            }
        }
        if (!in_array($locale, ['en', 'fr', 'es', 'ro', 'de'], true)) {
            throw new InvalidArgumentException('Email locale is invalid.');
        }
    }
}
