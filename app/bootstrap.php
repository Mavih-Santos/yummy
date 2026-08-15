<?php
declare(strict_types=1);

require_once __DIR__ . '/config/env.php';
loadEnvFile(dirname(__DIR__) . '/.env');

$timezone = envValue('APP_TIMEZONE', 'America/Sao_Paulo') ?: 'America/Sao_Paulo';
date_default_timezone_set($timezone);

$debug = envBool('APP_DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Api.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/InventoryService.php';
require_once __DIR__ . '/services/ProductService.php';
require_once __DIR__ . '/services/OrderService.php';
require_once __DIR__ . '/services/DashboardService.php';

startYummySession();
