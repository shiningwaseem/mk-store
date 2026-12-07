<?php
declare(strict_types=1);

return [
    'app' => ['name' => 'Atelier', 'url' => 'https://example.com', 'environment' => 'production', 'debug' => false, 'timezone' => 'Asia/Karachi', 'currency' => 'PKR', 'session_name' => 'atelier_session'],
    'database' => ['host' => 'localhost', 'port' => 3306, 'name' => 'cpanel_database', 'username' => 'cpanel_user', 'password' => 'change-me', 'charset' => 'utf8mb4'],
    'security' => ['upload_max_bytes' => 5242880, 'order_reference_key' => 'replace-with-a-long-random-secret'],
];
