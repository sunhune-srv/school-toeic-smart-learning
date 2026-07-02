# ShTools 工具庫方法整理

`ShTools` 位於：

```text
backend/lib/sh_php_oop_tools/
```

版本由 `backend/config/config.json` 的 `sh_tools_lib_version` 控制。`0.0.1` 會轉成資料夾 `0_0_1`。若指定版本不存在，`autoload.php` 會 fallback 到 `0_0_0`。

## 類別總覽

| 類別 | 用途 | 版本 |
|---|---|---|
| `ShTools\validate` | 輸入驗證與轉型 | `0_0_1` |
| `ShTools\def` | 通用工具與舊 API 相容層 | `0_0_0`, `0_0_1` |
| `ShTools\request` | request method、query、post、json、headers、files | `0_0_1` |
| `ShTools\http` | JSON 回應、header、cookie、session、CORS | `0_0_0`, `0_0_1` |
| `ShTools\file` | 檔案、目錄、上傳、下載、壓縮解壓 | `0_0_0`, `0_0_1` |
| `ShTools\secure` | RSA、AES、密碼雜湊、TOTP、CSRF | `0_0_0`, `0_0_1` |
| `ShTools\sql` | SQL 執行、交易、鎖、schema 資訊 | `0_0_0`, `0_0_1` |
| `ShTools\log` | JSON log | `0_0_0`, `0_0_1` |
| `ShTools\discord` | Discord webhook | `0_0_0`, `0_0_1` |
| `ShTools\zoho_mail` | Zoho mail helper | `0_0_0`, `0_0_1` |
| `ShTools\Router` | HTTP route dispatch、CORS、CSRF middleware | `0_0_0`, `0_0_1` |
| `ShTools\viewer_token` | 文件瀏覽 token | `0_0_0`, `0_0_1` |
| `ShTools\CloudflareDns` | Cloudflare DNS API 與 DNS resolve | `0_0_1` |
| `ShTools\LetsEncryptService` | Let's Encrypt 憑證申請、更新、撤銷 | `0_0_1` |

## `validate`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `is_safe_string()` | `bool` | 檢查字串長度、UTF-8、控制字元與 bytes 限制 |
| `to_safe_string()` | `bool` | 驗證後輸出安全字串到參照變數 |
| `is_int_value()` | `bool` | 檢查整數格式、範圍、負號與前導零 |
| `to_int_value()` | `bool` | 驗證後輸出 `int` |
| `is_bool_value()` | `bool` | 接受 bool、`1/0`、`true/false`、`yes/no` 等 |
| `to_bool_value()` | `bool` | 驗證後輸出 `bool` |
| `is_safe_array()` | `bool` | 檢查陣列深度、節點數、key 長度 |
| `is_assoc_shape()` | `bool` | 檢查關聯陣列必填、選填與未知欄位 |
| `is_ipv4()` / `is_ipv6()` | `bool` | IP 格式檢查 |
| `is_bin()` / `is_dec()` / `is_hex()` | `bool` | 進位格式檢查 |
| `bin_to_dec()` / `dec_to_bin()` / `bin_to_hex()` / `hex_to_bin()` / `dec_to_hex()` / `hex_to_dec()` | `string` | 進位轉換 |
| `is_email_valid()` | `bool` | Email 格式與可選 DNS 檢查 |
| `isValidDateTime()` | `bool` | `Y-m-d H:i:s` 檢查 |

範例：

```php
$page = 1;
if (!\ShTools\validate::to_int_value($_GET['page'] ?? 1, $page, 1, 9999)) {
    \ShTools\http::response_http(400, ['msg' => 'invalid page']);
}
```

## `request`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `method()` | `string` | 取得 HTTP method，支援 override |
| `is_method()` | `bool` | 判斷是否為指定 method |
| `scheme()` / `is_https()` | `string` / `bool` | 取得協定與 HTTPS 判斷 |
| `host()` / `root_url()` / `full_url()` | `string` | 取得 host、根 URL、完整 URL |
| `uri_path()` / `segments()` / `tail_from_base()` | `string` / `array` | 取得路徑與分段 |
| `query()` / `get()` | `mixed` | 讀 GET query |
| `post()` / `put()` / `patch()` / `delete()` / `options()` | `mixed` | 讀 request body 或 fallback query |
| `input()` | `mixed` | 依指定順序從 json/post/query 取值 |
| `body_raw()` | `string` | 讀原始 request body |
| `json()` | `mixed` | 解析 JSON body |
| `headers()` / `header()` | `array` / `?string` | 讀 headers |
| `files()` / `file()` / `file_list()` / `file_first()` / `has_file()` | `mixed` / `array` / `bool` | 讀上傳檔 |
| `client_ip()` | `string` | 取得客戶端 IP |
| `get_http_info()` | `array` | 取得 request 摘要 |

## `http`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `response_http($code, $data, $terminate, $headers, $wrapString, $pretty)` | `void` | 設定 HTTP code、輸出 JSON，可選擇結束程式 |
| `set_cookie()` | `bool` | 設定 cookie，支援 secure、httponly、samesite |
| `get_cookie()` | `mixed` | 讀 cookie |
| `delete_cookie()` | `bool` | 刪除 cookie |
| `start_session()` | `void` | 安全啟動 session |
| `session_set()` / `session_get()` / `session_has()` / `session_unset_key()` | `void` / `mixed` / `bool` | session CRUD |
| `session_regenerate()` | `bool` | 重新產生 session id |
| `session_destroy_all()` | `void` | 清除 session 與 cookie |
| `get_header()` | `array` | 讀 header |
| `write_header()` | `bool` | 寫 header，會檢查 header name 與 CRLF |
| `remove_header()` | `bool` | 移除 header |
| `cors_apply()` | `bool` | 套用 CORS header 與 OPTIONS preflight |

## `file`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `read_json_file()` | `array` | 讀取 JSON 並限制最大 bytes |
| `create_directory()` | `string` | 建立目錄 |
| `send_download()` | `void` | 下載檔案或資料夾 |
| `read_upload()` | `array` | 讀取上傳或分片上傳 |
| `move_file()` | `string` | 移動檔案 |
| `rename()` | `string` | 重新命名 |
| `remove()` | `void` | 刪除檔案或目錄 |
| `check_path_exist()` | `bool` | 檢查路徑存在 |
| `check_path_valid_and_renew()` | `string` | 正規化並驗證路徑 |
| `check_path_allowed()` | `bool` | 路徑白名單檢查 |
| `get_dir_list()` | `array` | 列目錄 |
| `get_file_info()` | `array` | 檔案資訊 |
| `calculate_dir_used_size()` / `path_size_bytes()` | `int` | 容量計算 |
| `zip_paths()` / `unzip_to_dir()` | `string` / `array` | ZIP 壓縮與解壓 |
| `rar_create_paths()` / `unrar_to_dir()` | `string` / `array` | RAR 壓縮與解壓 |
| `tar_gz_create_paths()` / `untar_gz_to_dir()` | `string` / `array` | tar.gz 壓縮與解壓 |

## `secure`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `rsa_generate()` | `array` | 產生 RSA public/private key |
| `rsa_encrypt()` / `rsa_decrypt()` | `string` | RSA 加解密 |
| `rsa_sign()` / `rsa_verify()` | `string` / `bool` | RSA 簽章與驗章 |
| `aes_keygen()` | `string` | 產生 AES key，base64 格式 |
| `aes_encrypt()` / `aes_decrypt()` | `array` / `string` | AES-GCM 加解密 |
| `aes_encrypt_file_to_tmp()` / `aes_decrypt_file_to_tmp()` | `string` | 檔案加解密到暫存檔 |
| `move_from_tmp()` | `void` | 從暫存檔搬到目標路徑 |
| `hash_password()` / `verify_password()` | `string` / `bool` | 密碼雜湊與驗證 |
| `needs_rehash()` | `bool` | 判斷密碼 hash 是否需要升級 |
| `generate_pepper()` | `string` | 產生 pepper |
| `uuid_v4_compact()` | `string` | 產生 compact UUID |
| `secure_id()` | `string` | 產生安全隨機 ID |
| `cf_turnstile_check()` | `array` | Cloudflare Turnstile 驗證 |
| `totp_secret_generate()` | `string` | 產生 TOTP secret |
| `totp_provisioning_uri()` | `string` | 產生 `otpauth://` URI |
| `totp_verify()` | `bool` | 驗證 TOTP |
| `qrcode_png()` | `string` | 產生 QR Code PNG bytes |
| `csrf_get_token()` / `csrf_rotate_token()` | `string` | 取得或輪替 CSRF token |
| `csrf_clear_token()` | `void` | 清除 token list |
| `csrf_token_from_request()` | `?string` | 從 header/body/query 取 token |
| `csrf_validate_token()` / `csrf_validate_request()` | `bool` | 驗證 CSRF token |

## `sql`

`0_0_1` 使用 PDO，支援 MySQL 與 PostgreSQL。

| 方法 | 回傳 | 說明 |
|---|---|---|
| `execute_sql($sql, $params, $types)` | `array|bool` | SELECT 類回傳資料陣列，DML 回傳 bool |
| `begin()` / `commit()` / `rollback()` | `void` | 交易控制 |
| `in_transaction($fn)` | `mixed` | 以交易包住 callable |
| `lock_tables()` / `unlock_tables()` | `void` | 鎖表與解鎖 |
| `select()` | `array` | 僅允許 SELECT |
| `selectForUpdate()` | `array` | `SELECT ... FOR UPDATE` |
| `selectShared()` | `array` | shared lock select |
| `get_db_tables_name()` | `array` | 取得資料表清單 |
| `get_tables_index_name()` | `array` | 取得欄位資訊 |
| `get_enum_list()` | `array` | 取得 enum 值 |
| `get_last_insert_id()` | `int` | 最後 insert id |

範例：

```php
[$root_path, $config, $sql, $mailer] = \ApiBootstrap\app();

$rows = $sql->select(
    'SELECT * FROM users WHERE id = ?',
    [123],
    'i'
);
```

## `log`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `setting()` | `void` | 設定 log 目錄、大小、保留數、時區、prefix、pretty |
| `get_config()` | `array` | 取得 log 設定 |
| `write()` | `void` | 寫入 log |
| `write_with()` | `void` | 單次覆寫設定並寫入 log |

## `Router`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `__construct($opt)` | `Router` | 建立 Router |
| `get()` / `post()` / `put()` / `patch()` / `delete()` / `options()` / `head()` | `self` | 註冊方法路由 |
| `any()` | `self` | 註冊多方法路由 |
| `enable_cors()` / `disable_cors()` | `self` | 啟用或停用 CORS middleware |
| `enable_csrf()` / `disable_csrf()` | `self` | 啟用或停用 CSRF middleware |
| `csrf_token()` | `string` | 取得或輪替 CSRF token |
| `setNotFound()` | `self` | 設定 404 handler |
| `setMethodNotAllowed()` | `self` | 設定 405 handler |
| `setError()` | `self` | 設定例外 handler |
| `installGlobalExceptionHandler()` | `void` | 安裝全域例外處理 |
| `configureSessionLifetime()` | `void` | 設定 session lifetime |
| `startSession()` | `void` | 啟動 session |
| `dispatch()` | `void` | 派發目前 request |
| `tail()` | `array` | 取得路由尾段 |
| `headers()` / `header()` | `array` / `?string` | 讀 headers |
| `display_log()` | `void` | 控制是否顯示錯誤 |

## `viewer_token`

| 方法 | 回傳 | 說明 |
|---|---|---|
| `create()` | `array` | 建立檔案瀏覽 token |
| `validate()` | `?array` | 驗證 token，成功回傳 token metadata |
| `destroy()` | `void` | 讓 token 失效 |
| `cleanup()` | `void` | 清理過期 token |

## Cloudflare / Let's Encrypt

`0_0_1` 另外包含 DNS 與 ACME 相關類別：

| 類別 | 常用方法 |
|---|---|
| `CloudflareDns` | `api_verify_token()`, `api_get_zone_id_by_name()`, `api_list_records()`, `api_create_record()`, `api_update_record()`, `api_delete_record()`, `api_upsert_txt()`, `resolve_txt()`, `wait_for_txt()` |
| `AcmePhpProvider` | `issue()`, `renew()`, `reissue()`, `revoke()`, `finalize_issue()` |
| `LetsEncryptService` | `issue_certificate()`, `renew_certificate()`, `reissue_certificate()`, `revoke_certificate()` |

