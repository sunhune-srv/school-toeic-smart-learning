# sh_php_oop_tools 初始化與部署指南

> 適用專案: `testing_web`  
> 適用版本: `0_0_0`, `0_0_1`  
> 建議主版本: `0_0_1`（含 `validate/request/CORS/CSRF/PDO`）

---

## 1. 目錄與版本規則

建議結構:

```text
backend/
  config/
    config.json
    def_config.json
  core/
    base_init.php
    _bootstrap.php
    api_init.php
    view_init.php
  lib/
    sh_php_oop_tools/
      autoload.php
      0_0_0/sh_php_oop_tools.php
      0_0_1/sh_php_oop_tools.php
```

`autoload.php` 會讀 `config.json`:

```json
{
  "sh_tools_lib_version": "0.0.1"
}
```

轉換規則: `0.0.1` -> `0_0_1`。目錄不存在會 fallback 到 `0_0_0`。

---

## 2. PHP/系統需求

## 2.1 PHP extension

- 必要:
  - `openssl`
  - `json`
- `0_0_1` SQL 必要:
  - `pdo`
  - `pdo_mysql`（MySQL）
  - `pdo_pgsql`（PostgreSQL）
- `0_0_0` SQL 必要:
  - `mysqli`
- 檔案/壓縮建議:
  - `zip`
  - `phar`
- 其他建議:
  - `mbstring`
  - `intl`
  - `curl`

## 2.2 CLI 工具（file class）

- `tar`, `gzip`
- `rar`, `unrar` 或 `7z`

---

## 3. 入口初始化流程

## 3.1 `api.php` / `view.php`

建議都只載入單一 init 入口:

```php
require_once __DIR__ . '/backend/core/api_init.php';
// 或 view_init.php
```

## 3.2 `base_init.php`

順序建議:
1. `sh_php_oop_tools/autoload.php`
2. 第三方 library（PHPMailer、vendor）
3. 專案 bootstrap（`_bootstrap.php`）

---

## 4. Router 共用建立（`_bootstrap.php`）

你目前已使用:

```php
$rt = \ApiBootstrap\make_router($errorLogPath, $opt);
```

`$opt` 常用欄位:

| key | 型態 | 說明 |
|---|---|---|
| `strict_types` | `bool` | Router 設定標記，非 runtime `declare` 切換 |
| `timezone` | `string` | 初始化時區 |
| `session` | `bool` | 是否啟動 session |
| `session_lifetime` | `int` | session 秒數 |
| `display_log` | `bool` | 是否顯示前端錯誤 |
| `install_global_exception_handler` | `bool` | 安裝全域例外處理 |
| `enable_cors` | `bool` | 啟用 CORS middleware |
| `cors_policy` | `array` | CORS 規則 |
| `enable_csrf` | `bool` | 啟用 CSRF middleware |
| `csrf_policy` | `array` | CSRF 規則 |

---

## 5. CORS / CSRF 啟用建議

## 5.1 從 `config.json` 控制開關

```json
{
  "enable_cors": true,
  "enable_csrf": true
}
```

`api.php` / `view.php` 讀取後組成:

```php
$csrf_enable_setting = [
    'enable_cors' => (bool)($config['enable_cors'] ?? false),
    'cors_policy' => [
        'allow_origins' => [],
        'allow_methods' => ['GET','POST','PUT','PATCH','DELETE','OPTIONS'],
        'allow_headers' => ['Content-Type','Authorization','X-CSRF-Token'],
        'allow_credentials' => true,
    ],
    'enable_csrf' => (bool)($config['enable_csrf'] ?? false),
    'csrf_policy' => [
        'methods' => ['POST','PUT','PATCH','DELETE'],
        'header' => 'x-csrf-token',
        'field' => '_csrf',
        'session_key' => 'csrf_token',
        'ttl' => 7200,
        'max_tokens' => 10,
        'consume' => false,
        'fail_status' => 419,
    ],
];
```

## 5.2 重點

- CORS: 控制「哪個 Origin 可以讀回應」。
- CSRF: 控制「後端是否接受該次寫入請求」。
- 兩者用途不同，不能互相替代。

---

## 6. CSRF 多 token（你目前需求）

`0_0_1` 已支援:
- 同一 session 同時存在多個 token
- `max_tokens` 上限（例如 10）
- `ttl` 到期失效（預設 7200 秒）
- `consume=false` 可重複使用；`true` 為一次性

## 6.1 發 token endpoint

```php
$rt->get('/csrf-token', function (): void {
    $token = $this->csrf_token(true); // true = 每次新 token
    \ShTools\http::response_http(
        200,
        ['csrf_token' => $token],
        true,
        ['Cache-Control' => 'no-store']
    );
});
```

## 6.2 前端送 token

- Header: `X-CSRF-Token: <token>`
- 或 body 欄位: `_csrf=<token>`

---

## 7. request/http/Router 分工（`0_0_1`）

- `request`: 請求輸入
  - `get/post/put/patch/delete/options/head`
  - `json/body_raw/header/files/file_list`
  - `segments/full_url/root_url/client_ip`
- `http`: 回應輸出
  - `response_http`
  - `write_header/remove_header`
  - `set_cookie/start_session`
  - `cors_apply`
- `Router`: 路由與 middleware
  - route 註冊
  - longest-prefix dispatch
  - `tail()`
  - `enable_cors/enable_csrf/csrf_token`

---

## 8. SQL 初始化（PDO, `0_0_1`）

## 8.1 MySQL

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
    'mysql'
);
```

## 8.2 PostgreSQL

```php
$db = new \ShTools\sql(
    '127.0.0.1',
    'user',
    'pass',
    'dbname',
    false,
    5432,
    false,
    60,
    5,
    null,
    'pgsql',
    'public'
);
```

兩者都使用 `execute_sql($sql, $params, $types)`，都走 prepared statement。

---

## 9. Apache / php.ini 建議

## 9.1 php.ini

```ini
display_errors = Off
log_errors = On
file_uploads = On
upload_max_filesize = 20M
post_max_size = 40M
zlib.output_compression = Off
```

若使用壓縮外部工具，請確認 `disable_functions` 未禁用:
- `proc_open`
- `shell_exec`

## 9.2 Header 安全建議（可在 Apache 設定）

- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy`
- `Permissions-Policy`
- `Content-Security-Policy`
- `Strict-Transport-Security`（HTTPS）

---

## 10. 上線前檢查清單

1. `config.json` 不放真實密碼（改 env）。
2. `enable_csrf` 對寫入 API 設為 `true`。
3. CORS `allow_origins` 使用白名單，不用 `*`。
4. 若使用 `request::client_ip(true)`，需確認反向代理可信。
5. 若是 HTTPS behind proxy，需正確設定代理標頭與信任邊界。
6. Log 目錄權限可寫且不對外公開。

---

## 11. 文件索引

- API 細節: `doc_sh_php_oop_tools.md`
- 總覽: `README.md`

