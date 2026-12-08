<?php

declare(strict_types=1);

namespace FusionGen\Emulators;

use InvalidArgumentException;

/** Immutable console details owned by one concrete emulator definition. */
final class EmulatorConsoleDefinition
{
    public function __construct(
        public readonly string $transport,
        public readonly ?string $uri,
        public readonly string $healthCheckCommand,
        public readonly string $itemDeliveryCommand,
        public readonly string $mailDeliveryCommand,
        public readonly string $characterLevelCommand,
        public readonly bool $characterLevelUsesDelta,
        public readonly string $characterDeleteCommand,
        public readonly int $attachmentsPerMail = 8,
    ) {
        if (
            !in_array($transport, ['soap', 'ra'], true)
            || ($transport === 'soap' && preg_match('/^urn:[A-Za-z0-9_-]+$/', (string) $uri) !== 1)
            || ($transport === 'ra' && $uri !== null)
            || preg_match('/^\.[a-z][a-z ]+$/', $healthCheckCommand) !== 1
            || preg_match('/^[a-z][a-z ]+$/', $itemDeliveryCommand) !== 1
            || preg_match('/^[a-z][a-z ]+$/', $mailDeliveryCommand) !== 1
            || preg_match('/^\.[a-z][a-z ]+$/', $characterLevelCommand) !== 1
            || preg_match('/^\.[a-z][a-z ]+$/', $characterDeleteCommand) !== 1
            || strlen($healthCheckCommand) > 128
            || strlen($characterLevelCommand) > 128
            || strlen($characterDeleteCommand) > 128
            || $attachmentsPerMail < 1
            || $attachmentsPerMail > 12
        ) {
            throw new InvalidArgumentException('Emulator console definition is invalid.');
        }
    }

    public function deleteCharacterCommand(int $guid): string
    {
        if ($guid <= 0) {
            throw new InvalidArgumentException(
                'Character deletion command input is invalid.',
            );
        }

        return $this->characterDeleteCommand . ' ' . $guid;
    }

    public function levelCommand(string $character, int $currentLevel, int $targetLevel): string
    {
        if (
            preg_match('/^[\p{L}\'-]{2,24}$/u', $character) !== 1
            || $currentLevel < 1
            || $targetLevel <= $currentLevel
            || $targetLevel > 255
        ) {
            throw new InvalidArgumentException('Character level command input is invalid.');
        }
        $level = $this->characterLevelUsesDelta
            ? $targetLevel - $currentLevel
            : $targetLevel;

        return $this->characterLevelCommand . ' ' . $character . ' ' . $level;
    }
}
