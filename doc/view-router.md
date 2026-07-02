# View Router 使用說明

## 入口

前台入口是：

```php
require_once __DIR__ . '/backend/core/view_init.php';
```

`view_init.php` 只載入共用基礎初始化，不會掃描 `backend/api/*.php`。

## 主要路徑變數

| 變數 | 說明 |
|---|---|
| `$root_path` | 專案根路徑，由 `ApiBootstrap\root_path()` 取得 |
| `$view_root` | `frontend/` 絕對路徑 |
| `$error_root` | `error_page/` 絕對路徑 |
| `$rt` | `ShTools\Router` 實例 |
| `$view_root_redirect` | 根路徑 `/` 的預設導向 |
| `$view_routes` | 已註冊的 view routes |

## 註冊頁面路由

```php
view_register_route($rt, '/ex_topmenu', 'ex_show_topmenu/index.html', [
    'title' => 'Top Menu Example',
]);
```

| 參數 | 型態 | 說明 |
|---|---:|---|
| `$rt` | `ShTools\Router` | 要註冊的 Router |
| `$path` | `string` | 對外 URL path，例如 `/dashboard` |
| `$page_rel` | `string` | 相對於 `frontend/` 的頁面檔案 |
| `$vars` | `array` | 傳給 PHP view/layout 的變數 |

回傳：`void`。註冊後由 Router 在 `dispatch()` 時處理。

## 自動檔案解析

未註冊路由時，`view_try_serve()` 會嘗試找檔案。

例如請求：

```text
/user
```

會依序嘗試：

```text
frontend/user/index.php
frontend/user/index.html
frontend/user.php
frontend/user.html
```

若 URL 已包含副檔名，例如 `/assets/app.css`，則只會嘗試對應檔案。

## Layout 與 Menu 合併

`view_render_layout($view_root, $page_rel, $vars)` 會：

1. 讀取 `$page_rel` 頁面內容。
2. 依頁面所在資料夾尋找：
   - `_layout.php`
   - `_top_menu.php`
   - `_side_menu.php`
3. 若有 `_layout.php`，把以下變數傳入 layout：

```php
$top_menu
$side_menu
$content
```

4. 若沒有 `_layout.php`，回傳 `$top_menu . $side_menu . $content`。

## 重要 helper 方法

| 方法 | 輸入 | 回傳 | 說明 |
|---|---|---|---|
| `view_is_head()` | 無 | `bool` | 判斷 request method 是否為 HEAD |
| `view_mime($ext)` | 副檔名 | MIME string | 依副檔名決定 `Content-Type` |
| `view_send_html($html, $status)` | HTML、HTTP 狀態碼 | 不回傳，直接 `exit` | 輸出 HTML 與 `nosniff` header |
| `view_send_file($path, $mime, $status)` | 檔案路徑、MIME、狀態碼 | 不回傳，直接 `exit` | 輸出靜態檔與 `Content-Length` |
| `view_render_file($path, $vars)` | 檔案路徑、變數 | `string` | PHP 使用 output buffer，HTML 使用 `file_get_contents()` |
| `view_base_real($base)` | base path | `?string` | 快取 base 目錄 realpath |
| `view_safe_file($base, $rel)` | base path、相對路徑 | `?string` | 阻擋 `../`、空字元，並確認 realpath 在 base 內 |
| `view_find_file($base, $rel)` | base path、相對路徑 | `?string` | 支援 index 與無副檔名解析 |
| `view_render_layout($view_root, $page_rel, $vars)` | view 根目錄、頁面相對路徑、變數 | `string` | 合併頁面、menu、layout |
| `view_render_error($status, $error_root, $message)` | 狀態碼、錯誤頁根目錄、訊息 | 不回傳，直接 `exit` | 優先輸出 `error_page/error_*.html` |
| `view_try_serve($request_uri, $view_root, $error_root)` | request URI、view/error 根目錄 | `bool` | 找到並輸出檔案回傳 `true`，找不到回傳 `false` |
| `view_register_route($rt, $path, $page_rel, $vars)` | Router、URL、頁面、變數 | `void` | 註冊 GET view route |

## 已註冊範例路由

| URL | 實際頁面 |
|---|---|
| `/show_test` | `frontend/ex_show_test/index.html` |
| `/ex_topmenu` | `frontend/ex_show_topmenu/index.html` |
| `/ex_sitemenu` | `frontend/ex_show_sitemenu/index.html` |

## 根路徑導向

`$view_root_redirect` 若為空，`/` 會導向第一個註冊路由。

目前第一個註冊路由是：

```php
view_register_route($rt, '/show_test', 'ex_show_test/index.html');
```

因此根路徑預設會 302 到 `/show_test`。

若要改為 `/ex_topmenu`：

```php
$view_root_redirect = '/ex_topmenu';
```

## 靜態檔輸出

`view_mime()` 支援：

| 副檔名 | MIME |
|---|---|
| `html`, `htm` | `text/html; charset=utf-8` |
| `css` | `text/css; charset=utf-8` |
| `js` | `application/javascript; charset=utf-8` |
| `json` | `application/json; charset=utf-8` |
| `txt` | `text/plain; charset=utf-8` |
| `svg` | `image/svg+xml` |
| `png` | `image/png` |
| `jpg`, `jpeg` | `image/jpeg` |
| `gif` | `image/gif` |
| `webp` | `image/webp` |
| `ico` | `image/x-icon` |
| `woff`, `woff2`, `ttf`, `otf` | 字型 MIME |

未列入 allowlist 的副檔名會回 403，避免 `.bak`、`.conf`、`.db` 等誤放檔案被 fallback 下載。

