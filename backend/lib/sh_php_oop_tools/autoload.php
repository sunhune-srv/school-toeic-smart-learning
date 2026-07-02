<?php
declare(strict_types=1);

// 簡易記錄器：避免依賴尚未載入的工具；不存在則建立目錄
$logDir  = __DIR__ . '/../../logs/sh_php_oop_tools';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
$logFile = $logDir . '/autoload_' . date('Ymd') . '.log';
$log = static function(string $msg) use ($logFile) {
    $ts = date('c');
    @file_put_contents($logFile, "[{$ts}] {$msg}\n", FILE_APPEND);
};

// 預設版本號
$def_version = '0_0_0';

// 讀 config 取得版本，格式 1.0.0 -> 1_0_0；config 缺漏時改讀 def_config，再缺漏才用 $def_version
$version = $def_version;
$configPaths = [
    __DIR__ . '/../../config/config.json',
    __DIR__ . '/../../config/def_config.json',
];

foreach ($configPaths as $configPath) {
    try {
        $json = file_get_contents($configPath);
        if ($json === false) {
            throw new RuntimeException("cannot read config: {$configPath}");
        }

        $cfg = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $verStr = $cfg['sh_tools_lib_version'] ?? '';
        $normalized = str_replace('.', '_', trim((string)$verStr));
        if ($normalized === '') {
            throw new RuntimeException("missing sh_tools_lib_version: {$configPath}");
        }

        $version = $normalized;
        break;
    } catch (Throwable $e) {
        $log("version read failed: " . $e->getMessage());
    }
}

$baseDir    = __DIR__;
$versionDir = $baseDir . '/' . $version;

// 指定版本不存在時，回退到 0_0_0
if (!is_dir($versionDir)) {
    $log("version dir not found: {$versionDir}; fallback to {$def_version}");
    $version     = $def_version;
    $versionDir  = $baseDir . '/' . $version;
}

try {
    if (!is_dir($versionDir)) {
        throw new RuntimeException("fallback dir not found: {$versionDir}");
    }

    $files = glob($versionDir . '/*.php');
    if (!$files) {
        throw new RuntimeException("no php files in {$versionDir}");
    }

    sort($files, SORT_STRING);
    foreach ($files as $file) {
        require_once $file;
    }
} catch (Throwable $e) {
    $log("autoload failed: " . $e->getMessage());
    throw $e; // 保持原本的 500 行為，但有 log 可查
}
