<?php
declare(strict_types=1);

$configPath = dirname(__DIR__) . '/config/config.php';
if (!is_file($configPath)) { http_response_code(503); exit('Setup required. Copy config/config.example.php to config/config.php and configure the database.'); }
$config = require $configPath;
$GLOBALS['config'] = $config;
date_default_timezone_set($config['app']['timezone'] ?? 'UTC');
ini_set('display_errors', ($config['app']['debug'] ?? false) ? '1' : '0');
ini_set('log_errors', '1');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['app']['session_name'] ?? 'store_session');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}
require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/classes/Storefront.php';
require_once dirname(__DIR__) . '/classes/Cart.php';
require_once dirname(__DIR__) . '/classes/OrderService.php';
require_once dirname(__DIR__) . '/classes/TaxCalculator.php';
require_once dirname(__DIR__) . '/classes/ProductCsv.php';
Database::configure($config['database']);
