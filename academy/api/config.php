<?php
declare(strict_types=1);

/*
|------------------------------------------------------------------------------
| Database Configuration
|------------------------------------------------------------------------------
| Prefer setting these in server environment variables for production.
*/
$dbHost = trim((string)(getenv('ACADEMY_DB_HOST') ?: 'sql204.infinityfree.com'));
$dbPort = trim((string)(getenv('ACADEMY_DB_PORT') ?: '3306'));
$dbName = trim((string)(getenv('ACADEMY_DB_NAME') ?: 'if0_35813187_bjmediaworks_academy'));
$dbUser = trim((string)(getenv('ACADEMY_DB_USER') ?: 'if0_35813187'));
$dbPass = (string)(getenv('ACADEMY_DB_PASS') ?: 'BylaRhKYW5Vks');

return [
    'db_host' => $dbHost,
    'db_port' => $dbPort,
    'db_name' => $dbName,
    'db_user' => $dbUser,
    'db_pass' => $dbPass,
];
