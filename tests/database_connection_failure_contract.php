<?php

declare(strict_types=1);

use FusionGen\Installation\DatabaseConnectionFailure;
use FusionGen\Installation\DatabaseConnectionTester;

require __DIR__ . '/../app/FusionGen/Installation/DatabaseConnectionFailure.php';
require __DIR__ . '/../app/FusionGen/Installation/DatabaseConnectionResult.php';
require __DIR__ . '/../app/FusionGen/Installation/DatabaseConnectionTester.php';

$classify = new ReflectionMethod(DatabaseConnectionTester::class, 'classify');
$tester = new DatabaseConnectionTester();
$cases = [
    1045 => DatabaseConnectionFailure::CredentialsRejected,
    1049 => DatabaseConnectionFailure::DatabaseMissing,
    1044 => DatabaseConnectionFailure::DatabaseAccessDenied,
    2005 => DatabaseConnectionFailure::HostNotFound,
    2002 => DatabaseConnectionFailure::ServerUnavailable,
    1040 => DatabaseConnectionFailure::ConnectionLimitReached,
];

foreach ($cases as $code => $expected) {
    $actual = $classify->invoke($tester, new RuntimeException('Connection failed.', $code));
    if ($actual !== $expected) {
        throw new RuntimeException('Database connection failure classification is incorrect for MySQL error ' . $code . '.');
    }
}

echo 'Database connection failure contract passed.' . PHP_EOL;
