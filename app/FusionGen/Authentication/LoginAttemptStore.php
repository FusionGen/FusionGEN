<?php

namespace FusionGen\Authentication;

interface LoginAttemptStore
{
    public function find(string $ipHash): ?LoginAttempt;

    public function save(string $ipHash, LoginAttempt $attempt): void;

    public function remove(string $ipHash): void;
}
