# Apache `.htaccess` 說明

此專案根目錄 `.htaccess` 負責：

1. 設定預設索引檔。
2. 啟用 rewrite。
3. 阻擋 `doc/` 技術文件外部訪問。
4. 阻擋 `backend/` 私有後端目錄外部訪問。
5. 放行 `error_page/` 與 `frontend/` 實體檔。
6. 將 `/api/*` 導向 `api.php/*`。
7. 處理非 API 目錄斜線與 index。
8. 直接放行已存在檔案。
9. 將其他非 API 前台路徑導向 `view.php`。
10. 設定自訂 403、404、500 錯誤頁。

## 預設索引

```apache
DirectoryIndex index.html index.php
DirectorySlash On
```

| 指令 | 說明 |
|---|---|
| `DirectoryIndex index.html index.php` | 訪問目錄時優先找 `index.html`，再找 `index.php` |
| `DirectorySlash On` | 訪問目錄但缺少結尾 `/` 時，Apache 會補上斜線 |

## Rewrite 啟用

```apache
RewriteEngine On
RewriteBase /
```

| 指令 | 說明 |
|---|---|
| `RewriteEngine On` | 啟用 rewrite |
| `RewriteBase /` | rewrite base path 為網站根目錄 |

## `doc/` 阻擋

```apache
RewriteRule ^doc(?:/|$) - [F,L]
```

| 部分 | 意義 |
|---|---|
| `^doc` | path 以 `doc` 開頭 |
| `(?:/|$)` | 後面必須是 `/` 或結尾，避免誤傷 `document` |
| `-` | 不改寫 URL |
| `[F,L]` | `F` 回 403 Forbidden；`L` 停止後續 rewrite |

結果：

| URL | 結果 |
|---|---|
| `/doc` | 403 |
| `/doc/` | 403 |
| `/doc/README.md` | 403 |
| `/doc/architecture.md` | 403 |

## `backend/` 阻擋

```apache
RewriteRule ^backend(?:/|$) - [F,L]
```

| 部分 | 意義 |
|---|---|
| `^backend` | path 以 `backend` 開頭 |
| `(?:/|$)` | 後面必須是 `/` 或結尾，避免誤傷其他相似名稱 |
| `-` | 不改寫 URL |
| `[F,L]` | `F` 回 403 Forbidden；`L` 停止後續 rewrite |

結果：

| URL | 結果 |
|---|---|
| `/backend` | 403 |
| `/backend/` | 403 |
| `/backend/config/config.json` | 403 |
| `/backend/logs/php-error.log` | 403 |
| `/backend/core/_bootstrap.php` | 403 |
| `/backend/lib/PHPMailer/get_oauth_token.php` | 403 |
| `/backend/api/ex_data.php` | 403 |

此規則只阻擋外部 HTTP/HTTPS URL。`api.php`、`view.php`、`api_init.php`、`base_init.php` 在 PHP 內部透過 `require_once`、`include` 或 Composer autoload 載入 `backend/` 檔案時，不會受此規則影響。

## 放行錯誤頁與前端實體目錄

```apache
RewriteRule ^error_page/ - [L]
RewriteRule ^frontend/ - [L]
```

這兩條規則避免錯誤頁 CSS/JS 或前端實體檔被 rewrite 成 `view.php` 的 HTML。

## API rewrite

```apache
RewriteRule ^api(?:/(.*))?$ api.php/$1 [L,QSA]
RewriteRule ^api\.php(?:/(.*))?$ - [L]
```

| 規則 | 說明 |
|---|---|
| `^api(?:/(.*))?$ api.php/$1` | `/api/test` 轉成 `api.php/test` |
| `[L,QSA]` | 停止後續規則，並保留 query string |
| `^api\.php... - [L]` | 已經是 `api.php` 的請求直接放行 |

## 目錄補斜線

```apache
RewriteCond %{REQUEST_URI} !^/api(?:/|$)
RewriteCond %{REQUEST_URI} !^/api.php(?:/|$)
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^(.+[^/])$ $1/ [R=301,L]
```

只有非 API 且實體是目錄時，才把 `/path` 301 到 `/path/`。

## 目錄 index 解析

```apache
RewriteCond %{REQUEST_FILENAME} -d
RewriteCond %{REQUEST_FILENAME}/index.html -f
RewriteRule ^(.*/)$ $1index.html [L]
```

若目錄存在且有 `index.html`，就補成該檔案。下一段同理處理 `index.php`。

## 已存在檔案放行

```apache
RewriteCond %{REQUEST_FILENAME} -f
RewriteRule ^ - [L]
```

若 request 對應實體檔案存在，就直接由 Apache 回傳，不進 `view.php`。

因為 `doc/` 與 `backend/` 阻擋規則放在此規則之前，所以即使 `doc/*.md` 或 `backend/*` 是實體檔案，也會先被 403 擋下。

## 前台 fallback

```apache
RewriteCond %{REQUEST_URI} !^/api(?:/|$)
RewriteCond %{REQUEST_URI} !^/api.php(?:/|$)
RewriteCond %{REQUEST_URI} !^/view\.php(?:/|$)
RewriteCond %{REQUEST_URI} !^/frontend(?:/|$)
RewriteCond %{REQUEST_URI} !^/error_page(?:/|$)
RewriteRule ^(.*)$ view.php [L,QSA]
```

非 API、非 `view.php`、非 `frontend/`、非 `error_page/` 的請求會導向 `view.php`。這是前台 route 能使用 `/show_test`、`/ex_topmenu` 這類乾淨 URL 的原因。

## 自訂錯誤頁

```apache
<If "-f '%{DOCUMENT_ROOT}/error_page/error_404.html'">
  ErrorDocument 404 /error_page/error_404.html
</If>
```

`<If "-f ...">` 會先確認檔案存在才設定 ErrorDocument，避免錯誤頁不存在時造成錯誤鏈。

目前設定：

| HTTP 狀態碼 | 錯誤頁 |
|---|---|
| 403 | `/error_page/error_403.html` |
| 404 | `/error_page/error_404.html` |
| 500 | `/error_page/error_500.html` |
