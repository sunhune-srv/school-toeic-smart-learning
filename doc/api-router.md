# API Router 使用說明

## 入口

API 入口是 `api.php`：

```php
require_once __DIR__ . '/backend/core/api_init.php';
```

`api_init.php` 會：

1. 載入 `base_init.php`。
2. 掃描 `backend/api/*.php`。
3. 依檔名字串排序後逐一 `require_once`。

因此放在 `backend/api/` 的 namespaced functions 可以在 `api.php` 中直接呼叫。

## Apache rewrite 後的 API path

`.htaccess` 規則：

```apache
RewriteRule ^api(?:/(.*))?$ api.php/$1 [L,QSA]
RewriteRule ^api\.php(?:/(.*))?$ - [L]
```

請求與實際入口：

| 外部 URL | 入口 |
|---|---|
| `/api/test` | `api.php/test` |
| `/api/api_test` | `api.php/api_test` |
| `/api.php/test` | 直接由 `api.php` 處理 |

## 建立 Router

`api.php` 會先呼叫：

```php
\ApiBootstrap\init_request_context('api');
```

再建立 API 專用 Router wrapper：

```php
$rt = \ApiBootstrap\make_api_router(
    $root_path . 'backend/logs/php-error.log',
    \ApiBootstrap\router_security_options()
);
```

`make_api_router()` 會包住底層 `ShTools\Router`。當 `rate_limit.enabled=true` 時，未特別指定的 API route 會自動套用 `rate_limit.default_policy`。

## 錯誤處理

| 狀況 | Handler | 回應 |
|---|---|---|
| 路由不存在 | `setNotFound()` | HTTP 404，`{"status":"false","msg":"Not Found"}` |
| method 不允許 | `setMethodNotAllowed()` | HTTP 405，含 `Allow` header |
| handler 丟出例外 | `setError()` | HTTP 500，`{"status":"false","msg":"Server Error"}` |

## 註冊 API route

```php
$rt->post('/test', function (): void {
    $params  = $this->tail();
    $headers = $this->headers();

    \ShTools\http::response_http(200, 'success', true);
});
```

| 方法 | 說明 |
|---|---|
| `$rt->get($path, $fn)` | 註冊 GET |
| `$rt->post($path, $fn)` | 註冊 POST |
| `$rt->put($path, $fn)` | 註冊 PUT |
| `$rt->patch($path, $fn)` | 註冊 PATCH |
| `$rt->delete($path, $fn)` | 註冊 DELETE |
| `$rt->options($path, $fn)` | 註冊 OPTIONS |
| `$rt->head($path, $fn)` | 註冊 HEAD |
| `$rt->any($path, $fn)` | 註冊多數常見方法 |

## Rate Limit policy

未特別指定時會使用 `backend/config/config.json` 裡的 `rate_limit.default_policy`：

```php
$rt->post('/api_test', function (): void {
    \ex_data\test();
});
```

指定特定 policy：

```php
$rt->post('/login', \ApiBootstrap\rate_protected('login', function (): void {
    // login logic
}));
```

跳過 route-level rate：

```php
$rt->get('/health', \ApiBootstrap\rate_protected('none', function (): void {
    \ShTools\http::response_http(200, ['status' => true], true);
}));
```

`none` 只跳過 route-level rate，不會跳過 hard abuse gate、CSRF、auth 或權限檢查。完整設定見 [rate-limit.md](rate-limit.md)。

## handler 中的 `$this`

handler closure 會被 Router 綁定，因此 `$this` 指向目前 Router 實例。

常用方法：

| 方法 | 回傳 | 說明 |
|---|---|---|
| `$this->tail()` | `array` | 取得 route path 後面的尾段參數 |
| `$this->headers()` | `array` | 取得所有 request headers，key 為小寫 |
| `$this->header($name, $default)` | `?string` | 取得單一 header |
| `$this->csrf_token($forceRotate)` | `string` | 取得或輪替 CSRF token |

## 範例 API

### `POST /api/test`

註冊位置：`api.php`

```php
$rt->post('/test', function (): void {
    \ShTools\http::response_http(200, 'success', true);
});
```

回應：

```json
{
  "msg": "success"
}
```

實際包裝格式取決於 `ShTools\http::response_http()` 的 `$wrapString` 行為；傳入字串且 `$wrapString=true` 時會包成 `{"msg": "..."}`。

### `POST /api/api_test`

註冊位置：`api.php`

```php
$rt->post('/api_test', function (): void {
    \ex_data\test();
});
```

實作位置：`backend/api/ex_data.php`

```php
namespace ex_data;

function test()
{
    \ShTools\log::write('[example api]: example testing success.');
    \ShTools\http::response_http(200, 'success_api', true);
}
```

行為：

1. 寫入 ShTools log。
2. 回傳 HTTP 200 JSON。

## 建議 API 模組寫法

```php
<?php
declare(strict_types=1);

namespace user_api;

function get_profile(): void
{
    $id = \ShTools\request::get('id', null);

    if (!\ShTools\validate::is_int_value($id, 1)) {
        \ShTools\http::response_http(400, [
            'status' => false,
            'msg' => 'invalid id',
        ]);
    }

    \ShTools\http::response_http(200, [
        'status' => true,
        'data' => [
            'id' => (int)$id,
        ],
    ]);
}
```

然後在 `api.php`：

```php
$rt->get('/user/profile', function (): void {
    \user_api\get_profile();
});
```

## CSRF token endpoint 範例

目前 `api.php` 內已有註解範例：

```php
$rt->get('/csrf-token', function (): void {
    $token = $this->csrf_token(true);
    \ShTools\http::response_http(
        200,
        ['csrf_token' => $token],
        true,
        ['Cache-Control' => 'no-store']
    );
});
```

若 `enable_csrf=true`，前端對 `POST/PUT/PATCH/DELETE` 可送：

```text
X-CSRF-Token: <token>
```

或送 body 欄位：

```text
_csrf=<token>
```

