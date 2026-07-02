# 架構與外部請求流程

## 核心設計

`testing_web` 的核心設計是「單一入口 + 模組分層」：

| 層級 | 檔案/目錄 | 說明 |
|---|---|---|
| Web Rewrite | `.htaccess` | 判斷私有路徑、API、實體檔、前台 fallback、錯誤頁 |
| API Entry | `api.php` | 建立 API Router、註冊 API 路由、輸出 JSON |
| View Entry | `view.php` | 建立 View Router、處理前台頁面與靜態資源 |
| Core Init | `backend/core/*.php` | 共用 autoload、第三方套件、bootstrap、設定讀取 |
| Module | `backend/api/`, `frontend/` | 專案實際 API 與頁面模組 |
| Library | `backend/lib/` | `ShTools`、PHPMailer、Composer vendor |

## 外部請求總流程

```mermaid
flowchart TD
    A[外部 HTTP Request] --> B[Apache .htaccess]
    B --> C{URL 是否為 /doc ?}
    C -->|是| C1[回傳 403 Forbidden]
    C -->|否| C2{URL 是否為 /backend ?}
    C2 -->|是| C3[回傳 403 Forbidden]
    C2 -->|否| D{URL 是否為 /error_page 或 /frontend ?}
    D -->|是| D1[直接放行實體檔案]
    D -->|否| E{URL 是否為 /api 或 /api.php ?}
    E -->|是| F[rewrite 到 api.php]
    E -->|否| G{是否為既有檔案或目錄 index ?}
    G -->|是| G1[直接回傳實體檔案或 index]
    G -->|否| H[rewrite 到 view.php]

    F --> I[api_init.php]
    I --> J[base_init.php 載入 ShTools/PHPMailer/vendor/_bootstrap]
    J --> K[掃描 backend/api/*.php]
    K --> L[ApiBootstrap::make_router]
    L --> M[註冊 API routes]
    M --> N[Router::dispatch]
    N --> O{方法與路由是否命中?}
    O -->|命中| P[執行 handler]
    O -->|路由不存在| Q[JSON 404]
    O -->|方法不允許| R[JSON 405 + Allow header]
    P --> S[ShTools\\http::response_http 輸出 JSON]

    H --> T[view_init.php]
    T --> U[base_init.php 載入共用依賴]
    U --> V[ApiBootstrap::make_router]
    V --> W[註冊 View routes]
    W --> X[Router::dispatch]
    X --> Y{是否命中註冊路由?}
    Y -->|是| Z[view_render_layout 合併 content/menu/layout]
    Y -->|否| AA[view_try_serve 自動找 frontend 或 error_page 檔案]
    Z --> AB[輸出 HTML]
    AA --> AC{是否找到檔案?}
    AC -->|是| AD[依副檔名輸出 HTML/CSS/JS/圖片/字型]
    AC -->|否| AE[輸出 error_page 404]
```

## API 生命週期

1. 使用者呼叫 `/api/...`。
2. `.htaccess` 把 `/api/example` 改寫成 `api.php/example`。
3. `api.php` 載入 `backend/core/api_init.php`。
4. `api_init.php` 載入 `base_init.php`，再掃描並 `require_once backend/api/*.php`。
5. `base_init.php` 載入：
   - `backend/lib/sh_php_oop_tools/autoload.php`
   - PHPMailer
   - Composer vendor
   - `backend/core/_bootstrap.php`
6. `api.php` 透過 `ApiBootstrap\make_router()` 建立 `ShTools\Router`。
7. Router 依目前 request method 與 path 做最長前綴或精準路由匹配。
8. 命中 handler 後執行業務邏輯。
9. handler 通常用 `ShTools\http::response_http()` 回傳 JSON。

注意：外部 URL 直接訪問 `/backend/...` 會先被 `.htaccess` 回傳 403。API 生命週期中載入 `backend/core/api_init.php`、`backend/api/*.php`、`backend/lib/...` 是 PHP 伺服器端檔案系統載入，不會被 URL rewrite 阻擋。

## View 生命週期

1. 使用者訪問非 `/api` 路徑，例如 `/ex_topmenu`。
2. `.htaccess` 將不存在的前台路徑 fallback 到 `view.php`。
3. `view.php` 載入 `backend/core/view_init.php`。
4. `view_init.php` 載入 `base_init.php` 與 `_bootstrap.php`。
5. `view.php` 建立 Router 並註冊：
   - `/show_test`
   - `/ex_topmenu`
   - `/ex_sitemenu`
   - `/`
6. 命中註冊路由時，`view_register_route()` 會呼叫 `view_render_layout()`。
7. `view_render_layout()` 會讀取頁面內容，並嘗試合併同資料夾或指定範例中的 menu/layout。
8. 若未命中註冊路由，`view_try_serve()` 嘗試以 URL 自動解析 `frontend/` 或 `error_page/` 檔案。

## 初始化檔責任

| 檔案 | 主要責任 |
|---|---|
| `backend/core/base_init.php` | 共用基礎初始化，載入工具庫與第三方套件 |
| `backend/core/api_init.php` | API 專用初始化，額外載入 `backend/api/*.php` |
| `backend/core/view_init.php` | View 專用初始化，只載入共用基礎初始化 |
| `backend/core/_bootstrap.php` | 專案根路徑、設定讀取、Router 工廠、Managed SQL、PHPMailer 建立 |

## 共用物件取得

`ApiBootstrap\app()` 回傳：

```php
[$root_path, $config, $sql, $mailer] = \ApiBootstrap\app();
```

| 變數 | 型態 | 說明 |
|---|---|---|
| `$root_path` | `string` | 專案根目錄絕對路徑，結尾含 `/` |
| `$config` | `array` | 從 `config.json` 或 `def_config.json` 讀出的設定 |
| `$sql` | `ApiBootstrap\ManagedSql` | SQL 包裝器，延遲建立真正的 `ShTools\sql` |
| `$mailer` | `PHPMailer` | PHPMailer 物件 |

`ManagedSql` 的目的不是取代 SQL API，而是在資料庫設定缺失或連線失敗時提供冷卻期與 fallback 回傳，避免每個 request 都連續打爆資料庫或日誌。
