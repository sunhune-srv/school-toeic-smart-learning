# Rate Limit、Abuse Gate 與 Upload Token 設計

此文件說明 `testing_web` 目前內建的限流、暫時封鎖、Turnstile 與上傳 token helper。

## 啟用位置

設定檔：

```txt
backend/config/config.json
```

預設範本：

```txt
backend/config/def_config.json
```

正式環境請把 `def_config.json` 複製成 `config.json` 後再調整。`config.json` 已由 `.gitignore` 忽略，不應提交。

## 相關程式檔案

| 檔案 | 用途 |
|---|---|
| `public/api.php` | public DocumentRoot 模式的 API wrapper，載入根目錄 `api.php` |
| `public/view.php` | public DocumentRoot 模式的 View wrapper，載入根目錄 `view.php` |
| `public/.htaccess` | public 模式 rewrite，將 `/api/*` 導向 `api.php`，其他導向 `view.php` |
| `api.php` | API route 註冊；使用 `make_api_router()` 時未指定 policy 會自動套 default rate |
| `backend/core/_bootstrap.php` | rate、abuse、Turnstile、upload session helper 的實作位置 |
| `backend/config/def_config.json` | rate/Turnstile/HSTS 預設設定範本 |
| `backend/config/config.json` | 正式環境實際設定；放 Turnstile token、rate 開關與各 policy |

## Runtime 與 Log 目錄

Runtime 是系統做即時判斷用的狀態，不是稽核紀錄。

| 路徑 | 用途 |
|---|---|
| `backend/runtime/rate_limit/` | token bucket / fixed window counter 狀態 |
| `backend/runtime/abuse/` | ban IP、風險分數、暫時阻擋狀態 |
| `backend/runtime/upload_sessions/` | `upload_id` / `upload_token` 的 server-side 狀態 |

Log 是事後追查用的紀錄。

| 路徑 | 用途 |
|---|---|
| `backend/logs/rate_limit/` | 觸發 rate limit 的事件 |
| `backend/logs/security/` | suspicious path、ban 建立、abuse score 變化 |
| `backend/logs/upload/` | upload session 建立、完成、取消 |
| `backend/logs/request/` | request finished 紀錄 |

不要把 token、Cookie、Authorization 或密碼寫進 log。框架會透過 `sanitize_context()` 遮罩常見敏感 key。

## 基本設定

```json
{
  "rate_limit": {
    "enabled": true,
    "default_policy": "default",
    "identity": {
      "trust_cf_connecting_ip": false,
      "client_cookie": "tw_client_id"
    }
  }
}
```

欄位說明：

| 欄位 | 說明 |
|---|---|
| `enabled` | 是否啟用 rate limit 與 hard abuse gate |
| `default_policy` | 未特別指定時使用哪個 policy |
| `trust_cf_connecting_ip` | 是否信任 `CF-Connecting-IP` 作為真實 IP |
| `client_cookie` | 未登入 browser 可使用的匿名 client id cookie 名稱 |

如果開啟 `trust_cf_connecting_ip`，origin server 必須禁止繞過 Cloudflare 直接訪問，否則攻擊者可能偽造 header。

## Policy 類型

### Token Bucket

適合一般 API，允許短時間尖峰，但限制長時間平均速率。

```json
"default": {
  "enabled": true,
  "type": "token_bucket",
  "identifier": "client",
  "capacity": 120,
  "refill_per_sec": 2,
  "cost": 1,
  "on_limit": "reject"
}
```

意思是最多累積 120 個 token，每秒補 2 個 token，每次 request 消耗 1 個。

### Fixed Window

適合登入、寄信、建立上傳任務等敏感操作。

```json
"login": {
  "enabled": true,
  "type": "fixed_window",
  "identifier": "ip",
  "window_sec": 600,
  "max_requests": 20,
  "on_limit": "turnstile"
}
```

意思是同一個 identifier 在 600 秒內最多 20 次。

## Identifier

| identifier | 使用情境 |
|---|---|
| `ip` | 外層防濫用，適合明顯攻擊與掃描 |
| `client` | 優先 session，其次匿名 cookie，最後退回 IP |
| `session` | 登入後或有 session 的 browser API |
| `user` | 登入後以 `$_SESSION['user_id']` 或 `$_SESSION['uid']` 為主 |
| `api_key` | 使用 `X-API-Key` 或 `Authorization` 的機器 API |

共用公網 IP 場景不要只靠 `ip`。學校、公司、宿舍 NAT 都可能讓很多人共用同一 IP。

## Route 使用方式

### 預設保護

`api.php` 現在使用 `ApiBootstrap\make_api_router()`。未特別指定的 route 會自動套用 `default_policy`。

```php
$rt->post('/api_test', function (): void {
    \ex_data\test();
});
```

上面等同使用 `default` policy。

### 指定 policy

```php
$rt->post('/login', \ApiBootstrap\rate_protected('login', function (): void {
    // login logic
}));
```

### 不套 route-level rate

```php
$rt->get('/health', \ApiBootstrap\rate_protected(false, function (): void {
    \ShTools\http::response_http(200, ['status' => true], true);
}));
```

或：

```php
$rt->get('/health', \ApiBootstrap\rate_protected('none', function (): void {
    \ShTools\http::response_http(200, ['status' => true], true);
}));
```

`none` 只跳過 route-level rate。它不會跳過 hard abuse gate、CSRF、auth 或其他安全檢查。

## Turnstile

設定：

```json
"turnstile": {
  "enabled": true,
  "public_token": "你的 site key",
  "private_token": "你的 secret key",
  "verify_url": "https://challenges.cloudflare.com/turnstile/v0/siteverify",
  "timeout_sec": 5,
  "clearance_ttl": 3600
}
```

policy 的 `on_limit` 可設成：

```json
"on_limit": "turnstile"
```

觸發時 API 會回：

```json
{
  "status": false,
  "code": "TURNSTILE_REQUIRED",
  "sitekey": "...",
  "request_id": "..."
}
```

前端應顯示 Turnstile widget，取得 token 後送回後端，由後端呼叫：

```php
$result = \ApiBootstrap\verify_turnstile_token($token, \ApiBootstrap\client_ip());
```

驗證成功後，建議你在自己的 session 或 signed cookie 內建立短期 clearance，不要每個 API 都要求重新驗證 Turnstile。

## Hard Abuse Gate 與 Ban IP

Hard abuse gate 會在 route 執行前檢查，因此不能被 `rate_protected('none', ...)` 跳過。

預設會偵測：

```txt
/.env
/.git
/wp-admin
/phpmyadmin
../
%2e%2e
```

命中後會寫入 abuse score。分數達到門檻時會建立暫時 ban。

手動 ban IP：

```php
\ApiBootstrap\ban_ip('203.0.113.10', 86400, 'manual_block');
```

手動 ban 自訂 identifier：

```php
\ApiBootstrap\ban_identifier('api_key:' . hash('sha256', $apiKey), 86400, 'api_key_abuse');
```

ban 狀態會放在：

```txt
backend/runtime/abuse/ban_*.json
```

若要解除 ban，可以刪除對應狀態檔；刪除是破壞性操作，應先確認目標檔案。

## 上傳 API 建議

拆分並行上傳不要套一般 request 次數限制。建議流程：

```txt
POST /api/upload/init
POST /api/upload/chunk
POST /api/upload/complete
POST /api/upload/abort
```

`init` 通過檢查後建立 upload session：

```php
$session = \ApiBootstrap\create_upload_session((string)$userId, [
    'filename' => $safeDisplayName,
    'file_size' => $fileSize,
    'chunk_size' => $chunkSize,
    'chunk_count' => $chunkCount,
], 3600);

\ShTools\http::response_http(200, [
    'upload_id' => $session['upload_id'],
    'upload_token' => $session['upload_token'],
    'expires_at' => $session['expires_at'],
], true);
```

`chunk` 驗證：

```php
$state = \ApiBootstrap\verify_upload_session($uploadId, $uploadToken, (string)$userId);
if ($state === null) {
    \ShTools\http::response_http(403, ['status' => false, 'msg' => 'Invalid upload token'], true);
}
```

完成或取消：

```php
\ApiBootstrap\close_upload_session($uploadId, 'completed');
\ApiBootstrap\close_upload_session($uploadId, 'aborted');
```

上傳檔案仍應放在 public 外，並檢查大小、副檔名、MIME、chunk hash、整檔 hash、並行數與使用者容量 quota。

## Public DocumentRoot

建議 Web Server 指到：

```txt
testing_web/public
```

`public/api.php` 與 `public/view.php` 只是 wrapper，會載入根目錄原本的 `api.php`、`view.php`。這樣舊入口仍保留，新部署則不會讓 `backend/`、`doc/`、設定檔與 log 直接落在 DocumentRoot 內。
