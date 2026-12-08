<?php

declare(strict_types=1);

use FusionGen\Installation\SqlStatementReader;

require __DIR__ . '/../app/FusionGen/Installation/SqlStatementReader.php';

$reader = new SqlStatementReader();
$statements = $reader->fromString("-- ignored comment\nCREATE TABLE example (value VARCHAR(20));\nINSERT INTO example VALUES ('a; b', \"c; d\"); # ignored\n/* ignored */ SELECT 'final';");

if ($statements !== [
    'CREATE TABLE example (value VARCHAR(20))',
    "INSERT INTO example VALUES ('a; b', \"c; d\")",
    "SELECT 'final'",
]) {
    throw new RuntimeException('Installer SQL parser must preserve quoted semicolons while discarding comments.');
}

echo "SQL statement reader contract passed.\n";
