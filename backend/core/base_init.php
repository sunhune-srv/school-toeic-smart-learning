<?php
declare(strict_types=1);

// 共用基礎初始化：API 與 View 都先經過這裡，避免重複載入相同依賴。
$rootDir = \dirname(__DIR__, 2);

// 先載入基礎工具與第三方套件，再載入專案層 bootstrap。
require_once $rootDir . '/backend/lib/sh_php_oop_tools/autoload.php';
require_once $rootDir . '/backend/lib/PHPMailer/src/PHPMailer.php';
require_once $rootDir . '/backend/lib/PHPMailer/src/SMTP.php';
require_once $rootDir . '/backend/lib/PHPMailer/src/Exception.php';
require_once $rootDir . '/backend/lib/vendor/autoload.php';
require_once __DIR__ . '/_bootstrap.php';

$rateLimitFallback = __DIR__ . '/rate_limit.php';
if (!function_exists('\\ApiBootstrap\\rate_protected') && is_file($rateLimitFallback)) {
    require_once $rateLimitFallback;
}
