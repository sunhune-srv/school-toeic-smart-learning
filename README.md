# php-oop-lib_web

部署/測試用的全端樣板：前端部署確認頁 + View Router（頁面渲染/靜態檔統一入口） + 後端 API Router + 403/404/500 錯誤頁 + ShTools 工具庫。

## 功能摘要
- 前端 Deploy OK 頁面（`frontend/index.html`）：顯示時間/路徑/UA，並自動檢查 `error_page` 靜態檔可用性。
- View Router（`view.php`）：所有非 API 路徑統一由此入口處理，可進行頁面合併（layout/menus）與靜態檔輸出。
- 後端 API（`api.php`）：使用 `ShTools\Router` 分派路由，集中錯誤處理與 JSON 回應。
- 安全基線：支援 public DocumentRoot、CSRF、CORS 白名單、安全 Header、HSTS、Request ID、Rate Limit、Abuse Gate、Turnstile helper、敏感檔案阻擋與結構化 log。
- 錯誤頁（`error_page/`）：403/404/500 靜態頁面，顯示時間/路徑/Request ID，並提供返回 root。
- 工具庫（`backend/lib/sh_php_oop_tools`）：HTTP/檔案/安全/SQL/日誌/Discord/Zoho/Router/Viewer Token。

## 目錄結構
```
testing_web/
├─ api.php
├─ view.php
├─ public/
│  ├─ api.php
│  ├─ view.php
│  └─ .htaccess
├─ frontend/
│  ├─ index.html
│  ├─ index_css.css
│  └─ index_js.js
│  ├─ ex_show_test/
│  │  ├─ index.html
│  │  ├─ index_css.css
│  │  └─ index_js.js
│  ├─ ex_topmenu/
│  │  └─ _top_menu.php
│  ├─ ex_sitemenu/
│  │  └─ _side_menu.php
│  ├─ ex_show_topmenu/
│  │  ├─ _layout.php
│  │  └─ index.html
│  └─ ex_show_sitemenu/
│     ├─ _layout.php
│     └─ index.html
├─ error_page/
│  ├─ error_403.html
│  ├─ error_403_css.css
│  ├─ error_403_js.js
│  ├─ error_404.html
│  ├─ error_404_css.css
│  ├─ error_404_js.js
│  ├─ error_500.html
│  ├─ error_500_css.css
│  └─ error_500_js.js
└─ backend/
   ├─ api/
   │  └─ ex_data.php
   ├─ core/_bootstrap.php
   ├─ config/
   │  ├─ def_config.json
   │  └─ config.json   (ignored)
   └─ lib/
      ├─ sh_php_oop_tools/
      │  ├─ autoload.php
      │  └─ 0_0_0/sh_php_oop_tools.php
      ├─ PHPMailer/
      └─ zipstream/ (optional)
```

## 環境需求
- PHP **8.2+**
- 必要擴充：`openssl`, `mysqli`, `zip`, `json`
- 建議擴充：`mbstring`, `intl`, `fileinfo`, `curl`
- 選用擴充：`imap`（Zoho Mail 收件/管理功能）
- CLI 工具（選用，給壓縮/解壓用）：`tar`, `gzip`, `rar`, `unrar`, `7z`

## 設定與啟動
1) 建立設定檔（此檔案已在 .gitignore）
```bash
cp backend/config/def_config.json backend/config/config.json
```
- `sh_tools_lib_version` 例：`0.0.0`（對應 `backend/lib/sh_php_oop_tools/0_0_0`）
- `sql` 依實際資料庫填入（請勿提交到版控）
- `security.enable_csrf` 預設開啟，寫入型 API 需提供 CSRF token。
- `security.enable_cors` 預設關閉；同源前端不需要 CORS，跨來源前端才需要明確設定 `allow_origins`。
- `security.headers.csp_report_only` 預設為 `true`，CSP 只記錄/觀察，不會阻擋外部 CDN 資源。

2) Web Root 與靜態路徑
- 正式環境建議 Web Server DocumentRoot 指到 `testing_web/public/`，`public/api.php` 與 `public/view.php` 會載入根目錄既有入口。
- 舊專案可暫時維持 DocumentRoot 指到 `testing_web/`，但安全性會比較依賴 `.htaccess`。
- 非 API 請求會進 `view.php`，因此 `/index_css.css`、`/index_js.js` 會由 view.php 解析到 `frontend/` 檔案。
- 仍可直接用 `/frontend/...` 或 `/error_page/...` 存取（視 .htaccess 規則而定）。
- 若暫時不做 rewrite，可直接開啟：`/frontend/index.html`

3) 本機啟動（PHP 內建伺服器）
```bash
php -S 127.0.0.1:8000 -t /disk-2/web/testing_web/public
```
然後瀏覽 `http://127.0.0.1:8000/` 或 `http://127.0.0.1:8000/frontend/index.html`


## 安全設定
### Rate Limit / Abuse Gate / Turnstile
`rate_limit.enabled=true` 後，`api.php` 透過 `ApiBootstrap\make_api_router()` 註冊的 API route 會預設套用 `default_policy`。

可用以下方式覆寫：

```php
$rt->get('/health', \ApiBootstrap\rate_protected('none', function (): void {
    \ShTools\http::response_http(200, ['status' => true], true);
}));
```

Turnstile 的 `public_token` / `private_token` 放在 `backend/config/config.json`。完整設定與 upload token 設計見 `doc/rate-limit.md`。

### CSRF
`security.enable_csrf=true` 時，Router 會檢查寫入型 method：

```json
"methods": ["POST", "PUT", "PATCH", "DELETE"]
```

允許情況：
- `GET` / `HEAD` 類讀取請求通常不檢查 CSRF。
- `POST` / `PUT` / `PATCH` / `DELETE` 帶有效 token 時允許。
- token 可從 header `X-CSRF-Token` 或 body 欄位 `_csrf` 提供。

阻擋情況：
- 寫入型請求沒有 token。
- token 錯誤、過期或不在目前 session 的有效 token 清單中。

範例 token endpoint（需要時可在 `api.php` 啟用）：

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

前端送出寫入請求範例：

```js
await fetch('/api/update_profile', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-CSRF-Token': csrfToken
  },
  body: JSON.stringify({ name: 'sunhune' })
});
```

### CORS
`security.enable_cors=false` 表示後端不主動回 CORS header。若前端與 API 是同源，這是建議設定。

同源流程不受 CORS 影響：

```text
Browser JS -> /api/proxy -> PHP server -> external API -> PHP server -> Browser JS
```

跨來源前端需要明確開啟並設定白名單：

```json
"enable_cors": true,
"cors": {
  "allow_origins": ["https://app.example.com"],
  "allow_credentials": true
}
```

不要使用：

```json
"allow_origins": ["*"],
"allow_credentials": true
```

### Security Headers
API 與 View response 會套用：

```text
X-Request-ID
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), camera=(), microphone=()
Content-Security-Policy-Report-Only: default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'
```

目前 CSP 為 Report-Only，不會阻擋 CDN JS/CSS。若將 `security.headers.csp_report_only=false`，需要先把實際使用的 CDN 加入 CSP 規則。

### 敏感檔案與 PHP fallback
`.htaccess` 會阻擋外部直接存取：

```text
/backend
/doc
.git
.env
composer.json
composer.lock
config.json
*.log
*.sql
*.bak
*.backup
*.old
*.tmp
frontend/*.php
```

`view.php` 的自動 fallback 找到 `.php` 時會回 403，不會直接 include 執行。已註冊的 View route 仍可透過 `view_render_layout()` 使用 PHP layout 或 partial。

## API 路由
- `POST /test` → `{"msg":"success"}`
- `POST /api_test` → `{"msg":"success"}`（同時寫入 ShTools log）

> 其他未定義路由：
> - 404 Not Found
> - 405 Method Not Allowed（會回傳 Allow）
> - 500 Server Error（例外統一處理）

## 錯誤頁整合
Apache：
```apache
ErrorDocument 403 /error_page/error_403.html
ErrorDocument 404 /error_page/error_404.html
ErrorDocument 500 /error_page/error_500.html
```

Nginx：
```nginx
error_page 403 /error_page/error_403.html;
error_page 404 /error_page/error_404.html;
error_page 500 /error_page/error_500.html;
```

> 如站點根路徑不是 `/`，請同步修改 `error_page/error_403_js.js`、`error_404_js.js`、`error_500_js.js` 內的 `ROOT_URL`。

## View Router（view.php）
### 路由規則
- .htaccess 將非 `/api` 的請求導向 `view.php`
- Router 採「最長前綴」匹配：已註冊路由優先
- `/` 根路徑會依設定重導向：
  - `view.php` 內可設定 `$view_root_redirect = '/ex_topmenu'`
  - 若未設定，會導向第一個註冊路由

### 路由註冊
在 `view.php` 註冊：
```php
view_register_route($rt, '/ex_topmenu', 'ex_show_topmenu/index.html');
```
表示 URL `/ex_topmenu` 對應 `frontend/ex_show_topmenu/index.html`。

### 路徑解析（未註冊時）
`/user` 會依序嘗試：
- `frontend/user/index.php`
- `frontend/user/index.html`
- `frontend/user.php`
- `frontend/user.html`

安全限制：自動 fallback 即使找到 `.php`，也會回 403 並記錄 security log；若需要執行 PHP view，請使用 `view_register_route()` 明確註冊。

### Layout / Menus 合併規則
若頁面位於 `frontend/any/page/index.html`，會優先尋找同資料夾的：
- `_layout.php`
- `_top_menu.php`
- `_side_menu.php`

`_layout.php` 會收到三個變數：
```php
<?= $top_menu ?? '' ?>
<?= $side_menu ?? '' ?>
<?= $content ?? '' ?>
```

### 範例路徑
- 上方選單範例：`/ex_topmenu`
  - 內容：`frontend/ex_show_topmenu/index.html`
  - Layout：`frontend/ex_show_topmenu/_layout.php`
  - Top menu：`frontend/ex_topmenu/_top_menu.php`
- 左側選單範例：`/ex_sitemenu`
  - 內容：`frontend/ex_show_sitemenu/index.html`
  - Layout：`frontend/ex_show_sitemenu/_layout.php`
  - Side menu：`frontend/ex_sitemenu/_side_menu.php`


## Database Migration
本專案提供 CLI-only migration 工具，位置：`backend/console/migrate.php`。

常用指令：
```bash
php backend/console/migrate.php help
php backend/console/migrate.php status
php backend/console/migrate.php create create_users_table
php backend/console/migrate.php migrate --backup --write-lock
php backend/console/migrate.php lock database_migration
php backend/console/migrate.php unlock
```

目錄：
- `backend/database/migrations/`：可提交 Git 的 schema migration SQL。
- `backend/database/seeds/required/`：正式環境也需要的初始資料。
- `backend/database/seeds/dev/`：開發假資料，不用於正式環境。
- `backend/database/seeds/test/`：測試資料，不用於正式環境。

安全流程：
- `migrate` 只允許 PHP CLI 執行。
- 非初次 migration 可使用 `--write-lock`，期間 `POST` / `PUT` / `PATCH` / `DELETE` 會回 503。
- 非初次 migration 可使用 `--backup`，備份成功後才會執行 SQL。
- migration 失敗時不會自動解除 application write lock，需人工確認 DB 狀態後執行 `unlock`。
- migration 使用 `schema_migrations` 記錄版本與 checksum；已執行 SQL 被修改時會阻擋後續執行。
- 第一版不支援 `DELIMITER`、Stored Procedure、Trigger、Function、複雜 PostgreSQL dollar quote。

備份檔預設輸出到 `backend/database/DB_backup/`，此目錄已被 `.gitignore` 忽略，且 `backend/` 已由 `.htaccess` 阻擋 Web 存取。


## SQL Protection、Replay Journal 與還原基礎

本框架保留原本 SQL 連線狀態紀錄：

```text
backend/logs/sql_YYYYMMDD.log
backend/logs/sql_state.json
```

SQL protection / Replay Journal 是額外保護層，不取代上述 connect / cooldown / failure log。預設關閉，可在 `backend/config/config.json` 調整：

```json
{
  "sql": {
    "enabled": true
  },
  "sql_protection": {
    "enabled": false,
    "age_path": "age",
    "public_key_file": "/etc/testing-web/age/restore_recipient.txt",
    "checkpoint_dir": "/var/backups/testing_web/checkpoints",
    "checkpoint_tmp_dir": "/var/backups/testing_web/tmp",
    "journal_dir": "/var/lib/testing_web/replay_journal",
    "require_public_key": true,
    "require_age_binary": false,
    "journal_enabled": true,
    "journal_fail_closed": true,
    "journal_record_select": false,
    "journal_store_params": true,
    "encrypt_checkpoints": true,
    "archive_plaintext_cleanup": true,
    "block_sql_when_invalid": true
  }
}
```

行為：
- `sql.enabled=false` 時，框架不允許 SQL 執行。
- `sql_protection.enabled=false` 時，維持原本 SQL 行為。
- `sql_protection.enabled=true` 且 `block_sql_when_invalid=true` 時，public key、journal 目錄等前置條件不符合會擋下 SQL。
- Web/API 只負責 Replay Journal 寫入，不直接執行 `age`；因此建議 `require_age_binary=false`，避免 Web PHP 因 `proc_open` 被停用而無法操作 SQL。
- checkpoint / dump / age 加密由 PHP CLI 執行，CLI 必須可用 `proc_open`、`ZipArchive`、`mysqldump` 或 `pg_dump`。
- SQL protection 錯誤會寫入 `backend/logs/sql_protection/sql_protection_YYYYMMDD.log`，或依 `sql_protection.log_dir` 指定位置輸出。

### Replay Journal

啟用後，框架 SQL 操作會在送到 DB 前先寫入 `SQL_ATTEMPT`，SQL 回來後再寫入 `SQL_RESULT`。這個設計的重點是：journal 寫入失敗時，SQL 不會先被送到資料庫。

預設記錄：
- `execute_sql()` 的 DML / DDL，例如 `INSERT`、`UPDATE`、`DELETE`、`CREATE`、`ALTER`、`DROP`。
- migration CLI 執行的 SQL。
- transaction 控制事件，例如 `begin`、`commit`、`rollback`。

預設不記錄：
- `SELECT` / `SHOW` / `EXPLAIN` 等讀取 SQL。若需要可設定 `journal_record_select=true`。

Journal 內容會包含 SQL、參數、request id、HTTP method、path、user id、執行結果摘要。這些資料通常含有敏感資訊，必須放在 Web Root 之外，例如：

```text
/var/lib/testing_web/replay_journal
```

建議讓 Web PHP 執行身分可寫入此目錄，且不要開放 other 權限。例如依你的 PHP-FPM/Apache 使用者調整 owner/group 後設定：

```bash
sudo mkdir -p /var/lib/testing_web/replay_journal
sudo chmod 0770 /var/lib/testing_web/replay_journal
```

### Checkpoint CLI

`backend/console/sql_checkpoint.php` 負責建立可還原封存。流程是：rotate journal segment、dump DB、建立 manifest、打包 dump + manifest + closed journal segment、使用 age public key 加密，最後依設定清除暫存 plaintext。

常用指令：

```bash
php backend/console/sql_checkpoint.php help
php backend/console/sql_checkpoint.php status
php backend/console/sql_checkpoint.php rotate manual
php backend/console/sql_checkpoint.php checkpoint --label before_fix
```

注意：
- `status` 只讀目前設定與 journal state。
- `rotate` 會建立新的 journal segment。
- `checkpoint` 會產生 dump / zip / `.age` 封存，並可能清除暫存 plaintext；不要在未確認權限與空間前執行。
- 預設 checkpoint 期間會建立 application write lock，讓寫入型 API 暫時回 503，降低 dump 與 journal 切段時的競態風險。

### age public key

正式 server 只應保存 age public key，不保存 private key。建議位置：

```text
/etc/testing-web/age/restore_recipient.txt
```

建議權限：

```bash
sudo mkdir -p /etc/testing-web/age
sudo install -o root -g root -m 0644 restore_recipient.txt /etc/testing-web/age/restore_recipient.txt
```

public key 不是秘密，但必須保護完整性，避免被替換成其他人的 recipient。private key 應離線保存，還原時才拿到受控環境解密 `.age` 封存。

### 還原思路

典型流程：
1. 選定 checkpoint `.zip.age`。
2. 在隔離環境用 private key 解密。
3. 從封存內的 dump 還原整份 DB。
4. 讀取同封存內的 closed journal segment，並接續之後保留的 journal segment。
5. 人工移除不想重放的 SQL 操作後，再逐步重放。

Replay Journal 是應用層可讀、可篩選的還原輔助；MariaDB binary log 則是 DB 原生層級的完整變更紀錄。正式環境建議兩者同時使用。

### MariaDB Binary Log

正式環境建議啟用 MariaDB binary log，作為 DB 原生層級的變更紀錄。這會記錄同一個 MariaDB server instance 內所有 database 的變更，不只本專案資料庫。

建議新增：

```text
/etc/mysql/mariadb.conf.d/60-binlog.cnf
```

內容：

```ini
[mariadb]
server_id=1
log_bin=mariadb-bin
binlog_format=ROW
binlog_row_image=FULL
sync_binlog=1
binlog_expire_logs_seconds=2592000
```

若 MariaDB 版本不支援 `binlog_expire_logs_seconds`，可改用：

```ini
expire_logs_days=30
```

重啟 MariaDB 後檢查：

```sql
SHOW VARIABLES LIKE 'log_bin';
SHOW VARIABLES LIKE 'binlog_format';
SHOW VARIABLES LIKE 'binlog_row_image';
SHOW VARIABLES LIKE 'sync_binlog';
SHOW BINARY LOGS;
```

預期重點：
- `log_bin=ON`
- `binlog_format=ROW`
- `binlog_row_image=FULL`
- `sync_binlog=1`

## Framework Check

框架提供 CLI 檢查工具：

```bash
php backend/console/framework_check.php
php backend/console/framework_check.php --json
```

檢查項目包含：
- `config.json` / `def_config.json` JSON 格式。
- 新增設定 schema 是否存在，例如 `sql.enabled`、`sql_protection`、`framework_check`、journal/checkpoint 相關欄位。
- PHP 版本與必要 extension，例如 `json`、`pdo`、`pdo_mysql` / `pdo_pgsql`、`openssl`；啟用 checkpoint 加密時也會檢查 `zip` / `ZipArchive`。
- SQL protection 啟用時，public key、journal/checkpoint path、path hardening 與 preflight 狀態。
- checkpoint 功能啟用時，檢查 `proc_open`、`age`、`ZipArchive`、public key、checkpoint 目錄與 dump tool 設定。
- `sql.enabled=true` 時，測試 SQL 連線與唯讀 `SELECT 1`。
- MariaDB driver 時，檢查 `log_bin`、`binlog_format`、`binlog_row_image` 與 `SHOW BINARY LOGS`。

此工具預設不做 SQL 寫入測試，不建立 checkpoint，不 rotate Replay Journal。

## 日誌位置
- PHP API 錯誤：`backend/logs/php-error.log`
- PHP View 錯誤：`backend/logs/php-frontend-error.log`
- Request log：`backend/logs/request/request_YYYYMMDD.log`
- Error log：`backend/logs/error/error_YYYYMMDD.log`
- Security log：`backend/logs/security/security_YYYYMMDD.log`
- ShTools JSON 日誌：`backend/logs/sh_php_oop_tools/`
- SQL 狀態/失敗：`backend/logs/sql_YYYYMMDD.log`, `backend/logs/sql_state.json`

每個 request 會產生或沿用 `X-Request-ID`，response header 與結構化 log 會使用同一個 ID，方便追查錯誤與安全事件。log 寫入前會遮罩常見敏感 key，例如 password、token、authorization、cookie、secret。

## 單元測試
```bash
php backend/tests/sh_php_oop_tools_test.php
```
- 部分測試會依環境自動 skip（例如缺少 `zip`/`openssl` 擴充）。

## 專案引用與框架更新流程
本 repo 是框架來源：

```text
framework repo: https://gitlab.sunhune.org/sh-project-group/php-oop-lib.git
framework branch: feature/update_base
```

使用此框架建立實際專案時，不建議 clone 後刪除 `.git`。建議保留 Git 歷史，並用 remote 區分「框架來源」與「專案來源」：

```text
origin     = 專案自己的 Git repo
framework  = 本框架 Git repo
```

這樣專案可以保有自己的 commit / branch / remote，同時也能持續從 `feature/update_base` 合併框架更新。

### 新專案建立
以下以建立 `/disk-2/web/integration_web` 為例：

```bash
cd /disk-2/web

git clone -b feature/update_base https://gitlab.sunhune.org/sh-project-group/php-oop-lib.git integration_web
cd integration_web
```

clone 下來後，原本的 `origin` 會指向框架 repo。先將它改名為 `framework`：

```bash
git remote rename origin framework
```

再加入專案自己的 Git repo 作為新的 `origin`：

```bash
git remote add origin <your-project-git-url>
```

例如：

```bash
git remote add origin https://gitlab.sunhune.org/your-group/integration_web.git
```

建立專案主分支並推送：

```bash
git switch -c main
git push -u origin main
```

確認 remote 設定：

```bash
git remote -v
```

預期會類似：

```text
framework  https://gitlab.sunhune.org/sh-project-group/php-oop-lib.git
origin     https://gitlab.sunhune.org/your-group/integration_web.git
```

### 日常專案開發
專案開發時，正常使用專案自己的 `origin` 即可：

```bash
cd /disk-2/web/integration_web

git switch main
git pull origin main

git switch -c feature/some-work
```

修改完成後：

```bash
git status
git add .
git commit -m "Implement some work"
git push -u origin feature/some-work
```

合併回 `main` 後，同步最新專案狀態：

```bash
git switch main
git pull origin main
```

實際專案通常會修改：

```text
backend/api/
frontend/
api.php
view.php
```

框架更新原則上應盡量避免改動上述專案層檔案。若框架更新與專案修改碰到同一個檔案，Git merge 時會要求手動處理衝突。

### 更新框架
當框架 repo 的 `feature/update_base` 有更新時，在專案 repo 內執行：

```bash
cd /disk-2/web/integration_web

git switch main
git pull origin main

git fetch framework
```

更新前可先檢查框架新增了哪些 commit：

```bash
git log --oneline main..framework/feature/update_base
```

也可以先看會影響哪些檔案：

```bash
git diff --name-only main..framework/feature/update_base
```

確認後合併框架更新：

```bash
git merge framework/feature/update_base
```

若沒有衝突，測試後推回專案 repo：

```bash
git push origin main
```

### 處理 merge 衝突
如果更新框架時出現衝突，先查看衝突檔案：

```bash
git status
```

手動編輯衝突檔案，確認要保留專案修改或框架修改。修完後：

```bash
git add .
git commit
git push origin main
```

若想放棄這次尚未完成的 merge：

```bash
git merge --abort
```

### 既有專案已刪除 `.git` 的情況
如果既有專案已經是獨立 repo，而且當初是 clone 框架後刪除 `.git` 再重新初始化，專案與框架可能已經沒有共同 Git 歷史。這種情況有兩種處理方式。

較乾淨的方式是重新建立一次專案基底：

```bash
cd /disk-2/web

git clone -b feature/update_base https://gitlab.sunhune.org/sh-project-group/php-oop-lib.git integration_web_new
cd integration_web_new

git remote rename origin framework
git remote add origin <your-project-git-url>
git switch -c main
```

接著把舊專案中的專案層修改搬到 `integration_web_new`，再 commit 並推送：

```bash
git add .
git commit -m "Apply project changes"
git push -u origin main
```

之後就能使用標準流程更新框架：

```bash
git fetch framework
git merge framework/feature/update_base
```

另一種方式是直接在既有專案接回框架 remote：

```bash
cd /disk-2/web/integration_web

git remote add framework https://gitlab.sunhune.org/sh-project-group/php-oop-lib.git
git fetch framework
git merge framework/feature/update_base --allow-unrelated-histories
```

這種方式第一次 merge 較容易產生大量衝突，通常只建議在確定能處理衝突時使用。

### 建議固定流程
日常開發：

```bash
git switch main
git pull origin main
git switch -c feature/xxx
git add .
git commit -m "..."
git push -u origin feature/xxx
```

更新框架：

```bash
git switch main
git pull origin main
git fetch framework
git merge framework/feature/update_base
git push origin main
```

核心規則：

```text
不要刪 .git
origin 管專案自己的 repo
framework 管框架來源 repo
專案透過 merge framework/feature/update_base 吃框架更新
```

## 相關文件
- `backend/lib/sh_php_oop_tools/README.md`
- `backend/lib/sh_php_oop_tools/doc_sh_php_oop_tools.md`
- `backend/lib/sh_php_oop_tools/INIT_sh_php_oop_tools.md`
