# sh_php_oop_tools

`ShTools` 個人框架主 lib。此目錄目前維護兩個版本：
- `0_0_0`（舊版，MySQLi）
- `0_0_1`（新版，新增 `validate`/`request`/CSRF/CORS，SQL 改為 PDO 並支援 MySQL + PostgreSQL）

## 版本與載入

| 項目 | 說明 |
|---|---|
| 版本設定來源 | `backend/config/config.json` 的 `sh_tools_lib_version` |
| 格式 | `0.0.1` 會轉成資料夾 `0_0_1` |
| 載入檔 | `backend/lib/sh_php_oop_tools/autoload.php` |
| fallback | 指定版本不存在時回退 `0_0_0` |

```php
require_once __DIR__ . '/backend/lib/sh_php_oop_tools/autoload.php';
```

## 環境需求

- PHP `8.2+`
- 必要 extension:
  - `openssl`
  - `json`
- 依功能選配:
  - SQL: `pdo`, `pdo_mysql`, `pdo_pgsql`（`0_0_1`）
  - 舊版 SQL: `mysqli`（`0_0_0`）
  - 壓縮: `zip`, `phar`
  - 字串處理: `mbstring`, `intl`
  - 郵件/HTTP: `curl`
- CLI 工具（file 壓縮相關）:
  - `tar`, `gzip`
  - `rar`, `unrar` 或 `7z`

## 類別總覽（含版本）

| class | 主要用途 | 可用版本 |
|---|---|---|
| `ShTools\validate` | 輸入驗證與轉型（bool 回傳 + try/catch-safe） | `0_0_1` |
| `ShTools\def` | 通用工具（舊 API 相容層） | `0_0_0`, `0_0_1` |
| `ShTools\request` | 請求讀取（method/header/query/post/json/files/url） | `0_0_1` |
| `ShTools\http` | 回應輸出、cookie/session、CORS header | `0_0_0`, `0_0_1` |
| `ShTools\file` | 檔案/目錄/上傳/下載/壓縮解壓 | `0_0_0`, `0_0_1` |
| `ShTools\secure` | RSA/AES/密碼雜湊/TOTP/CSRF | `0_0_0`, `0_0_1`（TOTP/CSRF 為 `0_0_1`） |
| `ShTools\sql` | DB 操作、交易、鎖表、schema 讀取 | `0_0_0`, `0_0_1`（底層不同） |
| `ShTools\log` | JSON log | `0_0_0`, `0_0_1` |
| `ShTools\discord` | Discord webhook | `0_0_0`, `0_0_1` |
| `ShTools\zoho_mail` | Zoho mail helper | `0_0_0`, `0_0_1` |
| `ShTools\Router` | 路由派發（含 CORS/CSRF middleware） | `0_0_0`, `0_0_1`（`0_0_1` 增強） |
| `ShTools\viewer_token` | 文件存取 token | `0_0_0`, `0_0_1` |

## 快速開始

### 1) 建立 Router（含 CORS/CSRF）

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/lib/sh_php_oop_tools/autoload.php';

$rt = new \ShTools\Router([
    'error_log' => __DIR__ . '/backend/logs/php-error.log',
    'timezone' => 'Asia/Taipei',
    'session' => true,
    'session_lifetime' => 7200,
]);

$rt->enable_cors([
    'allow_origins' => ['https://app.example.com'],
    'allow_methods' => ['GET','POST','PUT','PATCH','DELETE','OPTIONS'],
    'allow_headers' => ['Content-Type','Authorization','X-CSRF-Token'],
    'allow_credentials' => true,
]);

$rt->enable_csrf([
    'methods' => ['POST','PUT','PATCH','DELETE'],
    'header' => 'x-csrf-token',
    'field' => '_csrf',
    'ttl' => 7200,
    'max_tokens' => 10,
]);

$rt->get('/csrf-token', function (): void {
    \ShTools\http::response_http(200, ['csrf_token' => $this->csrf_token(true)]);
});

$rt->post('/ping', function (): void {
    \ShTools\http::response_http(200, ['ok' => true]);
});

$rt->dispatch();
```

### 2) SQL（`0_0_1` / PDO）

```php
$db = new \ShTools\sql(
    '127.0.0.1',
    'user',
    'pass',
    'dbname',
    false,
    3306,
    false,
    60,
    5,
    null,
    'mysql'   // 或 'pgsql'
);

$rows = $db->execute_sql('SELECT * FROM users WHERE id = ?', [123], 'i');
```

## 安全注意（重要）

- `config.json` 不應存放真實帳密；請改用環境變數或機密管理服務。
- `request::client_ip(true)` 與 `request::is_https()` 牽涉 proxy header 信任，僅在可信反向代理環境使用。
- `secure::csrf_token_from_request()` 預設會嘗試 query 參數；若要避免 URL 洩漏 token，請只用 header / body。
- 上線建議固定:
  - `enable_csrf = true`
  - `enable_cors = true` 且 `allow_origins` 使用白名單，不要 `*`

## 詳細文件

- API 全說明（含 public function 與版本標註）: `doc_sh_php_oop_tools.md`
- 初始化與部署指南: `INIT_sh_php_oop_tools.md`

