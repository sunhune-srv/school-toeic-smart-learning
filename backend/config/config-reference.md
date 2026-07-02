# testing_web Config 設定參考

本文件說明 `backend/config/config.json` 與 `backend/config/def_config.json` 的設定用途、型別、範例值與安全注意事項。

- `config.json`：實際站台設定，可能包含資料庫密碼、Turnstile private token、app key，不應提交到公開 repository。
- `def_config.json`：框架預設設定，用於補齊預設值與作為設定範本。
- 文件中的 secret 範例都用 placeholder，不代表真實值。

## 產生 app_key

在 Ubuntu / SSH 執行：

```bash
openssl rand -base64 48
```

會得到類似：

```txt
n2EJm3...一長串隨機字串...Q9s=
```

放入 JSON 時：

```json
"app_key": "貼上 openssl 產生的字串"
```

也可以使用 hex 格式：

```bash
openssl rand -hex 32
```

建議正式環境使用 `base64 48` 或 `hex 32`，並妥善備份。`app_key` 改變後，既有使用舊 key 簽章的 token、upload session、部分驗證狀態可能會失效。

驗證 JSON 語法：

```bash
php -r 'json_decode(file_get_contents("/disk-2/web/testing_web/backend/config/config.json"), true, 512, JSON_THROW_ON_ERROR); echo "json ok\n";'
```

## 基礎設定

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `sh_tools_lib_version` | string | `"0.0.1"` | 指定 `backend/lib/sh_php_oop_tools/` 載入版本。`0.0.1` 會對應到資料夾 `0_0_1`。 |
| `app_env` | string | `"development"`, `"staging"`, `"production"` | 應用環境標記。migration 會記錄此值；也可作為未來切換正式/測試行為的依據。 |
| `debug` | bool | `false` | 除錯模式預留開關。目前核心流程沒有大量直接使用。正式環境應保持 `false`，避免未來接上錯誤輸出後洩漏路徑、SQL、stack trace。 |
| `app_key` | string | `"openssl rand -base64 48 的輸出"` | 應用主密鑰，用於 HMAC、token 雜湊、API key 識別、upload session token 驗證等。正式環境不可留空。 |

## Security

### `security`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `security.enable_csrf` | bool | `true` | 是否啟用 CSRF middleware。寫入型 API 建議開啟。 |
| `security.enable_cors` | bool | `false` | 是否啟用 CORS middleware。同源前端通常不需要開啟。跨網域前端才需要設定。 |

### `security.cors`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `security.cors.allow_origins` | array | `["https://example.com"]` | 允許跨來源請求的 Origin 白名單。若 `allow_credentials=true`，不要使用 `*`。 |
| `security.cors.allow_methods` | array | `["GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"]` | 允許的 HTTP methods。 |
| `security.cors.allow_headers` | array | `["Content-Type", "Authorization", "X-CSRF-Token"]` | 允許瀏覽器送出的 request headers。 |
| `security.cors.allow_credentials` | bool | `true` | 是否允許 cookie / session credential 跨域傳送。開啟時 Origin 必須是明確白名單。 |

### `security.csrf`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `security.csrf.methods` | array | `["POST", "PUT", "PATCH", "DELETE"]` | 需要 CSRF token 的 HTTP methods。 |
| `security.csrf.header` | string | `"x-csrf-token"` | 從 request header 讀取 token 的欄位名稱。 |
| `security.csrf.field` | string | `"_csrf"` | 從表單或 request body 讀取 token 的欄位名稱。 |
| `security.csrf.session_key` | string | `"csrf_token"` | CSRF token 存在 session 中的 key。 |
| `security.csrf.ttl` | int | `7200` | token 有效秒數。 |
| `security.csrf.max_tokens` | int | `10` | 同一 session 可保留的 token 數量上限。 |
| `security.csrf.consume` | bool | `false` | 是否驗證成功後消耗 token。開啟可降低重放風險，但多分頁/重試較容易失敗。 |
| `security.csrf.fail_status` | int | `419` | CSRF 驗證失敗時回傳的 HTTP 狀態碼。 |

### `security.headers`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `security.headers.enabled` | bool | `true` | 是否輸出框架安全 headers，例如 CSP、X-Frame-Options、Referrer-Policy 等。 |
| `security.headers.csp_report_only` | bool | `true` | CSP 是否只回報不阻擋。正式鎖 CSP 前可先用 `true` 觀察。 |
| `security.headers.hsts.enabled` | bool | `false` | 是否啟用 HSTS。確認 HTTPS 長期穩定後才建議開啟。 |
| `security.headers.hsts.max_age` | int | `31536000` | HSTS 有效秒數。`31536000` 約 1 年。 |
| `security.headers.hsts.include_subdomains` | bool | `false` | 是否讓所有子網域也強制 HTTPS。開啟前要確認所有子網域都有有效 HTTPS。 |
| `security.headers.hsts.preload` | bool | `false` | 是否加入 HSTS preload 指示。若送出到瀏覽器 preload 清單，回復成本高，需謹慎。 |

正式 HTTPS 穩定時可使用：

```json
"hsts": {
  "enabled": true,
  "max_age": 31536000,
  "include_subdomains": false,
  "preload": false
}
```

## Logging

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `logging.request_log` | bool | `true` | 是否寫入 request log。關閉可減少 log 量，但會降低追查能力。 |

## SQL Protection

`sql_protection` 用於 SQL 執行前檢查、replay journal、checkpoint 與備份保護。若尚未建立 age key、journal 目錄、checkpoint 目錄，正式啟用前應先跑 framework check。

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `sql_protection.enabled` | bool | `false` | 是否啟用 SQL protection。 |
| `sql_protection.mode` | string | `"enforce"` | 保護模式。`enforce` 代表前置條件不符合時可阻擋 SQL。 |
| `sql_protection.age_path` | string | `"age"` | age 加密工具路徑或命令名稱。 |
| `sql_protection.public_key_file` | string | `"/etc/testing-web/age/restore_recipient.txt"` | age recipient public key 檔案位置。建議放在 web root 外。 |
| `sql_protection.checkpoint_dir` | string | `"/var/backups/testing_web/checkpoints"` | checkpoint 備份輸出目錄。建議放在 web root 外。 |
| `sql_protection.journal_dir` | string | `"/var/lib/testing_web/replay_journal"` | replay journal 儲存目錄。建議放在 web root 外。 |
| `sql_protection.log_dir` | string | `"backend/logs/sql_protection"` | SQL protection log 目錄。相對路徑會以專案根目錄解析。 |
| `sql_protection.require_public_key` | bool | `true` | 是否要求 public key 檔存在。 |
| `sql_protection.require_age_binary` | bool | `false` | 是否要求 age binary 可執行。正式啟用加密 checkpoint 時建議確認可用。 |
| `sql_protection.block_sql_when_invalid` | bool | `true` | 前置檢查失敗時是否阻擋 SQL。正式保護建議 `true`。 |
| `sql_protection.checkpoint_tmp_dir` | string | `"/var/backups/testing_web/tmp"` | checkpoint 暫存目錄。建議放在 web root 外。 |
| `sql_protection.journal_enabled` | bool | `true` | 是否記錄 replay journal。 |
| `sql_protection.journal_fail_closed` | bool | `true` | journal 寫入失敗時是否 fail-closed。`true` 較安全但可能阻擋 SQL。 |
| `sql_protection.journal_record_select` | bool | `false` | 是否記錄 SELECT。開啟會增加大量 journal，且可能記錄敏感查詢。 |
| `sql_protection.journal_store_params` | bool | `true` | 是否記錄 SQL bind parameters。方便 replay，但要注意敏感資料保護。 |
| `sql_protection.encrypt_checkpoints` | bool | `true` | checkpoint 是否加密。正式環境建議 `true`。 |
| `sql_protection.archive_plaintext_cleanup` | bool | `true` | 加密後是否清理明文暫存。正式環境建議 `true`。 |

## Framework Check

`framework_check` 控制 `backend/console/framework_check.php` 的檢查項目。

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `framework_check.enabled` | bool | `true` | 是否啟用框架檢查工具。 |
| `framework_check.check_sql` | bool | `true` | 是否檢查 SQL 設定完整性。 |
| `framework_check.check_sql_read` | bool | `true` | 是否實際測試 SQL read 能力。 |
| `framework_check.check_age` | bool | `true` | 是否檢查 age 加密工具。 |
| `framework_check.check_sql_protection` | bool | `true` | 是否檢查 SQL protection 前置條件。 |
| `framework_check.check_mariadb_binlog` | bool | `true` | 是否檢查 MariaDB binlog 相關狀態。 |
| `framework_check.check_checkpoint` | bool | `true` | 是否檢查 checkpoint 相關目錄與狀態。 |

執行範例：

```bash
php /disk-2/web/testing_web/backend/console/framework_check.php
php /disk-2/web/testing_web/backend/console/framework_check.php --json
```

## Migration

### `migration.backup`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `migration.backup.enabled` | bool | `false` | migration 前是否自動備份資料庫。正式環境會強制備份並拒絕 CLI `--no-backup`。 |
| `migration.backup.dir` | string | `"backend/database/DB_backup"` | 備份輸出目錄。正式環境建議放在 web root 外或限制權限。 |
| `migration.backup.mysqldump_path` | string | `"mysqldump"` | MySQL/MariaDB 備份命令路徑。 |
| `migration.backup.pg_dump_path` | string | `"pg_dump"` | PostgreSQL 備份命令路徑。 |

### `migration.write_lock`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `migration.write_lock.enabled` | bool | `false` | migration 期間是否啟用 application write lock，阻擋寫入型請求。 |
| `migration.write_lock.retry_after` | int | `120` | write lock 期間回應 client 可稍後重試的秒數。 |

## SQL

`sql` 是主要資料庫連線設定。`password` 屬於敏感資料，不應出現在文件、log 或公開 repository。

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `sql.enabled` | bool | `true` | 是否啟用主要 SQL 功能。若為 `false`，部分 SQL 操作會被阻擋。 |
| `sql.ip` | string | `"127.0.0.1"` | 資料庫 host 或 IP。 |
| `sql.account` | string | `"app_user"` | 資料庫帳號。建議使用最小權限帳號。 |
| `sql.password` | string | `"********"` | 資料庫密碼。不得提交公開 repository。 |
| `sql.db_name` | string | `"database_name"` | 資料庫名稱。 |

目前程式也支援部分可選 SQL 欄位，例如 `driver`、`port`、`schema`、`password_can_blank`、`allow_use_domain_in_ip`、`dns_check_interval_sec`、`connect_max_attempts`。若未設定，migration/console 會套用內建預設值。

## SQL2

`sql2` 目前存在於部分 `config.json`，但核心程式搜尋結果顯示主要流程使用 `sql`，沒有看到核心直接讀取 `sql2`。因此它比較像舊版或自訂程式可用的第二組資料庫設定。

| 參數 | 型別 | 範例 | 用途與注意事項 |
|---|---:|---|---|
| `sql2.ip` | string | `"127.0.0.1"` | 第二組資料庫 host。核心目前未直接使用。 |
| `sql2.account` | string | `"readonly_user"` | 第二組資料庫帳號。 |
| `sql2.password` | string | `"********"` | 第二組資料庫密碼。不得提交公開 repository。 |
| `sql2.db_name` | string | `"other_database"` | 第二組資料庫名稱。 |

如果專案沒有自訂程式使用 `sql2`，可視為保留設定。

## Cloudflare Turnstile

`turnstile` 用於 Cloudflare Turnstile 機器人驗證。`public_token` 給前端使用，`private_token` 只能留在後端。

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `turnstile.enabled` | bool | `false` | 是否啟用 Turnstile 驗證流程。 |
| `turnstile.public_token` | string | `"0x4AAAA..."` | Turnstile site key，可提供給前端。 |
| `turnstile.private_token` | string | `"********"` | Turnstile secret key，只能存在後端 config，不可外洩。 |
| `turnstile.verify_url` | string | `"https://challenges.cloudflare.com/turnstile/v0/siteverify"` | Cloudflare 驗證 API URL。通常不需要修改。 |
| `turnstile.timeout_sec` | int | `5` | 後端呼叫 Turnstile verify API 的 timeout 秒數。 |
| `turnstile.clearance_ttl` | int | `3600` | 使用者通過驗證後，在 session 中保留 clearance 的秒數。 |

## Rate Limit

`rate_limit` 控制 API route 的預設限流、分級防禦、Turnstile challenge 與 hard abuse ban。

### `rate_limit`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `rate_limit.enabled` | bool | `false` | 是否啟用 rate limit。關閉時 `rate_protected()` 不會阻擋。 |
| `rate_limit.default_policy` | string | `"default"` | 未特別指定 policy 的 API route 預設使用哪個 policy。 |

### `rate_limit.identity`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `rate_limit.identity.trust_cf_connecting_ip` | bool | `false` | 是否信任 Cloudflare `CF-Connecting-IP`。只有確認流量都經 Cloudflare 時才應開啟。 |
| `rate_limit.identity.client_cookie` | string | `"tw_client_id"` | 用於辨識 client 的 cookie 名稱，協助降低共用 IP 誤判。 |

### `rate_limit.hard_abuse`

| 參數 | 型別 | 範例 / 預設 | 用途與注意事項 |
|---|---:|---|---|
| `rate_limit.hard_abuse.enabled` | bool | `true` | 是否啟用明顯惡意流量的硬阻擋。 |
| `rate_limit.hard_abuse.block_status` | int | `403` | hard abuse 命中時回傳狀態碼。 |
| `rate_limit.hard_abuse.auto_ban` | bool | `true` | 是否自動 ban 達到分數門檻的來源。 |
| `rate_limit.hard_abuse.ban_seconds` | int | `86400` | 自動 ban 秒數，`86400` 為 1 天。 |
| `rate_limit.hard_abuse.ban_score_threshold` | int | `100` | 分數達此值後觸發 ban。 |
| `rate_limit.hard_abuse.score_decay_half_life_sec` | int | `900` | 分數衰減半衰期秒數。數值越小，恢復越快。 |
| `rate_limit.hard_abuse.suspicious_path_score` | int | `100` | 命中可疑路徑時增加的分數。 |
| `rate_limit.hard_abuse.block_suspicious_paths` | bool | `true` | 是否直接阻擋可疑路徑。 |
| `rate_limit.hard_abuse.suspicious_path_needles` | array | `["/.env", "/.git", "/wp-admin"]` | 可疑路徑關鍵字。命中通常代表掃描或攻擊。 |

### Policy 共通欄位

`rate_limit.policies` 底下每個 policy 都是同一套結構，依 `type` 使用不同欄位。

| 欄位 | 型別 | 範例 | 用途 |
|---|---:|---|---|
| `enabled` | bool | `true` | 是否啟用該 policy。 |
| `type` | string | `"token_bucket"`, `"fixed_window"` | 限流演算法。 |
| `identifier` | string | `"client"`, `"ip"`, `"user"` | 以什麼身份計算流量。 |
| `capacity` | int | `120` | token bucket 最大容量。只用於 `token_bucket`。 |
| `refill_per_sec` | int / float | `2` | 每秒補回 token 數。只用於 `token_bucket`。 |
| `cost` | int | `1` | 單次請求消耗 token 數。只用於 `token_bucket`。 |
| `window_sec` | int | `60` | fixed window 長度秒數。只用於 `fixed_window`。 |
| `max_requests` | int | `30` | 每個 window 允許請求數。只用於 `fixed_window`。 |
| `on_limit` | string | `"reject"`, `"turnstile"` | 超限後行為。`reject` 直接拒絕，`turnstile` 要求機器人驗證。 |

### 內建 policies

| 參數 | 預設 | 用途與注意事項 |
|---|---|---|
| `rate_limit.policies.default.enabled` | `true` | 預設 API policy 是否啟用。 |
| `rate_limit.policies.default.type` | `"token_bucket"` | 預設 API 使用 token bucket。 |
| `rate_limit.policies.default.identifier` | `"client"` | 以 client cookie / client identity 計算。 |
| `rate_limit.policies.default.capacity` | `120` | 可短時間 burst 的最大 token。 |
| `rate_limit.policies.default.refill_per_sec` | `2` | 每秒補 2 個 token。 |
| `rate_limit.policies.default.cost` | `1` | 每次 request 消耗 1 token。 |
| `rate_limit.policies.default.on_limit` | `"reject"` | 超限直接拒絕。 |
| `rate_limit.policies.strict.enabled` | `true` | 嚴格 policy 是否啟用。 |
| `rate_limit.policies.strict.type` | `"fixed_window"` | 使用固定時間窗。 |
| `rate_limit.policies.strict.identifier` | `"ip"` | 以 IP 計算，較容易誤傷共用 IP。 |
| `rate_limit.policies.strict.window_sec` | `60` | 60 秒視窗。 |
| `rate_limit.policies.strict.max_requests` | `30` | 每 60 秒最多 30 次。 |
| `rate_limit.policies.strict.on_limit` | `"turnstile"` | 超限要求 Turnstile。 |
| `rate_limit.policies.login.enabled` | `true` | 登入類 policy 是否啟用。 |
| `rate_limit.policies.login.type` | `"fixed_window"` | 登入適合固定時間窗。 |
| `rate_limit.policies.login.identifier` | `"ip"` | 以 IP 計算登入嘗試。必要時可改為 user 或 client 降低共用 IP 誤傷。 |
| `rate_limit.policies.login.window_sec` | `600` | 10 分鐘視窗。 |
| `rate_limit.policies.login.max_requests` | `20` | 每 10 分鐘最多 20 次。 |
| `rate_limit.policies.login.on_limit` | `"turnstile"` | 超限要求 Turnstile。 |
| `rate_limit.policies.upload_init.enabled` | `true` | 建立上傳 session 的 policy 是否啟用。 |
| `rate_limit.policies.upload_init.type` | `"fixed_window"` | 限制短時間大量建立 upload token。 |
| `rate_limit.policies.upload_init.identifier` | `"user"` | 以登入 user 計算。 |
| `rate_limit.policies.upload_init.window_sec` | `60` | 60 秒視窗。 |
| `rate_limit.policies.upload_init.max_requests` | `5` | 每分鐘最多建立 5 個 upload session。 |
| `rate_limit.policies.upload_init.on_limit` | `"reject"` | 超限直接拒絕。 |
| `rate_limit.policies.upload_chunk.enabled` | `true` | 分片上傳 policy 是否啟用。 |
| `rate_limit.policies.upload_chunk.type` | `"token_bucket"` | 允許分片並行與 burst。 |
| `rate_limit.policies.upload_chunk.identifier` | `"user"` | 以登入 user 計算。 |
| `rate_limit.policies.upload_chunk.capacity` | `240` | 分片上傳 burst 容量。 |
| `rate_limit.policies.upload_chunk.refill_per_sec` | `8` | 每秒補 8 個 token，適合並行分片。 |
| `rate_limit.policies.upload_chunk.cost` | `1` | 每片消耗 1 token。 |
| `rate_limit.policies.upload_chunk.on_limit` | `"reject"` | 超限直接拒絕。 |

API 使用範例：

```php
$rt->post('/login', \ApiBootstrap\rate_protected('login', function (): void {
    // login handler
}));

$rt->get('/health', \ApiBootstrap\rate_protected('none', function (): void {
    \ShTools\http::response_http(200, ['status' => true], true);
}));
```

`'none'` 或 `false` 代表該 route 不套用 route-level rate limit，但 hard abuse gate 仍可能在 request 初始化階段執行。

## 建議正式環境設定摘要

```json
{
  "app_env": "production",
  "debug": false,
  "app_key": "由 openssl rand -base64 48 產生",
  "security": {
    "enable_csrf": true,
    "enable_cors": false,
    "headers": {
      "enabled": true,
      "csp_report_only": true,
      "hsts": {
        "enabled": true,
        "max_age": 31536000,
        "include_subdomains": false,
        "preload": false
      }
    }
  },
  "rate_limit": {
    "enabled": true,
    "default_policy": "default"
  }
}
```

## 安全注意事項

- `app_key`、`sql.password`、`turnstile.private_token` 是 secret，不要貼到 issue、文件、log、commit 或公開聊天室。
- `config.json` 應限制檔案權限，並避免被 web server 直接對外提供。
- 啟用 `trust_cf_connecting_ip` 前，必須確認來源流量只能從 Cloudflare 進來，否則 client 可偽造 IP header。
- HSTS `include_subdomains` 與 `preload` 具有較高回復成本，確認所有子網域 HTTPS 都穩定後再開。
- `debug` 在正式環境應保持 `false`。
