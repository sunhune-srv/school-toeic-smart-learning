<?php
declare(strict_types=1);

// API 入口初始化：先做共用載入，再把 backend/api 下的函式檔案全部載入。
require_once __DIR__ . '/base_init.php';

$rootDir = \dirname(__DIR__, 2);
$apiFiles = \glob($rootDir . '/backend/api/*.php') ?: [];
\sort($apiFiles, \SORT_STRING);

foreach ($apiFiles as $apiFile) {
    // 目前 API 採 namespaced function，因此需要在入口時一次載入。
    require_once $apiFile;
}
