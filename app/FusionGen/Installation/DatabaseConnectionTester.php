<?php

namespace FusionGen\Installation;

use Config\Database;
use Throwable;

/** Tests a supplied CI4 connection definition before any local file is written. */
final class DatabaseConnectionTester
{
    /** @param array<string, mixed> $connection */
    public function test(array $connection): DatabaseConnectionResult
    {
        $connection += [
            'DBDriver' => 'MySQLi',
            'DBDebug' => false,
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'strictOn' => true,
            'pConnect' => false,
        ];

        $database = null;
        try {
            $database = Database::connect($connection, false);
            $database->initialize();
            $database->getVersion();

            return DatabaseConnectionResult::connected();
        } catch (Throwable $exception) {
            log_message('error', 'Installer database connection test failed: {message}', ['message' => $exception->getMessage()]);

            return DatabaseConnectionResult::failed($this->classify($exception));
        } finally {
            $database?->close();
        }
    }

    private function classify(Throwable $exception): DatabaseConnectionFailure
    {
        $codes = [];
        $messages = [];
        do {
            $codes[] = (int) $exception->getCode();
            $messages[] = strtolower($exception->getMessage());
            $exception = $exception->getPrevious();
        } while ($exception instanceof Throwable);

        $message = implode(' ', $messages);
        if (in_array(1049, $codes, true) || str_contains($message, 'unknown database')) {
            return DatabaseConnectionFailure::DatabaseMissing;
        }
        if (in_array(1044, $codes, true) || str_contains($message, 'access denied for user') && str_contains($message, 'to database')) {
            return DatabaseConnectionFailure::DatabaseAccessDenied;
        }
        if (in_array(1045, $codes, true) || str_contains($message, 'access denied for user')) {
            return DatabaseConnectionFailure::CredentialsRejected;
        }
        if (
            in_array(2005, $codes, true)
            || str_contains($message, 'php_network_getaddresses')
            || str_contains($message, 'getaddrinfo failed')
            || str_contains($message, 'unknown mysql server host')
        ) {
            return DatabaseConnectionFailure::HostNotFound;
        }
        if (in_array(1040, $codes, true) || in_array(1203, $codes, true)) {
            return DatabaseConnectionFailure::ConnectionLimitReached;
        }
        if (
            array_intersect([2002, 2003, 2006, 2013], $codes) !== []
            || str_contains($message, 'connection refused')
            || str_contains($message, 'no connection could be made')
            || str_contains($message, 'timed out')
            || str_contains($message, "can't connect")
        ) {
            return DatabaseConnectionFailure::ServerUnavailable;
        }

        return DatabaseConnectionFailure::Unknown;
    }
}
