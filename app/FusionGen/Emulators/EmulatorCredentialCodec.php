<?php

namespace FusionGen\Emulators;

use Throwable;

/** Encodes and verifies account credentials according to one emulator definition. */
final class EmulatorCredentialCodec
{
    public function __construct(
        private readonly EmulatorAccountDefinition $definition,
        private readonly Srp6CredentialCodec $srp6 = new Srp6CredentialCodec(),
        private readonly MangosSrp6HexCredentialCodec $mangosSrp6 = new MangosSrp6HexCredentialCodec(),
    ) {
    }

    /** @return array<string, string> */
    public function create(string $username, string $password): array
    {
        if ($this->definition->scheme === AccountPasswordScheme::ShaPassHash) {
            return [
                $this->definition->passwordColumn => strtoupper(sha1(
                    strtoupper($username) . ':' . strtoupper($password),
                )),
            ];
        }

        $credentials = $this->definition->scheme
            === AccountPasswordScheme::MangosSrp6Hex
            ? $this->mangosSrp6->create($username, $password)
            : $this->srp6->create($username, $password);

        return [
            $this->definition->passwordColumn => $credentials['verifier'],
            $this->saltColumn() => $credentials['salt'],
        ];
    }

    /** @param array<string, mixed> $record */
    public function matches(array $record, string $username, string $password): bool
    {
        $stored = $record[$this->definition->passwordColumn] ?? null;
        if (!is_string($stored)) {
            return false;
        }

        try {
            if ($this->definition->scheme === AccountPasswordScheme::ShaPassHash) {
                return hash_equals(
                    strtolower($stored),
                    sha1(strtoupper($username) . ':' . strtoupper($password)),
                );
            }

            $salt = $record[$this->saltColumn()] ?? null;
            if (!is_string($salt)) {
                return false;
            }

            if (
                $this->definition->scheme
                === AccountPasswordScheme::MangosSrp6Hex
            ) {
                return $this->mangosSrp6->matches(
                    $username,
                    $password,
                    $salt,
                    $stored,
                );
            }

            return hash_equals(
                $stored,
                $this->srp6->create($username, $password, $salt)['verifier'],
            );
        } catch (Throwable) {
            return false;
        }
    }

    private function saltColumn(): string
    {
        return $this->definition->saltColumn
            ?? throw new \LogicException(
                'The configured SRP-6 account definition has no salt column.',
            );
    }
}
