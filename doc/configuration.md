# 設定檔與初始化參數

## 設定檔位置

| 檔案 | 用途 |
|---|---|
| `backend/config/def_config.json` | 預設設定範本，可提交版本控制 |
| `backend/config/config.json` | 本機/正式環境實際設定，已由 `.gitignore` 忽略 |

`ApiBootstrap\config()` 讀取順序：

1. 優先讀 `backend/config/config.json`。
2. 若讀取失敗，改讀 `backend/config/def_config.json`。
3. 若都失敗，回傳空陣列。

## 設定格式

```json
{
  "sh_tools_lib_version": "0.0.1",
  "enable_csrf": true,
  "enable_cors": true,
  "sql": {
    "ip": "127.0.0.1",
    "account": "db_user",
    "password": "********",
    "db_name": "database_name",
    "password_can_blank": false,
    "port": 3306,
    "allow_use_domain_in_ip": true,
    "dns_check_interval_sec": 60,
    "connect_max_attempts": 5,
    "driver": "mysql",
    "schema": null
  }
}
```

## 根層參數

| 參數 | 型態 | 預設/來源 | 說明 |
|---|---:|---|---|
| `sh_tools_lib_version` | `string` | `0.0.0` fallback | 指定 `ShTools` 版本。`0.0.1` 會轉為資料夾 `0_0_1` |
| `enable_csrf` | `bool` | `false` | 是否在 `api.php` / `view.php` 建立 Router 時啟用 CSRF middleware |
| `enable_cors` | `bool` | `false` | 是否啟用 CORS middleware |
| `sql` | `object` | `{}` | SQL 連線設定，由 `ApiBootstrap\ManagedSql` 使用 |

## SQL 參數

| 參數 | 型態 | 預設 | 說明 |
|---|---:|---|---|
| `ip` | `string` | 必填 | 資料庫主機，可為 IP 或網域 |
| `account` | `string` | 必填 | 資料庫帳號 |
| `password` | `string` | 視 `password_can_blank` | 資料庫密碼 |
| `db_name` | `string` | 必填 | 資料庫名稱 |
| `password_can_blank` | `bool` | `false` | 是否允許空密碼 |
| `port` | `int` | `3306` | 連線 port；PostgreSQL 通常為 `5432` |
| `allow_use_domain_in_ip` | `bool` | `true` | 是否允許 `ip` 欄位使用網域並做 DNS 解析 |
| `dns_check_interval_sec` | `int` | `60` | DNS 快取檢查間隔 |
| `connect_max_attempts` | `int` | `5` | 連線最大嘗試次數 |
| `driver` | `string` | `mysql` | `mysql`、`pgsql`、`postgres`、`postgresql` |
| `schema` | `string|null` | `null` | PostgreSQL schema，未設定時通常使用 `public` |

## CORS 預設政策

`api.php` 與 `view.php` 會依 `enable_cors` 組成以下政策：

```php
[
    'allow_origins' => [],
    'allow_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allow_headers' => ['Content-Type', 'Authorization', 'X-CSRF-Token'],
    'allow_credentials' => true,
]
```

| 欄位 | 說明 |
|---|---|
| `allow_origins` | 允許跨網域讀取回應的 Origin 清單。空陣列代表不允許任何跨網域 Origin |
| `allow_methods` | 預檢與實際請求允許的方法 |
| `allow_headers` | 預檢允許的 request headers |
| `allow_credentials` | 是否允許 cookie / credentials |

## CSRF 預設政策

```php
[
    'methods' => ['POST', 'PUT', 'PATCH', 'DELETE'],
    'header' => 'x-csrf-token',
    'field' => '_csrf',
    'session_key' => 'csrf_token',
    'ttl' => 7200,
    'max_tokens' => 10,
    'consume' => false,
    'fail_status' => 419,
]
```

| 欄位 | 型態 | 說明 |
|---|---:|---|
| `methods` | `array` | 需要 CSRF 驗證的 HTTP methods |
| `header` | `string` | 從哪個 header 讀 token |
| `field` | `string` | 從 body/query 哪個欄位讀 token |
| `session_key` | `string` | session 內保存 token list 的 key |
| `ttl` | `int` | token 存活秒數 |
| `max_tokens` | `int` | 同一 session 最多保存 token 數 |
| `consume` | `bool` | 是否驗證後消耗 token；`false` 可重複使用到過期 |
| `fail_status` | `int` | 驗證失敗 HTTP 狀態碼，預設 419 |

## `ApiBootstrap\make_router()` 參數

```php
$rt = \ApiBootstrap\make_router($errorLog, $opt);
```

| 參數 | 型態 | 說明 |
|---|---:|---|
| `$errorLog` | `string` | Router 內部錯誤記錄檔 |
| `$opt` | `array` | Router 初始化覆寫設定 |

`$opt` 可用欄位：

| key | 型態 | 預設 | 說明 |
|---|---:|---|---|
| `strict_types` | `bool` | `true` | 寫入 Router 設定值供內部參考，不會動態改變 PHP `declare` |
| `timezone` | `string` | `Asia/Taipei` | Router 初始化時區 |
| `session` | `bool` | `true` | 是否啟用 session |
| `session_lifetime` | `int` | `7200` | session 存活秒數 |
| `display_log` | `bool` | `false` | 是否顯示內部錯誤資訊 |
| `install_global_exception_handler` | `bool` | `true` | 是否安裝全域例外處理器 |
| `enable_cors` | `bool` | `false` | 是否啟用 CORS |
| `cors_policy` | `array` | `[]` | CORS 規則 |
| `enable_csrf` | `bool` | `false` | 是否啟用 CSRF |
| `csrf_policy` | `array` | `[]` | CSRF 規則 |

## `ManagedSql` 回傳行為

當 SQL 設定缺失、連線失敗或進入冷卻期時，`ManagedSql` 會依呼叫方法回傳 fallback：

| 方法類型 | 失敗回傳 |
|---|---|
| `get_last_insert_id()` | `0` |
| `select()`、`selectForUpdate()`、`selectShared()` | `[]` |
| `get_db_tables_name()`、`get_tables_index_name()`、`get_enum_list()` | `[]` |
| `execute_sql()` 執行查詢類 SQL | `[]` |
| `execute_sql()` 執行 DML/DDL | `false` |
| 其他方法 | `false` |

冷卻期預設由 `SQL_RETRY_INTERVAL_SEC = 300` 控制，避免每次 request 都重複建立失敗連線。

