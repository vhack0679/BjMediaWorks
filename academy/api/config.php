<?php
declare(strict_types=1);

/*
|------------------------------------------------------------------------------
| Database Configuration
|------------------------------------------------------------------------------
| Prefer setting these in server environment variables for production.
*/
return [
    'db_host' => getenv('ACADEMY_DB_HOST') ?: 'sql204.infinityfree.com',
    'db_port' => getenv('ACADEMY_DB_PORT') ?: '3306',
    'db_name' => getenv('ACADEMY_DB_NAME') ?: 'if0_35813187_bjmediaworks_academ',
    'db_user' => getenv('ACADEMY_DB_USER') ?: 'if0_35813187',
    'db_pass' => getenv('ACADEMY_DB_PASS') ?: 'BylaRhKYW5Vks',
];
