<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

/** Encodes high-entropy selector/validator pairs without credential material. */
final class RememberMeTokenCodec
{
    private const SELECTOR_BYTES = 18;
    private const VALIDATOR_BYTES = 32;

    /** @return array{cookie: string, selectorHash: string, validatorHash: string} */
    public function generate(): array
    {
        $selector = random_bytes(self::SELECTOR_BYTES);
        $validator = random_bytes(self::VALIDATOR_BYTES);

        return [
            'cookie' => $this->encode($selector) . '.' . $this->encode($validator),
            'selectorHash' => hash('sha256', $selector),
            'validatorHash' => hash('sha256', $validator),
        ];
    }

    /** @return array{selectorHash: string, validatorHash: string}|null */
    public function decode(string $cookie): ?array
    {
        if (strlen($cookie) > 128 || substr_count($cookie, '.') !== 1) {
            return null;
        }

        [$selector, $validator] = explode('.', $cookie, 2);
        $selector = $this->decodePart($selector, self::SELECTOR_BYTES);
        $validator = $this->decodePart($validator, self::VALIDATOR_BYTES);
        if ($selector === null || $validator === null) {
            return null;
        }

        return [
            'selectorHash' => hash('sha256', $selector),
            'validatorHash' => hash('sha256', $validator),
        ];
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function decodePart(string $value, int $expectedLength): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_-]+$/D', $value)) {
            return null;
        }

        $padding = (4 - strlen($value) % 4) % 4;
        $decoded = base64_decode(
            strtr($value, '-_', '+/') . str_repeat('=', $padding),
            true,
        );

        return is_string($decoded) && strlen($decoded) === $expectedLength
            ? $decoded
            : null;
    }
}
