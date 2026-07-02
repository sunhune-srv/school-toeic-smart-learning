# testing_web 小型模組框架使用手冊

`testing_web` 是一個以 PHP 為核心的小型模組化 Web 框架樣板，主要目標是把前台頁面、API、共用初始化、設定檔、錯誤頁與工具庫整理成固定結構，讓新專案可以直接從這個框架分支建立。

本文件索引：

| 文件 | 內容 |
|---|---|
| [architecture.md](architecture.md) | 整體架構、外部請求流程、生命週期與 Mermaid 流程圖 |
| [configuration.md](configuration.md) | `config.json` / `def_config.json` / bootstrap 參數說明 |
| [view-router.md](view-router.md) | `view.php` 前台路由、layout、menu、靜態檔輸出 |
| [api-router.md](api-router.md) | `api.php` API 路由、回應格式、錯誤處理、範例 API |
| [rate-limit.md](rate-limit.md) | Rate Limit、Abuse Gate、Turnstile、Upload Token 與 `public/` 部署說明 |
| [sh-tools.md](sh-tools.md) | `ShTools` 工具庫類別與常用方法整理 |
| [apache-htaccess.md](apache-htaccess.md) | `.htaccess` rewrite、錯誤頁、`doc/` 與 `backend/` 阻擋規則說明 |

## 適用環境

| 項目 | 建議 |
|---|---|
| PHP | 8.2 以上 |
| Web Server | Apache + `mod_rewrite` |
| 必要 PHP extension | `openssl`, `json` |
| SQL extension | `pdo`, `pdo_mysql` 或 `pdo_pgsql`；舊版工具庫可使用 `mysqli` |
| 建議 extension | `mbstring`, `intl`, `fileinfo`, `curl`, `zip` |

## 專案目錄概念

```text
testing_web/
  .htaccess
  api.php
  view.php
  public/
  frontend/
  error_page/
  backend/
    api/
    config/
    core/
    lib/
    logs/
    runtime/
  doc/
```

| 路徑 | 職責 |
|---|---|
| `.htaccess` | legacy root mode 的 Apache rewrite、API 轉送、前台 fallback、自訂錯誤頁、阻擋 `doc/` 與 `backend/` |
| `public/` | 建議正式環境 DocumentRoot，內含薄 wrapper 與 public 專用 `.htaccess` |
| `api.php` | API 入口，建立 Router、註冊 API route、輸出 JSON |
| `view.php` | 前台入口，處理頁面路由、layout/menu 合併、靜態檔輸出 |
| `frontend/` | 前台頁面、元件、layout、CSS、JS、圖片 |
| `error_page/` | 403、404、500 靜態錯誤頁 |
| `backend/api/` | API function 檔案，會由 `api_init.php` 自動載入 |
| `backend/config/` | 預設設定與本機實際設定 |
| `backend/core/` | 共用初始化、bootstrap、Router 建立、Managed SQL |
| `backend/lib/` | `ShTools`、PHPMailer、Composer vendor 等第三方或共用工具 |
| `backend/logs/` | PHP、SQL、ShTools、rate、security、upload 日誌 |
| `backend/runtime/` | rate counter、ban 狀態、upload session 等執行期狀態，不應公開 |
| `doc/` | 本技術文件，已由 `.htaccess` 阻擋 Web 直接訪問 |

## 最小啟動流程

1. 正式環境建議 Apache DocumentRoot 指到 `testing_web/public/`；舊專案可暫時維持 `testing_web/` legacy root mode。
2. 確認 Apache 啟用 `mod_rewrite`，並允許 `.htaccess` 生效。
3. 建立或調整 `backend/config/config.json`。
4. 瀏覽前台路由，例如 `/show_test`、`/ex_topmenu`、`/ex_sitemenu`。
5. 呼叫 API，例如 `POST /api/test` 或 `POST /api/api_test`。

## 開發一個新頁面

1. 在 `frontend/` 內建立頁面，例如：

```text
frontend/dashboard/index.html
frontend/dashboard/_layout.php
```

2. 在 `view.php` 註冊路由：

```php
view_register_route($rt, '/dashboard', 'dashboard/index.html', [
    'title' => 'Dashboard',
]);
```

3. 以瀏覽器訪問：

```text
/dashboard
```

## 開發一個新 API

1. 在 `backend/api/` 建立或編輯 API function 檔，例如：

```php
<?php
namespace user_api;

function profile(): void
{
    \ShTools\http::response_http(200, [
        'status' => true,
        'data' => ['name' => 'example'],
    ]);
}
```

2. 在 `api.php` 註冊路由：

```php
$rt->get('/user/profile', function (): void {
    \user_api\profile();
});
```

3. 呼叫：

```text
GET /api/user/profile
```

## 回應格式慣例

此框架目前有兩種常見回應：

| 場景 | 輸出 |
|---|---|
| 前台頁面 | `text/html; charset=utf-8` |
| 靜態資源 | 依副檔名輸出 MIME，例如 CSS、JS、PNG |
| API 成功 | JSON，通常由 `ShTools\http::response_http()` 輸出 |
| API 404 | `{"status":"false","msg":"Not Found"}` |
| API 405 | `{"status":"false","msg":"Method Not Allowed","allow":[...]}` 並帶 `Allow` header |
| API 500 | `{"status":"false","msg":"Server Error"}` |

## 私有路徑存取限制

`doc/` 內文件是給維護者在伺服器檔案系統閱讀，不是公開網站內容。`backend/` 則包含設定、核心初始化、API function、工具庫與日誌，也不應被外部 URL 直接讀取。

根目錄 `.htaccess` 已加入：

```apache
RewriteRule ^doc(?:/|$) - [F,L]
RewriteRule ^backend(?:/|$) - [F,L]
```

因此外部訪問下列路徑會被 Apache 以 403 Forbidden 擋下：

| URL 類型 | 結果 |
|---|---|
| `/doc/`、`/doc/README.md`、`/doc/*.md` | 403 |
| `/backend/config/config.json` | 403 |
| `/backend/logs/php-error.log` | 403 |
| `/backend/core/_bootstrap.php` | 403 |
| `/backend/lib/PHPMailer/get_oauth_token.php` | 403 |
| `/backend/api/ex_data.php` | 403 |

此限制只影響外部 HTTP/HTTPS URL 訪問，不影響 PHP 在伺服器端透過 `require_once`、`include` 或 autoload 載入 `backend/` 內部檔案。
