<?php
// Database settings. Defaults suit XAMPP (user root, empty password).
// You can override with environment variables: SF_DSN, SF_DB_USER, SF_DB_PASS
return [
    'db' => [
        'dsn'  => getenv('SF_DSN') ?: 'mysql:host=127.0.0.1;port=3307;dbname=smartfleet;charset=utf8mb4',
        'user' => getenv('SF_DB_USER') !== false ? getenv('SF_DB_USER') : 'root',
        'pass' => getenv('SF_DB_PASS') !== false ? getenv('SF_DB_PASS') : '',
    ],
    'debug' => getenv('SF_DEBUG') === '1',
];
