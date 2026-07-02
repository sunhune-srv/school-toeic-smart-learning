# sh_php_oop_tools API 文件

> 命名空間: `ShTools`  
> 目前維護版本: `0_0_0`, `0_0_1`  
> 對應路徑:  
> `backend/lib/sh_php_oop_tools/0_0_0/sh_php_oop_tools.php`  
> `backend/lib/sh_php_oop_tools/0_0_1/sh_php_oop_tools.php`

---

## 1. 版本對照

| 功能區塊 | `0_0_0` | `0_0_1` | 說明 |
|---|---|---|---|
| `def` | Yes | Yes | `0_0_1` 中部分驗證/轉換改由 `validate` 實作，`def` 保留相容呼叫 |
| `validate` | No | Yes | 新增安全輸入檢查與轉型（bool 回傳，不丟出例外給呼叫端） |
| `request` | No | Yes | 新增請求輸入整合（method/header/query/post/json/files/url） |
| `http` | Yes | Yes | `0_0_1` 增加 `cors_apply()` 並與 `request` 整合 |
| `secure` | Yes | Yes | `0_0_1` 新增 TOTP + CSRF token list/TTL 機制 |
| `sql` | MySQLi | PDO | `0_0_1` 支援 `mysql` 與 `pgsql` |
| `Router` | Yes | Yes | `0_0_1` 新增 CORS/CSRF middleware 與 `csrf_token()` |

---

## 2. 載入方式

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/lib/sh_php_oop_tools/autoload.php';
```

`autoload.php` 會讀 `backend/config/config.json` 的 `sh_tools_lib_version`，找不到則 fallback `0_0_0`。

---

## 3. `ShTools\validate`（僅 `0_0_1`）

用途: 針對輸入資料做「檢查」與「轉型」，所有 public 方法都採安全模式處理，失敗回傳 `false` 或丟出受控例外（轉換函式本身回傳 bool）。

### 3.1 字串/整數/布林/陣列檢查與轉型

| 方法 | 輸入重點 | 輸出 | 可用版本 |
|---|---|---|---|
| `is_safe_string($value, ...): bool` | 檢查字串長度、UTF-8、控制字元、換行、bytes 限制 | `true/false` | `0_0_1` |
| `to_safe_string($value, &$out, ...): bool` | 通過檢查後輸出 string 到 `$out` | `true/false` | `0_0_1` |
| `is_int_value($value, ...): bool` | 檢查整數格式、範圍、前導零、負號規則 | `true/false` | `0_0_1` |
| `to_int_value($value, &$out, ...): bool` | 通過後輸出 `int` 到 `$out` | `true/false` | `0_0_1` |
| `is_bool_value($value, ...): bool` | 檢查 bool/`1`/`0`/`true`/`false`/`yes`/`no` 等 | `true/false` | `0_0_1` |
| `to_bool_value($value, &$out, ...): bool` | 通過後輸出 `bool` 到 `$out` | `true/false` | `0_0_1` |
| `is_safe_array($value, ...): bool` | 檢查陣列最大節點數、深度、key 長度 | `true/false` | `0_0_1` |
| `is_assoc_shape($value, $required, $optional, $rejectUnknown): bool` | 檢查鍵名結構與必填欄位 | `true/false` | `0_0_1` |

### 3.2 格式與進位

| 方法 | 輸入重點 | 輸出 | 可用版本 |
|---|---|---|---|
| `is_ipv4(string $ip, bool $strict=true): bool` | IPv4 格式，`strict=true` 禁前導零 | `true/false` | `0_0_1` |
| `is_ipv6(string $ip, bool $strict=true): bool` | IPv6 格式，`strict=true` 做正規壓縮比對 | `true/false` | `0_0_1` |
| `is_bin(string $s): bool` | 是否二進位字串 | `true/false` | `0_0_1` |
| `is_dec(string $s): bool` | 是否十進位整數字串 | `true/false` | `0_0_1` |
| `is_hex(string $s): bool` | 是否十六進位字串（允許 `0x` 前綴） | `true/false` | `0_0_1` |
| `bin_to_dec(string $bin): string` | 二進位轉十進位 | 十進位字串 | `0_0_1` |
| `dec_to_bin(string\|int $dec): string` | 十進位轉二進位 | 二進位字串 | `0_0_1` |
| `bin_to_hex(string $bin): string` | 二進位轉十六進位 | 十六進位字串 | `0_0_1` |
| `hex_to_bin(string $hex): string` | 十六進位轉二進位 | 二進位字串 | `0_0_1` |
| `dec_to_hex(string\|int $dec): string` | 十進位轉十六進位 | 十六進位字串 | `0_0_1` |
| `hex_to_dec(string $hex): string` | 十六進位轉十進位 | 十進位字串 | `0_0_1` |
| `is_email_valid(string $email, bool $checkDns=true): bool` | email 格式與 DNS 檢查 | `true/false` | `0_0_1` |
| `isValidDateTime(string $str): bool` | `Y-m-d H:i:s` 格式檢查 | `true/false` | `0_0_1` |

範例:

```php
$ok = \ShTools\validate::is_int_value($_POST['page'] ?? null, 1, 9999);
$page = 0;
if (!\ShTools\validate::to_int_value($_POST['page'] ?? null, $page, 1, 9999)) {
    \ShTools\http::response_http(400, ['msg' => 'page invalid']);
}
```

---

## 4. `ShTools\def`（`0_0_0`, `0_0_1`）

用途: 通用工具。`0_0_1` 中多個舊方法會轉呼叫 `validate`，確保舊版程式可繼續使用。

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `is_ipv4()`, `is_ipv6()` | IP 檢查（相容層） | `string -> bool` | `0_0_0`, `0_0_1` |
| `is_bin()`, `is_dec()`, `is_hex()` | 進位格式檢查 | `string -> bool` | `0_0_0`, `0_0_1` |
| `bin_to_dec()`, `dec_to_bin()`, `bin_to_hex()`, `hex_to_bin()`, `dec_to_hex()`, `hex_to_dec()` | 進位轉換 | `string/int -> string` | `0_0_0`, `0_0_1` |
| `is_email_valid()`, `isValidDateTime()` | 常用格式驗證 | `string -> bool` | `0_0_0`, `0_0_1` |
| `random_int(int $start, int $end, int $times=1)` | 安全亂數整數陣列 | `-> array<int>` | `0_0_0`, `0_0_1` |
| `random_string(array $word_list, int $lenth=1, int $times=1)` | 從字元池組字串 | `-> array<string>` | `0_0_0`, `0_0_1` |
| `current_datetime(?string $timezone=null)` | 取得 `Y-m-d H:i:s` | `-> string` | `0_0_0`, `0_0_1` |
| `current_datetime_utc()` | 取得 UTC 時間字串 | `-> string` | `0_0_0`, `0_0_1` |
| `timeStringToSeconds(string $timeStr)` | `H:M:S` 轉秒 | `-> int` | `0_0_0`, `0_0_1` |
| `dateTimeToSeconds(string $dateTime)` | `strtotime` 時間轉秒 | `-> int` | `0_0_0`, `0_0_1` |
| `image_file_to_base64(...)` | 圖片檔轉 base64/data-uri | `-> string` | `0_0_1` |

範例:

```php
$token = \ShTools\secure::secure_id(32, 'base62');
$now = \ShTools\def::current_datetime('Asia/Taipei');
```

---

## 5. `ShTools\request`（僅 `0_0_1`）

用途: 請求資料讀取。建議用這個 class 取代直接讀 `$_GET/$_POST/$_SERVER`。

### 5.1 URL / Method

| 方法 | 功能 | 輸入/輸出 |
|---|---|---|
| `method(bool $allowOverride=true)` | 取得 HTTP method，支援 override | `-> string` |
| `is_method(string\|array $methods, bool $allowOverride=true)` | 是否命中方法清單 | `-> bool` |
| `scheme()` | `http` / `https` | `-> string` |
| `is_https()` | 是否 https | `-> bool` |
| `host()` | host（含必要 port） | `-> string` |
| `root_url()` | 根網址（例如 `https://example.com`） | `-> string` |
| `full_url(bool $withQuery=true)` | 完整網址 | `-> string` |
| `uri_path()` | 請求 path | `-> string` |
| `segments(bool $decode=true)` | path 分段 | `-> array<string>` |
| `tail_from_base(string $basePath, bool $decode=true)` | 取得 base 後的尾段參數 | `-> array<string>` |

### 5.2 Query / Body / Header / File

| 方法 | 功能 | 輸入/輸出 |
|---|---|---|
| `query(?string $key=null, mixed $default=null)` | 讀取 GET 參數 | `mixed` |
| `get(?string $key=null, mixed $default=null)` | `query()` 別名 | `mixed` |
| `post(?string $key=null, mixed $default=null, int $maxBytes=2000000)` | 讀取 form/body | `mixed` |
| `put(...)`, `patch(...)`, `delete(...)`, `options(...)` | 讀取 body，找不到可回退 query | `mixed` |
| `head(?string $key=null, mixed $default=null)` | HEAD 參數讀取（query） | `mixed` |
| `input(string $key, mixed $default=null, array $order=['json','post','query'])` | 多來源優先序讀取 | `mixed` |
| `body_raw(int $maxBytes=2000000)` | 原始 request body | `string` |
| `json(?string $key=null, mixed $default=null, int $maxBytes=2000000)` | JSON body 讀取 | `mixed` |
| `headers()` | 全部 header（小寫 key） | `array<string,string>` |
| `header(string $name, ?string $default=null)` | 讀單一 header | `?string` |
| `files(?string $key=null, mixed $default=[])` | 讀 `$_FILES` | `mixed` |
| `file(string $key, mixed $default=null)` | 讀單一欄位檔案資訊 | `mixed` |
| `file_list(string $key)` | 扁平化同名多檔 | `array<array<string,mixed>>` |
| `file_first(string $key)` | 取第一個檔案 | `?array` |
| `has_file(string $key)` | 是否有有效上傳檔案 | `bool` |
| `client_ip(bool $trustProxy=false)` | 取得客戶端 IP | `string` |
| `get_http_info()` | 回傳 request 摘要資訊 | `array<string,mixed>` |

範例:

```php
$id = \ShTools\request::get('id', null);
$payload = \ShTools\request::json();
$csrf = \ShTools\request::header('x-csrf-token');
$tail = \ShTools\request::tail_from_base('/api/user');

if (\ShTools\request::has_file('avatar')) {
    $avatar = \ShTools\request::file_first('avatar');
}
```

---

## 6. `ShTools\http`（`0_0_0`, `0_0_1`）

用途: 回應輸出、cookie/session 操作、CORS 輔助。

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `method()` | 取得 method（`0_0_1` 轉呼叫 request） | `-> string` | `0_0_0`, `0_0_1` |
| `segments(bool $decode=true)` | 取得 URL 分段 | `-> array` | `0_0_0`, `0_0_1` |
| `response_http(int $code, mixed $data, bool $terminate=true, array $headers=[], bool $wrapString=true, bool $pretty=false)` | 統一 JSON 輸出 | `-> void` | `0_0_0`, `0_0_1` |
| `get_http_info()` | request 摘要資訊 | `-> array` | `0_0_0`, `0_0_1` |
| `set_cookie(...)` | 設定 cookie（含 secure/samesite） | `-> bool` | `0_0_0`, `0_0_1` |
| `get_cookie(string $name, mixed $default=null)` | 讀 cookie | `mixed` | `0_0_0`, `0_0_1` |
| `delete_cookie(string $name, string $path='/', ?string $domain=null, string $samesite='Strict')` | 刪 cookie | `-> bool` | `0_0_0`, `0_0_1` |
| `start_session(...)` | 安全 session 初始化 | `-> void` | `0_0_0`, `0_0_1` |
| `session_set()`, `session_get()`, `session_has()`, `session_unset_key()` | session CRUD | `void/mixed/bool` | `0_0_0`, `0_0_1` |
| `session_regenerate(bool $deleteOld=true)` | rotate session id | `-> bool` | `0_0_0`, `0_0_1` |
| `session_destroy_all()` | 清除 session 與 cookie | `-> void` | `0_0_0`, `0_0_1` |
| `get_header(?string $select_key=null)` | 讀 header | `-> array` | `0_0_0`, `0_0_1` |
| `write_header(string $key, string $value)` | 寫 header（含名稱/CRLF 檢查） | `-> bool` | `0_0_0`, `0_0_1` |
| `remove_header(string $key)` | 移除 header | `-> bool` | `0_0_0`, `0_0_1` |
| `cors_apply(array $policy=[], bool $terminatePreflight=true)` | 套用 CORS + preflight | `-> bool` | `0_0_1` |

範例:

```php
\ShTools\http::response_http(200, ['ok' => true]);
```

---

## 7. `ShTools\file`（`0_0_0`, `0_0_1`）

用途: 檔案/目錄/上傳下載/壓縮。

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `read_json_file(string $path, int $maxBytes=2000000)` | 安全讀 JSON | `-> array` | `0_0_0`, `0_0_1` |
| `create_directory(string $path, string $dir_name, int $mode=0775)` | 建資料夾 | `-> string` | `0_0_0`, `0_0_1` |
| `send_download(...)` | 檔案/資料夾下載（支援 range/zipstream） | `-> void` | `0_0_0`, `0_0_1` |
| `read_upload(...)` | 分片上傳收檔 | `-> array` | `0_0_0`, `0_0_1` |
| `move_file(string $source, string $target, bool $strong_mod=false)` | 移動檔案 | `-> string` | `0_0_0`, `0_0_1` |
| `rename(string $target_path, string $new_name)` | 改名 | `-> string` | `0_0_0`, `0_0_1` |
| `remove(string $target_path, bool $is_dir=false, bool $super_mode=false)` | 刪檔/刪目錄 | `-> void` | `0_0_0`, `0_0_1` |
| `check_path_exist(string $path)` | 路徑是否存在 | `-> bool` | `0_0_0`, `0_0_1` |
| `check_path_valid_and_renew(string $path, bool $can_use_root=false)` | 路徑驗證 + 正規化 | `-> string` | `0_0_0`, `0_0_1` |
| `check_path_allowed(...)` | 路徑白名單檢查 | `-> bool` | `0_0_0`, `0_0_1` |
| `get_dir_list(string $path)` | 列出目錄 | `-> array` | `0_0_0`, `0_0_1` |
| `get_file_info(string $path)` | 取得檔案資訊 | `-> array` | `0_0_0`, `0_0_1` |
| `calculate_dir_used_size(string $path)` | 目錄容量計算 | `-> int` | `0_0_0`, `0_0_1` |
| `path_size_bytes(string $path, bool $follow_symlink=false)` | 路徑容量計算 | `-> int` | `0_0_0`, `0_0_1` |
| `zip_paths(array $sources, string $zipPath, int $level=6, ?string $password=null)` | 建立 zip | `-> string` | `0_0_0`, `0_0_1` |
| `unzip_to_dir(string $zipPath, string $destDir, ?string $password=null)` | 解 zip | `-> array` | `0_0_0`, `0_0_1` |
| `rar_create_paths(array $sources, string $rarPath, int $level=6, ?string $password=null, bool $encryptHeader=false)` | 建立 rar | `-> string` | `0_0_0`, `0_0_1` |
| `unrar_to_dir(string $rarPath, string $destDir, ?string $password=null)` | 解 rar | `-> array` | `0_0_0`, `0_0_1` |
| `tar_gz_create_paths(array $sources, string $targzPath, int $level=6)` | 建立 tar.gz | `-> string` | `0_0_0`, `0_0_1` |
| `untar_gz_to_dir(string $targzPath, string $destDir)` | 解 tar.gz | `-> array` | `0_0_0`, `0_0_1` |

---

## 8. `ShTools\secure`（`0_0_0`, `0_0_1`）

### 8.1 RSA / AES / 密碼

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `rsa_generate(int $bits=2048, ?string $passphrase=null, int $cipher=OPENSSL_CIPHER_AES_256_CBC)` | 產生 RSA 金鑰對 | `-> array{public,private}` | `0_0_0`, `0_0_1` |
| `isPemPublicKey(string $pem)` | 檢查 PEM 公鑰 | `-> bool` | `0_0_0`, `0_0_1` |
| `isPemPrivateKey(string $pem, ?string $passphrase=null)` | 檢查 PEM 私鑰 | `-> bool` | `0_0_0`, `0_0_1` |
| `rsa_encrypt(string $publicKey, string $data, bool $keyIsPath=false, bool $oaep=true)` | RSA 加密 | `-> string(base64)` | `0_0_0`, `0_0_1` |
| `rsa_decrypt(string $privateKey, string $cipherB64, bool $keyIsPath=false, bool $oaep=true, ?string $passphrase=null)` | RSA 解密 | `-> string` | `0_0_0`, `0_0_1` |
| `rsa_sign(string $privateKey, string $data, bool $keyIsPath=false, string $algo='sha512', ?string $passphrase=null)` | RSA 簽章 | `-> string(base64)` | `0_0_0`, `0_0_1` |
| `rsa_verify(string $publicKey, string $data, string $signatureB64, bool $keyIsPath=false, string $algo='sha512')` | RSA 驗章 | `-> bool` | `0_0_0`, `0_0_1` |
| `aes_keygen(int $bits=256)` | 產生 AES key | `-> string(base64)` | `0_0_0`, `0_0_1` |
| `aes_encrypt(string $keyB64, string $plaintext, ?string $aad=null)` | AES-GCM 加密 | `-> array` | `0_0_0`, `0_0_1` |
| `aes_decrypt(string $keyB64, array $bundle, ?string $aad=null)` | AES-GCM 解密 | `-> string` | `0_0_0`, `0_0_1` |
| `aes_encrypt_file_to_tmp(...)` | 檔案加密到 tmp | `-> string(tmp path)` | `0_0_0`, `0_0_1` |
| `aes_decrypt_file_to_tmp(...)` | 檔案解密到 tmp | `-> string(tmp path)` | `0_0_0`, `0_0_1` |
| `move_from_tmp(string $tmpPath, string $destPath, bool $overwrite=false)` | tmp 檔搬移 | `-> void` | `0_0_0`, `0_0_1` |
| `hash_password(string $password, ?string $pepper=null, ...)` | 密碼雜湊 | `-> string` | `0_0_0`, `0_0_1` |
| `verify_password(string $password, string $hash, ?string $pepper=null)` | 密碼驗證 | `-> bool` | `0_0_0`, `0_0_1` |
| `needs_rehash(string $hash, ...)` | 是否需要重算 hash | `-> bool` | `0_0_0`, `0_0_1` |
| `generate_pepper(int $bytes=32, string $format='base64')` | 產生 pepper | `-> string` | `0_0_0`, `0_0_1` |
| `uuid_v4_compact()` | 32 字元 uuid | `-> string` | `0_0_0`, `0_0_1` |
| `secure_id(int $length=32, string $alphabet='base62')` | 安全 ID | `-> string` | `0_0_0`, `0_0_1` |
| `cf_turnstile_check(string $private_key, string $token, ?string $ip=null)` | Cloudflare Turnstile 驗證 | `-> array` | `0_0_0`, `0_0_1` |

### 8.2 TOTP（`0_0_1`）

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `totp_secret_generate(int $bytes=32)` | 產生 TOTP secret | `-> string` | `0_0_1` |
| `totp_provisioning_uri(...)` | 產生 `otpauth://` URI | `-> string` | `0_0_1` |
| `totp_verify(...)` | 驗證 OTP | `-> bool` | `0_0_1` |
| `qrcode_png(...)` | 產生 QR Code PNG bytes | `-> string(binary)` | `0_0_1` |

### 8.3 CSRF（`0_0_1`）

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `csrf_get_token(string $sessionKey='csrf_token', int $ttlSec=7200, bool $forceRotate=false, int $maxTokens=10)` | 取 token（可輪替） | `-> string` | `0_0_1` |
| `csrf_rotate_token(string $sessionKey='csrf_token', int $ttlSec=7200, int $maxTokens=10)` | 強制發新 token | `-> string` | `0_0_1` |
| `csrf_clear_token(string $sessionKey='csrf_token')` | 清空 token list | `-> void` | `0_0_1` |
| `csrf_token_from_request(string $headerName='x-csrf-token', string $fieldName='_csrf')` | 從 header/post/json/query 取 token | `-> ?string` | `0_0_1` |
| `csrf_validate_token(?string $token, string $sessionKey='csrf_token', bool $consume=false, int $maxTokens=10)` | 驗證單一 token | `-> bool` | `0_0_1` |
| `csrf_validate_request(string $sessionKey='csrf_token', string $headerName='x-csrf-token', string $fieldName='_csrf', bool $consume=false, int $maxTokens=10)` | request 一次驗證 | `-> bool` | `0_0_1` |

範例:

```php
$token = \ShTools\secure::csrf_get_token('csrf_token', 7200, true, 10);
$ok = \ShTools\secure::csrf_validate_request('csrf_token', 'x-csrf-token', '_csrf', false, 10);
```

---

## 9. `ShTools\sql`

`0_0_0`: MySQLi 版本  
`0_0_1`: PDO 版本（`mysql` + `pgsql`）

### 9.1 建構與連線

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `__construct(...)` | 建立 SQL 物件（含 DNS/domain 支援） | `new` | `0_0_0`, `0_0_1` |
| `__destruct()` | 關閉連線與回收資源 | `-> void` | `0_0_0`, `0_0_1` |

`0_0_1` 建構子額外參數:
- `$driver='mysql'` 可選 `mysql`, `pgsql`, `postgres`, `postgresql`
- `$schema=null`（PostgreSQL 預設 `public`）

### 9.2 執行/交易/鎖

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `execute_sql(string $sql, array $params=[], ?string $types=null)` | 預備語句執行（防 SQL 注入） | `SELECT->array, DML->bool` | `0_0_0`, `0_0_1` |
| `begin()` | 開始交易 | `-> void` | `0_0_0`, `0_0_1` |
| `commit()` | 提交交易 | `-> void` | `0_0_0`, `0_0_1` |
| `rollback()` | 回滾交易 | `-> void` | `0_0_0`, `0_0_1` |
| `in_transaction(callable $fn)` | 交易包裹執行 | `-> mixed` | `0_0_0`, `0_0_1` |
| `lock_tables(array $map)` | 鎖表（MySQL/PG 會做驅動差異處理） | `-> void` | `0_0_0`, `0_0_1` |
| `unlock_tables()` | 解鎖表（PG 由 transaction end 釋放） | `-> void` | `0_0_0`, `0_0_1` |
| `select(string $sql, array $params=[], ?string $types=null, string $lock='')` | 僅允許 SELECT，可附鎖 | `-> array` | `0_0_0`, `0_0_1` |
| `selectForUpdate(...)` | SELECT FOR UPDATE | `-> array` | `0_0_0`, `0_0_1` |
| `selectShared(...)` | shared lock select | `-> array` | `0_0_0`, `0_0_1` |

### 9.3 Schema 輔助

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `get_db_tables_name()` | 取得資料表清單 | `-> array<string>` | `0_0_0`, `0_0_1` |
| `get_tables_index_name(string $tables_name)` | 取得欄位型態資訊 | `-> array` | `0_0_0`, `0_0_1` |
| `get_enum_list(string $table, string $column)` | 取得 enum 值列表 | `-> array<string>` | `0_0_0`, `0_0_1` |
| `get_last_insert_id()` | 取得最後 insert id | `-> int` | `0_0_0`, `0_0_1` |

範例:

```php
$db->begin();
try {
    $db->execute_sql('UPDATE account SET balance = balance - ? WHERE id = ?', [100, 1], 'ii');
    $db->execute_sql('UPDATE account SET balance = balance + ? WHERE id = ?', [100, 2], 'ii');
    $db->commit();
} catch (\Throwable $e) {
    $db->rollback();
    throw $e;
}
```

---

## 10. `ShTools\log`（`0_0_0`, `0_0_1`）

| 方法 | 功能 | 輸入/輸出 |
|---|---|---|
| `setting(array $opt)` | 設定 log 參數（dir/maxBytes/maxFiles/timezone/prefix/pretty） | `-> void` |
| `get_config()` | 取得目前 log 設定 | `-> array` |
| `write(string $msg, string $type='')` | 寫入一筆 log | `-> void` |
| `write_with(array $opt, string $msg, string $type='')` | 單次覆蓋設定寫入 | `-> void` |

---

## 11. `ShTools\discord`（`0_0_0`, `0_0_1`）

| 方法 | 功能 | 輸入/輸出 |
|---|---|---|
| `__construct(string $discord_webHook)` | 建立 webhook client | `new` |
| `send_message(string $user_name, string $message, string $head_sticker_url='')` | 發送文字訊息 | `-> array` |
| `send_object(array|string $embedJsonOrArray, ?string $user_name=null, ?string $head_sticker_url=null, ?string $content=null)` | 發送 embed | `-> array` |
| `build_embed_json(...)` | 建立 embed payload | `-> array` |

---

## 12. `ShTools\zoho_mail`（`0_0_0`, `0_0_1`）

| 方法 | 功能 | 輸入/輸出 |
|---|---|---|
| `__construct(array $opts=[])` | 建立 Zoho mail client | `new` |
| `send_mail(...)` | 發信 | `-> array` |
| `reply_mail(...)` | 回覆信件 | `-> array` |
| `get_mail_info(int $uid)` | 查單封信件 | `-> array` |
| `get_all_mail()` | 查全部信件列表 | `-> array` |
| `del_mail(int $uid)` | 刪信 | `-> array` |

---

## 13. `ShTools\Router`

### 13.1 路由註冊與派發

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `__construct(array $opt=[])` | Router 初始化（error_log/timezone/session） | `new` | `0_0_0`, `0_0_1` |
| `get()`, `post()`, `put()`, `patch()`, `delete()` | 註冊方法路由 | `-> self` | `0_0_0`, `0_0_1` |
| `options()`, `head()` | 註冊 OPTIONS/HEAD | `-> self` | `0_0_1` |
| `any()` | 全方法註冊 | `-> self` | `0_0_0`, `0_0_1` |
| `dispatch()` | 派發請求 | `-> void` | `0_0_0`, `0_0_1` |

### 13.2 錯誤/Session

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `setNotFound(callable $fn)` | 自訂 404 | `-> self` | `0_0_0`, `0_0_1` |
| `setMethodNotAllowed(callable $fn)` | 自訂 405 | `-> self` | `0_0_0`, `0_0_1` |
| `setError(callable $fn)` | 自訂例外處理 | `-> self` | `0_0_0`, `0_0_1` |
| `installGlobalExceptionHandler(?callable $fn=null)` | 安裝全域例外 handler | `-> void` | `0_0_0`, `0_0_1` |
| `configureSessionLifetime(int $seconds)` | 設定 session lifetime | `-> void` | `0_0_0`, `0_0_1` |
| `startSession(?int $lifetime=null)` | 啟動 session | `-> void` | `0_0_0`, `0_0_1` |
| `display_log(bool $show=false)` | 前端顯示錯誤切換 | `-> void` | `0_0_0`, `0_0_1` |

### 13.3 請求資訊與安全中介

| 方法 | 功能 | 輸入/輸出 | 可用版本 |
|---|---|---|---|
| `tail()` | 取得路由尾段參數 | `-> array` | `0_0_0`, `0_0_1` |
| `headers()` | 取得 request headers | `-> array` | `0_0_0`, `0_0_1` |
| `header(string $name, ?string $default=null)` | 取得單一 header | `-> ?string` | `0_0_0`, `0_0_1` |
| `enable_cors(array $policy=[])` | 啟用 CORS middleware | `-> self` | `0_0_1` |
| `disable_cors()` | 停用 CORS middleware | `-> self` | `0_0_1` |
| `enable_csrf(array $policy=[])` | 啟用 CSRF middleware | `-> self` | `0_0_1` |
| `disable_csrf()` | 停用 CSRF middleware | `-> self` | `0_0_1` |
| `csrf_token(bool $forceRotate=false)` | 取得/輪替 CSRF token | `-> string` | `0_0_1` |

範例:

```php
$rt = new \ShTools\Router(['session' => true]);
$rt->get('/hello', function (): void {
    $tail = $this->tail();
    \ShTools\http::response_http(200, ['tail' => $tail]);
});
$rt->dispatch();
```

---

## 14. `ShTools\viewer_token`（`0_0_0`, `0_0_1`）

| 方法 | 功能 | 輸入/輸出 |
|---|---|---|
| `create(string $absPath, string $mime='application/pdf', int $ttlSec=600, ?string $bindUser=null)` | 建立檔案瀏覽 token | `-> array` |
| `validate(string $token, ?string $expectUser=null)` | 驗證 token | `-> ?array` |
| `destroy(string $token)` | 單筆 token 失效 | `-> void` |
| `cleanup()` | 清理過期 token | `-> void` |

---

## 15. 相容性說明

- `0_0_1` 保留 `def` 舊方法，舊程式碼可直接升版後繼續呼叫。
- `0_0_1` 的 SQL 改為 PDO:
  - 仍保留 `execute_sql()/begin()/commit()/rollback()/select()` 等同名方法。
  - 舊 MySQL 使用方式可延續。
  - 新增 PostgreSQL 支援，不需改 method 名稱。
- `Router` 在 `0_0_1` 新增 `enable_cors/enable_csrf/csrf_token`，舊用法不受影響。

---

## 16. 常用整合範例

```php
// 發 token endpoint
$rt->get('/csrf-token', function (): void {
    \ShTools\http::response_http(200, [
        'csrf_token' => $this->csrf_token(true),
    ], true, ['Cache-Control' => 'no-store']);
});

// 受保護 API
$rt->post('/profile/update', function (): void {
    $name = \ShTools\request::post('name', '');
    \ShTools\http::response_http(200, ['ok' => true, 'name' => $name]);
});
```

---

## 17. 版本標註約定

- `可用版本` 欄位使用資料夾版號：`0_0_0`、`0_0_1`。
- 若你文件或設定檔使用語意版本（例如 `0.0.1`），請與資料夾命名互轉：
  - `0.0.1` -> `0_0_1`
