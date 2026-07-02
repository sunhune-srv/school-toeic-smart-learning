<?php
    /* 
        require_once __DIR__ . '/sh_php_oop_tools.php';

        //類別實體化
        $obj = new \ShTools\[class名稱](初始化參數);
        $obj ->function(參數);

        //static使用
        $var = \ShTools\[class名稱] :: function(參數);
    */
    namespace ShTools;

    //------------------------------------------- incloud -------------------------------------------
        // 讓 ZipStream 的類別可用
        (function(){
            $zs = __DIR__ . '/zipstream/vendor/autoload.php';
            if (is_file($zs)) { require_once $zs; }
        })();

        //讓zoho Mail的類別使用
        use PHPMailer\PHPMailer\PHPMailer;
        use PHPMailer\PHPMailer\Exception as PHPMailerException;

    //------------------------------------------- class -------------------------------------------
        //基礎工具
        class def
        {
            //檢查是否是合法的IPv4
            public static function is_ipv4(string $ip, bool $strict = true): bool
            {
                /*
                    $ip 需檢查的IPv4
                    $struct 是否啟用嚴格檢查，如為true則不允許有前導零如 010.010.000.001 這樣，僅允許 10.10.0.1 這種格式
                */

                $ip = trim($ip);

                if ($strict) {
                    if (!preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $ip)) return false;
                    foreach (explode('.', $ip) as $octet) {
                        if (strlen($octet) > 1 && $octet[0] === '0') return false; // 禁前導零
                        $n = (int)$octet;
                        if ($n < 0 || $n > 255) return false;
                    }
                    return true;
                }

                // 寬鬆：允許前導零
                return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
            }
            
            //檢查是否是合法的IPv6
            public static function is_ipv6(string $ip, bool $strict = true): bool
            {
                /*
                    $ip 需檢查的IPv6
                    $struct 是否啟用嚴格檢查
                */
                $ip = trim($ip);
                if ($ip === '') return false;

                // 先用系統驗證
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                    return false;
                }

                if ($strict) {
                    // 嚴格：不允許含有 IPv4 點分段（IPv4-mapped/embedded）
                    if (strpos($ip, '.') !== false) return false;
                    // 保守檢查：最多一個壓縮符號 '::'
                    if (substr_count($ip, '::') > 1) return false;
                }

                return true;
            }

            //random_int 
            public static function random_int(int $start = 0, int $end = 10, int $times = 1): array
            {
                if ($start > $end) throw new \InvalidArgumentException('start 必須 <= end');
                if ($times < 1)    throw new \InvalidArgumentException('times 必須 >= 1');

                $r = new \Random\Randomizer(new \Random\Engine\Secure()); // 或用上方 use
                $out = [];
                for ($i = 0; $i < $times; $i++) 
                {
                    $out[] = $r->getInt($start, $end);
                }
                return $out;
            }

            //random_string
            public static function random_string(array $word_list, int $lenth = 1, int $times = 1): array
            {
                if ($lenth < 1)  throw new \InvalidArgumentException('lenth 必須 >= 1');
                if ($times < 1)  throw new \InvalidArgumentException('times 必須 >= 1');
                if (empty($word_list)) throw new \InvalidArgumentException('word_list 不得為空');

                // 清理池：僅接受非空字串
                $pool = [];
                foreach ($word_list as $w) {
                    if (!is_string($w) || $w === '') {
                        throw new \InvalidArgumentException('word_list 需皆為非空字串');
                    }
                    $pool[] = $w; // 可為多位元組字元或片語
                }
                $max = count($pool) - 1;

                $rng = new \Random\Randomizer(new \Random\Engine\Secure());
                $out = [];
                for ($t = 0; $t < $times; $t++) {
                    $s = '';
                    for ($i = 0; $i < $lenth; $i++) {
                        $s .= $pool[$rng->getInt(0, $max)];
                    }
                    $out[] = $s;
                }
                return $out;
            }


            /* ---------- 判斷 ---------- */
            //判定2進位
            public static function is_bin(string $s): bool
            {
                $s = trim($s);
                return $s !== '' && preg_match('/^[01]+$/', $s) === 1;
            }

            //判定10進位
            public static function is_dec(string $s): bool
            {
                $s = trim($s);
                return $s !== '' && preg_match('/^[0-9]+$/', $s) === 1;
            }

            //判定16進位
            public static function is_hex(string $s): bool
            {
                $s = self::strip_hex_prefix(trim($s));
                return $s !== '' && preg_match('/^[0-9A-Fa-f]+$/', $s) === 1;
            }

            /* ---------- 轉換（皆回傳字串） ---------- */
            //2進位轉10進位
            public static function bin_to_dec(string $bin): string
            {
                if (!self::is_bin($bin)) throw new \InvalidArgumentException('非合法二進位');
                return \base_convert($bin, 2, 10);
            }

            //10進位轉2進位
            public static function dec_to_bin(string|int $dec): string
            {
                $dec = (string)$dec;
                if (!self::is_dec($dec)) throw new \InvalidArgumentException('非合法十進位');
                return \base_convert($dec, 10, 2);
            }

            //2進位轉16進位
            public static function bin_to_hex(string $bin): string
            {
                if (!self::is_bin($bin)) throw new \InvalidArgumentException('非合法二進位');
                return strtolower(\base_convert($bin, 2, 16));
            }

            //16進位轉2進位
            public static function hex_to_bin(string $hex): string
            {
                $hex = self::strip_hex_prefix($hex);
                if (!self::is_hex($hex)) throw new \InvalidArgumentException('非合法十六進位');
                return \base_convert($hex, 16, 2);
            }

            //10進位轉16進位
            public static function dec_to_hex(string|int $dec): string
            {
                $dec = (string)$dec;
                if (!self::is_dec($dec)) throw new \InvalidArgumentException('非合法十進位');
                return strtolower(\base_convert($dec, 10, 16));
            }

            //16進位轉10進位
            public static function hex_to_dec(string $hex): string
            {
                $hex = self::strip_hex_prefix($hex);
                if (!self::is_hex($hex)) throw new \InvalidArgumentException('非合法十六進位');
                return \base_convert($hex, 16, 10);
            }

            //刪除16進位前綴0x...
            private static function strip_hex_prefix(string $s): string
            {
                $s = trim($s);
                return (strncasecmp($s, '0x', 2) === 0) ? substr($s, 2) : $s;
            }

            /** 驗證 email；含語法與 DNS（預設啟用） */
            public static function is_email_valid(string $email, bool $checkDns = true): bool
            {
                $email = trim($email);
                if ($email === '') return false;

                // 拆出 local 與 domain
                $at = strrpos($email, '@');
                if ($at === false) return false;
                $local  = substr($email, 0, $at);
                $domain = substr($email, $at + 1);

                // IDN：unicode 網域轉 ASCII（有 intl 才做）
                $asciiDomain = function_exists('idn_to_ascii') ? idn_to_ascii($domain, IDNA_DEFAULT) : $domain;
                if ($asciiDomain === false || $asciiDomain === '') return false;

                // 基本長度限制
                if ($local === '' || strlen($local) > 64) return false;
                if (strlen($asciiDomain) > 253) return false;
                foreach (explode('.', $asciiDomain) as $label) {
                    if ($label === '' || strlen($label) > 63) return false;
                }

                // 語法驗證（用 ASCII domain）
                $canonical = $local . '@' . $asciiDomain;
                if (filter_var($canonical, FILTER_VALIDATE_EMAIL) === false) return false;

                if (!$checkDns) return true;

                // DNS 驗證：先 MX，沒有則 A/AAAA 也算可投遞
                if (function_exists('checkdnsrr')) {
                    if (checkdnsrr($asciiDomain, 'MX')) return true;
                    if (checkdnsrr($asciiDomain, 'A') || checkdnsrr($asciiDomain, 'AAAA')) return true;
                    return false;
                }
                if (function_exists('dns_get_record')) {
                    $mx = dns_get_record($asciiDomain, DNS_MX);
                    if (is_array($mx) && count($mx) > 0) return true;
                    $a = dns_get_record($asciiDomain, DNS_A | DNS_AAAA);
                    return is_array($a) && count($a) > 0;
                }

                // 無 DNS 函式可用時，保守視為失敗
                return false;
            }

            //檢查日期時間格式有效
            public static function isValidDateTime(string $str): bool
            {
                // 使用嚴格格式比對
                $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $str);
                if (!$dt) {
                    return false;
                }
                // 確保 format 之後跟原字串完全一樣（避免「2025-02-30 00:00:00」這種非法日期通過）
                return $dt->format('Y-m-d H:i:s') === $str;
            }


            // 取得當前日期時間：YYYY-MM-DD HH:MM:SS；可指定時區（預設用伺服器時區）
            public static function current_datetime(?string $timezone = null): string
            {
                if ($timezone !== null) {
                    try {
                        $tz = new \DateTimeZone($timezone);
                    } catch (\Throwable $e) {
                        throw new \InvalidArgumentException("無效時區: {$timezone}");
                    }
                    $dt = new \DateTime('now', $tz);
                } else {
                    $dt = new \DateTime('now'); // 使用伺服器預設時區
                }
                return $dt->format('Y-m-d H:i:s'); // 例：2025-08-15 12:13:40
            }

            //取得UTC當前日期時間
            public static function current_datetime_utc(): string
            {
                $dt = new \DateTime('now', new \DateTimeZone('UTC'));
                return $dt->format('Y-m-d H:i:s'); // 例：2025-08-15 12:13:40
            }

            //時間轉秒
            public static function timeStringToSeconds(string $timeStr): int
            {
                $parts = explode(':', $timeStr);
                if (count($parts) !== 3) {
                    throw new \InvalidArgumentException("時間格式必須為 H:M:S");
                }

                list($hours, $minutes, $seconds) = $parts;
                if (!is_numeric($hours) || !is_numeric($minutes) || !is_numeric($seconds)) {
                    throw new \InvalidArgumentException("時、分、秒都必須是數字");
                }

                $h = (int) $hours;
                $m = (int) $minutes;
                $s = (int) $seconds;

                // 1) 小時轉秒，檢查溢位
                $hSec = $h * 3600;
                if (!is_int($hSec)) {
                    throw new \OverflowException("小時轉秒時發生溢位");
                }

                // 2) 分鐘轉秒，檢查溢位
                $mSec = $m * 60;
                if (!is_int($mSec)) {
                    throw new \OverflowException("分鐘轉秒時發生溢位");
                }

                // 3) 加總所有秒數，檢查溢位
                $total = $hSec + $mSec + $s;
                if (!is_int($total)) {
                    throw new \OverflowException("累加秒數時發生溢位");
                }

                return $total;
            }

            //1970-01-01 00 00 00 to dateTime total second
            public static function dateTimeToSeconds(string $dateTime): int 
            {
                $timestamp = strtotime($dateTime);

                if ($timestamp === false) {
                    throw new \InvalidArgumentException("時間格式錯誤或無法解析: $dateTime");
                }

                return $timestamp;
            }

        }

        //http處理
        class http
        {
            //取得call api method (POST、GET....)
            public static function method(): string 
            {
                // 可選支援覆寫：X-HTTP-Method-Override、_method
                $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
                if ($m === 'POST') {
                    if (!empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
                        $m = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'];
                    } elseif (isset($_POST['_method'])) {
                        $m = $_POST['_method'];
                    }
                }
                return strtoupper($m);
            }

            //取得path 從0開始
            public static function segments(bool $decode = true): array 
            {
                $p = $_SERVER['PATH_INFO'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
                // 砍掉多個斜線與空段
                $parts = array_values(array_filter(explode('/', $p), fn($x) => $x !== ''));
                if ($decode) {
                    foreach ($parts as &$s) { $s = rawurldecode($s); }
                }
                return $parts; // 0 為第一段
            }

            // 統一 HTTP 回應（預設 JSON）
            public static function response_http(int $http_code, mixed $data, bool $terminate = true, array $headers = [], bool $wrapString = true, bool $pretty = false): void 
            {
                /*
                    int $http_code
                    要回應的狀態碼。影響瀏覽器/客戶端行為與快取。例：200、400、401、404、500。

                    mixed $data
                    回應內容。可為字串、索引陣列、關聯式陣列、可序列化物件。
                    若是字串且 wrapString=true，會包成 {"message":"字串內容"}，讓回應結構一致。

                    bool $terminate（預設 true）
                    是否在輸出後 exit。API 端點通常設 true，避免後續輸出污染回應；中介層或單元測試可設 false。

                    array $headers（預設 []）
                    追加自訂標頭。格式：['Cache-Control' => 'no-store', 'ETag' => '...']。會在 Content-Type 之後送出。

                    bool $wrapString（預設 true）
                    字串自動包裝成物件，方便前端統一處理訊息欄位。

                    bool $pretty（預設 false）
                    是否美化 JSON（多換行與縮排）。除除錯外建議關閉以節省頻寬。
                */
                if (!headers_sent()) {
                    http_response_code($http_code);
                    header('Content-Type: application/json; charset=utf-8');
                    foreach ($headers as $k => $v) {
                        header($k . ': ' . $v);
                    }
                }

                $payload = (is_string($data) && $wrapString) ? ['msg' => $data] : $data;

                $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
                if ($pretty) $flags |= JSON_PRETTY_PRINT;

                try {
                    $json = json_encode($payload, $flags | JSON_THROW_ON_ERROR);
                } catch (\JsonException $e) {
                    http_response_code(500);
                    $json = json_encode(
                        ['status' => 'error', 'msg' => 'JSON encode failed', 'detail' => $e->getMessage()],
                        $flags
                    );
                }

                echo $json;
                if ($terminate) exit;
            }

            //取得http資訊
            private static function get_real_ip_from_cloudflare()
            {
                // 檢查 Cloudflare 的專有標頭
                if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) 
                {
                    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
                } 
                // 檢查通用的 X-Forwarded-For 頭
                elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) 
                {
                    $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]; // 取第一個
                } 
                // 最後使用 REMOTE_ADDR
                else 
                {
                    $ip = $_SERVER['REMOTE_ADDR'];
                }
                
                return $ip;
            }

            //取得http資訊
            public static function get_http_info()
            {
                // 初始化關聯式陣列，檢查每個 $_SERVER 值是否存在
                $real_source_ip = self::get_real_ip_from_cloudflare();

                $http_info = array(
                    'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'Unknown', 
                    'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown',       
                    'protocol' => $_SERVER['SERVER_PROTOCOL'] ?? 'Unknown',       
                    'host' => $_SERVER['HTTP_HOST'] ?? 'Unknown',                 
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',     
                    'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',       
                    'real_remote_addr' =>  $real_source_ip ?? 'Unknown', 
                    'remote_port' => $_SERVER['REMOTE_PORT'] ?? 'Unknown',       
                    'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',        
                    'server_addr' => $_SERVER['SERVER_ADDR'] ?? 'Unknown',        
                    'server_port' => $_SERVER['SERVER_PORT'] ?? 'Unknown',      
                    'request_time' => $_SERVER['REQUEST_TIME'] ?? 0,      
                    'request_time_float' => $_SERVER['REQUEST_TIME_FLOAT'] ?? 0
                );

                // 返回關聯式陣列
                return $http_info;
            }

            /** 建立/更新 Cookie（同一函式；expires=0 表示會話型 cookie） */
            public static function set_cookie(
                    string $name,
                    string $value,
                    int $lifetime = 0,          // 0=會話 cookie
                    string $path = '/',
                    ?string $domain = null,
                    string $samesite = 'Strict',// Strict 預設最安全
                    bool $httponly = true,
                    ?bool $secure = null,       // 預設 null => 強制 true
                    bool $allowInsecure = false, // 非 HTTPS 下是否允許設置
            ): bool {
                if (headers_sent()) return false;
                if ($name === '' || preg_match('/[=,; \t\r\n\013\014]/', $name)) {
                    throw new \InvalidArgumentException('cookie 名稱非法');
                }

                $isHttps = self::is_https();
                $secure  = $secure ?? true; // 預設必為 Secure cookie

                $samesite = ucfirst(strtolower($samesite));
                if (!in_array($samesite, ['Lax','Strict','None'], true)) {
                    throw new \InvalidArgumentException('SameSite 只能為 Lax/Strict/None');
                }
                if ($samesite === 'None' && !$secure) {
                    throw new \InvalidArgumentException('SameSite=None 必須搭配 Secure');
                }
                if ($secure && !$isHttps && !$allowInsecure) {
                    throw new \InvalidArgumentException('需要在 HTTPS 下才可設置 Secure cookie');
                }

                $expires = $lifetime > 0 ? (time() + $lifetime) : 0;
                return setcookie($name, $value, [
                    'expires'  => $expires,
                    'path'     => $path,
                    'domain'   => $domain,
                    'secure'   => $secure,
                    'httponly' => $httponly,
                    'samesite' => $samesite,
                ]);
            }
            
            /** 讀取 Cookie（不存在回傳預設值） */
            public static function get_cookie(string $name, mixed $default = null): mixed
            {
                return $_COOKIE[$name] ?? $default;
            }

            /** 刪除 Cookie（設定過期時間到過去） */
            public static function delete_cookie(string $name, string $path = '/', ?string $domain = null, string $samesite = 'Strict'): bool
            {
                if (headers_sent()) return false;
                $opts = [
                    'expires'  => time() - 3600,
                    'path'     => $path,
                    'domain'   => $domain,
                    'secure'   => self::is_https(),
                    'httponly' => true,
                    'samesite' => ucfirst(strtolower($samesite)),
                ];
                unset($_COOKIE[$name]);
                return setcookie($name, '', $opts);
            }

            /* ================== Session ================== */

            /** 啟動安全 Session（在 session_start 前呼叫；可重複呼叫） */
            public static function start_session(
                ?string $name = null,
                int $lifetime = 0,
                string $path = '/',
                ?string $domain = null,
                string $samesite = 'Strict',
                bool $httponly = true,
                ?bool $secure = null,
                bool $allowInsecure = false,
                int $max_valid_second = 7200
            ): void {
                if (session_status() === PHP_SESSION_ACTIVE) return;

                // 名稱驗證
                if ($name !== null) {
                    if ($name === '' || preg_match('/[=,; \t\r\n\013\014]/', $name)) {
                        throw new \InvalidArgumentException('session 名稱非法');
                    }
                    session_name($name);
                }

                $isHttps = self::is_https();
                $secure  = $secure ?? true; // 預設必為 Secure

                $samesite = ucfirst(strtolower($samesite));
                if (!in_array($samesite, ['Lax','Strict','None'], true)) {
                    throw new \InvalidArgumentException('SameSite 只能為 Lax/Strict/None');
                }
                if ($samesite === 'None' && !$secure) {
                    throw new \InvalidArgumentException('SameSite=None 必須搭配 Secure');
                }
                if ($secure && !$isHttps && !$allowInsecure) {
                    throw new \InvalidArgumentException('需要在 HTTPS 下才可設定 Secure session cookie');
                }

                // 強化設定（只對本請求有效）
                ini_set('session.use_only_cookies', '1');
                ini_set('session.use_strict_mode', '1');
                ini_set('session.cookie_httponly', $httponly ? '1' : '0');
                ini_set('session.cookie_secure',   $secure ? '1' : '0');
                ini_set('session.cookie_samesite', $samesite);
                ini_set('session.sid_length', '48');
                ini_set('session.sid_bits_per_character', '6');
                ini_set('session.gc_maxlifetime', $max_valid_second); // 設置 session.gc_maxlifetime

                // 避免快取
                session_cache_limiter('nocache');

                session_set_cookie_params([
                    'lifetime' => $lifetime,
                    'path'     => $path,
                    'domain'   => $domain,
                    'secure'   => $secure,
                    'httponly' => $httponly,
                    'samesite' => $samesite,
                ]);

                session_start();
            }

            /** 設定 Session 值（未啟動會自動啟動） */
            public static function session_set(string $key, mixed $value): void
            {
                if (session_status() !== PHP_SESSION_ACTIVE) self::start_session();
                $_SESSION[$key] = $value;
            }

            /** 讀取 Session 值（未啟動會自動啟動） */
            public static function session_get(string $key, mixed $default = null): mixed
            {
                if (session_status() !== PHP_SESSION_ACTIVE) self::start_session();
                return $_SESSION[$key] ?? $default;
            }

            /** 是否存在 Session Key */
            public static function session_has(string $key): bool
            {
                if (session_status() !== PHP_SESSION_ACTIVE) self::start_session();
                return array_key_exists($key, $_SESSION);
            }

            /** 刪除 Session Key */
            public static function session_unset_key(string $key): void
            {
                if (session_status() !== PHP_SESSION_ACTIVE) self::start_session();
                unset($_SESSION[$key]);
            }

            /** 重新產生 Session ID（防固定攻擊） */
            public static function session_regenerate(bool $deleteOld = true): bool
            {
                if (session_status() !== PHP_SESSION_ACTIVE) self::start_session();
                return session_regenerate_id($deleteOld);
            }

            /** 完整銷毀 Session（含清除 Cookie） */
            public static function session_destroy_all(): void
            {
                if (session_status() !== PHP_SESSION_ACTIVE) return;

                $_SESSION = [];
                $p = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => time() - 3600,
                    'path'     => $p['path'] ?? '/',
                    'domain'   => $p['domain'] ?? null,
                    'secure'   => true,
                    'httponly' => true,
                    'samesite' => $p['samesite'] ?? 'Strict',
                ]);
                session_destroy();
            }

            private static function is_https(): bool
            {
                if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
                if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) return strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
                if (isset($_SERVER['REQUEST_SCHEME'])) return strtolower($_SERVER['REQUEST_SCHEME']) === 'https';
                return (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
            }


            /* 取得 Header（關聯式陣列）
                - 無參數/空字串：回傳全部（鍵一律小寫且用連字號）
                - 有參數：大小寫不敏感、可用底線或連字號；找不到回傳 [] */
            public static function get_header(?string $select_key = null): array
            {
                $all = self::collect_headers();

                if ($select_key === null || $select_key === '') {
                    return $all;
                }
                $k = self::norm_key($select_key);
                return isset($all[$k]) ? [$k => $all[$k]] : [];
            }

            /* 寫入/覆蓋 Header（回傳是否成功）
                - 會檢查：名稱合法（僅英數與連字號）、值不可含 CR/LF、尚未送出標頭 */
            public static function write_header(string $key, string $value): bool
            {
                if (\headers_sent()) return false;

                $canon = self::canon_name($key);
                if (!\preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9\-]{0,98}[A-Za-z0-9])?$/', $canon)) {
                    return false; // 名稱不合法
                }
                if (\preg_match('/[\r\n]/', $value)) {
                    return false; // 防止 CRLF 注入
                }

                \header($canon . ': ' . $value, true);
                return true;
            }

            /* 移除 Header（回傳是否成功）
            - 僅在未送出標頭時可移除 */
            public static function remove_header(string $key): bool
            {
                if (\headers_sent()) return false;
                $canon = self::canon_name($key);
                if (\function_exists('header_remove')) {
                    \header_remove($canon);
                    return true;
                }
                // 極舊環境沒有 header_remove 時，退化為覆蓋空值（不保證生效）
                \header($canon . ':', true);
                return true;
            }

            // 蒐集所有請求標頭；鍵小寫且用連字號
            private static function collect_headers(): array
            {
                $h = [];
                foreach ($_SERVER as $k => $v) {
                    if (\strncmp($k, 'HTTP_', 5) === 0) {
                        $name = \strtolower(\str_replace('_', '-', \substr($k, 5)));
                        $h[$name] = isset($h[$name]) ? ($h[$name] . ', ' . $v) : $v; // 合併重複
                    }
                }
                // 這三個沒有 HTTP_ 前綴
                foreach (['CONTENT_TYPE' => 'content-type', 'CONTENT_LENGTH' => 'content-length', 'CONTENT_MD5' => 'content-md5'] as $sk => $hn) {
                    if (isset($_SERVER[$sk])) $h[$hn] = (string)$_SERVER[$sk];
                }
                // Authorization 常見於不同變數
                if (!isset($h['authorization'])) {
                    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
                        $h['authorization'] = $_SERVER['HTTP_AUTHORIZATION'];
                    } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                        $h['authorization'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
                    }
                }
                return $h;
            }

            // 標準化查找鍵：小寫+連字號
            private static function norm_key(string $k): string
            {
                return \strtolower(\str_replace('_', '-', \trim($k)));
            }

            // 產生標頭標準外觀（Title-Case），供 header()/header_remove() 使用
            private static function canon_name(string $k): string
            {
                $k = self::norm_key($k);
                $parts = \explode('-', $k);
                foreach ($parts as &$p) {
                    if ($p !== '') $p = \strtoupper($p[0]) . \substr($p, 1);
                }
                return \implode('-', $parts);
            }

        }

        //檔案操作
        class file
        {
            //取得json檔案，回傳關聯式陣列
            public static function read_json_file(string $path, int $maxBytes = 2000000): array
            {
                $path = trim($path);
                if ($path === '') {
                    throw new \InvalidArgumentException('路徑不得為空');
                }
                if (!\is_file($path) || !\is_readable($path)) {
                    throw new \InvalidArgumentException("檔案不存在或不可讀: {$path}");
                }
                $size = \filesize($path);
                if ($size === false || $size > $maxBytes) {
                    throw new \InvalidArgumentException('檔案大小異常或超出上限');
                }

                $json = \file_get_contents($path);
                if ($json === false) {
                    throw new \RuntimeException('讀檔失敗');
                }
                // 去除 BOM
                if (strncmp($json, "\xEF\xBB\xBF", 3) === 0) {
                    $json = substr($json, 3);
                }

                $data = \json_decode($json, true, 512, \JSON_THROW_ON_ERROR | \JSON_INVALID_UTF8_SUBSTITUTE);
                if (!\is_array($data)) {
                    throw new \UnexpectedValueException('JSON 根節點不是物件/陣列');
                }
                return $data;
            }

            //創建資料夾        
            public static function create_directory(string $path, string $dir_name, int $mode = 0775): string
            {
                /*
                    建立資料夾（跨平台嚴格驗證）
                    @throws \InvalidArgumentException 路徑/名稱非法、已存在或不可寫
                    @throws \RuntimeException 建立或設定權限失敗
                */
                // 基本整理
                $path = rtrim(trim($path), "/\\");
                $dir_name = trim($dir_name);

                // 父目錄實體化（避免符號連結意外位置）
                $real = \realpath($path);
                if ($real === false || !\is_dir($real) || !\is_writable($real)) {
                    throw new \InvalidArgumentException("path 不存在或不可寫: {$path}");
                }
                $path = $real;

                // Unicode 正規化（可用時）
                if (\class_exists('\Normalizer')) {
                    $dir_name = \Normalizer::normalize($dir_name, \Normalizer::FORM_KC) ?? $dir_name;
                }

                // 名稱基本檢查
                if ($dir_name === '' || $dir_name === '.' || $dir_name === '..') {
                    throw new \InvalidArgumentException('dir_name 非法');
                }

                // 業務白名單（與檔名同一套）：英數、漢字、[]()_- . 與空白
                if (!preg_match('/^[A-Za-z0-9\p{Han}\[\]\(\)\-_. ]+$/u', $dir_name)) {
                    throw new \InvalidArgumentException('dir_name 含非法字元');
                }

                // 跨平台一致：首尾空白或句點一律禁止（含全形空白 \x{3000}）
                if (preg_match('/(^[\h\.\x{3000}]+)|([\h\.\x{3000}]+$)/u', $dir_name)) {
                    throw new \InvalidArgumentException('dir_name 不可以空白或句點作為開頭或結尾');
                }

                // Windows 保留名：無論目前跑哪個平台都擋（含帶副檔名情形）
                if (preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(\..*)?$/iu', $dir_name)) {
                    throw new \InvalidArgumentException('dir_name 為保留名稱');
                }

                if (\DIRECTORY_SEPARATOR === '\\') {
                    // Windows：非法字元、尾端空白/句點、保留名（含副檔名）
                    if (\preg_match('/[<>:"\/\\\\|?*\x00-\x1F]/u', $dir_name)) {
                        throw new \InvalidArgumentException('dir_name 含 Windows 非法字元');
                    }
                    if (\rtrim($dir_name, " .") !== $dir_name) {
                        throw new \InvalidArgumentException('dir_name 不能以空白或句點結尾');
                    }
                    if (\preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(\..*)?$/i', $dir_name)) {
                        throw new \InvalidArgumentException('dir_name 為保留名稱');
                    }
                    // 長度：字元 ≤ 255
                    if (\function_exists('mb_strlen') && \mb_strlen($dir_name, 'UTF-8') > 255) {
                        throw new \InvalidArgumentException('dir_name 過長（Windows）');
                    }
                } else {
                    // POSIX：禁止 / 與 NUL、控制字元
                    if (\preg_match('/[\/\0]/', $dir_name) || \preg_match('/[\x00-\x1F\x7F]/', $dir_name)) {
                        throw new \InvalidArgumentException('dir_name 含非法字元');
                    }
                }

                // 元件長度（位元組）≤ 255
                if (\strlen($dir_name) > 255) {
                    throw new \InvalidArgumentException('dir_name 過長');
                }

                $full = $path . \DIRECTORY_SEPARATOR . $dir_name;

                // Windows 路徑長度（未啟用長路徑前綴）
                if (\DIRECTORY_SEPARATOR === '\\' && !\str_starts_with($full, '\\\\?\\') && \strlen($full) > 260) {
                    throw new \InvalidArgumentException('路徑過長（Windows）');
                }

                if (\file_exists($full)) {
                    throw new \InvalidArgumentException("目標已存在: {$full}");
                }

                if (!@\mkdir($full, $mode, false)) {
                    // 競態：若已被其他程序建立
                    if (\file_exists($full)) {
                        throw new \InvalidArgumentException("目標已存在: {$full}");
                    }
                    throw new \RuntimeException("建立資料夾失敗: {$full}");
                }

                // POSIX：確保權限（受 umask 影響）
                if (\DIRECTORY_SEPARATOR !== '\\') {
                    @\chmod($full, $mode);
                }

                return $full;
            }

            // 檔案/資料夾下載（支援大檔與 Range，資料夾自動 ZIP 到 tmp 再下載）
            /**
             * 下載：檔案 or 目錄（目錄優先用 ZipStream 邊壓邊傳；不存在則退回先壓後傳）
             *
             * @param string      $path_or_dir         實體路徑（檔案或資料夾）
             * @param string|null $download_name       下載檔名（null 則自動取）
             * @param int         $limit_bits_per_sec  速率限制（bit/s），0 = 不限速
             * @param bool        $force_download      true=attachment, false=inline
             */
            public static function send_download(
                string $path_or_dir,
                ?string $download_name = null,
                int $limit_bits_per_sec = 0,
                bool $force_download = true
            ): void {
                // 取消時間限制、忽略斷線（避免前置掃描/壓縮就超時）
                @ignore_user_abort(true);
                @set_time_limit(0);

                $real = \realpath($path_or_dir);
                if ($real === false || (!\is_dir($real) && !\is_file($real))) {
                    self::httpError(404, 'download data failed, because path not vailed');
                }

                // 關掉所有輸出緩衝 & 壓縮，避免把串流卡在 buffer
                while (\ob_get_level() > 0) { @\ob_end_clean(); }
                if (\function_exists('apache_setenv')) { @\apache_setenv('no-gzip', '1'); }
                @\ini_set('zlib.output_compression', 'Off');

                // ─────────────────────────────────────────────────────────────
                // A) 資料夾：ZipStream 邊壓邊傳（相容 3.x / 2.x / 1.x）
                // ─────────────────────────────────────────────────────────────
                if (\is_dir($real)) {
                    $zipName = $download_name ?: (\basename($real) . '.zip');

                    if (\class_exists('\ZipStream\ZipStream')) {
                        if (!\headers_sent()) {
                            $disp = $force_download ? 'attachment' : 'inline';
                            @\header('Content-Type: application/zip');
                            @\header("Content-Disposition: {$disp}; filename=\"{$zipName}\"; filename*=UTF-8''" . \rawurlencode($zipName));
                            @\header('Cache-Control: no-store, no-cache, must-revalidate, no-transform');
                            @\header('Pragma: no-cache');
                            @\header('Expires: 0');
                            @\header('Content-Encoding: identity'); // 不要再 gzip 一層
                            @\header('Connection: keep-alive');
                        }

                        // 版本偵測：有 Option\Archive → 2.x；否則（但 ZipStream 存在）→ 3.x；再舊版走 legacy 陣列 options
                        $hasOptionArchive = \class_exists('\ZipStream\Option\Archive');
                        $zip = null;

                        if (!$hasOptionArchive) {
                            // —— ZipStream 3.x：用命名參數（官方 3.x 方式）——
                            // 官方說明：第一參數已改為命名參數 outputName；若不想自動送 header，設 sendHttpHeaders=false。:contentReference[oaicite:1]{index=1}
                            $zip = new \ZipStream\ZipStream(
                                outputName: $zipName,
                                sendHttpHeaders: false,
                                enableZip64: true,
                                flushOutput: true
                                // 其餘採預設（contentDisposition=attachment, contentType=application/x-zip）
                            );
                        } else {
                            // —— ZipStream 2.x：Option\Archive 仍存在 —— 
                            $aopt = new \ZipStream\Option\Archive();
                            $aopt->setSendHttpHeaders(false);
                            $aopt->setEnableZip64(true);
                            $aopt->setFlushOutput(true);

                            // 2.x 的建構子第一參數仍是「檔名字串」
                            $zip = new \ZipStream\ZipStream($zipName, $aopt);
                        }

                        // （再舊版 1.x 之類：沒有 Option\Archive 但若 3.x 不成立通常也很老；
                        //   如果真的遇到，仍可用陣列 options；保留在這裡做最後防護）
                        if ($zip === null) {
                            $legacyOpt = [
                                'send_headers' => false,
                                'content_type' => 'application/zip',
                                'enable_zip64' => true,
                            ];
                            $zip = new \ZipStream\ZipStream($zipName, $legacyOpt);
                        }

                        $baseReal  = \rtrim($real, DIRECTORY_SEPARATOR);
                        $prefixLen = \strlen($baseReal) + 1;

                        $iter = new \RecursiveIteratorIterator(
                            new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS),
                            \RecursiveIteratorIterator::SELF_FIRST
                        );

                        foreach ($iter as $fi) {
                            /** @var \SplFileInfo $fi */
                            $abs = $fi->getPathname();
                            $rel = \substr($abs, $prefixLen); // zip 內的相對路徑（不含開頭 /）

                            if ($fi->isDir()) {
                                $zip->addDirectory($rel . '/');
                            } else {
                                // 為了同時相容 3.x / 2.x / 老版：優先用 addFileFromPath(名稱, 路徑)
                                if (\method_exists($zip, 'addFileFromPath')) {
                                    $zip->addFileFromPath($rel, $abs); // 3.x/2.x 都支援此簽名（參見 API 範例）。:contentReference[oaicite:2]{index=2}
                                } else {
                                    // 極老 fallback
                                    $zip->addFile($rel, \file_get_contents($abs));
                                }
                            }
                            @\flush(); // 讓 Apache 儘快送出目前 bytes，保持連線活躍
                        }

                        $zip->finish(); // 收尾（central directory）
                        exit;
                    }

                    // ─────────────────────────────────────────────────────────
                    // B) 沒有 ZipStream：退回舊法（先壓後傳，再用單檔串流）
                    // ─────────────────────────────────────────────────────────
                    $tmpRoot = \sys_get_temp_dir() . '/shfile_zip_' . \bin2hex(\random_bytes(8));
                    @\mkdir($tmpRoot, 0777, true);
                    $zipPath = $tmpRoot . '/' . $zipName;

                    $za = new \ZipArchive();
                    if ($za->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                        self::rrmdir($tmpRoot);
                        self::httpError(500, 'server error: zip open failed');
                    }

                    $base = \rtrim($real, DIRECTORY_SEPARATOR);
                    $prefixLen = \strlen($base) + 1;
                    $iter = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::SELF_FIRST
                    );
                    foreach ($iter as $fi) {
                        $abs = $fi->getPathname();
                        $rel = \substr($abs, $prefixLen);
                        if ($fi->isDir()) {
                            $za->addEmptyDir($rel . '/');
                        } else {
                            $za->addFile($abs, $rel);
                        }
                    }
                    $za->close();

                    self::stream_file_with_range_and_limit(
                        $zipPath,
                        $zipName,
                        'application/zip',
                        $force_download,
                        $limit_bits_per_sec
                    );
                    self::rrmdir($tmpRoot);
                    exit;
                }

                // ─────────────────────────────────────────────────────────────
                // C) 單一檔案：沿用 Range/限速串流
                // ─────────────────────────────────────────────────────────────
                self::stream_file_with_range_and_limit(
                    $real,
                    $download_name ?: \basename($real),
                    'application/octet-stream',
                    $force_download,
                    $limit_bits_per_sec
                );
                exit;
            }


            /**
             * 單檔串流輸出（支援 Range、可選限速）
             *
             * @param string $filePath
             * @param string $downloadName
             * @param string $mime
             * @param bool   $force_download
             * @param int    $limit_bits_per_sec 0 表示不限速（bit/s）
             */
            private static function stream_file_with_range_and_limit(
                string $filePath,
                string $downloadName,
                string $mime,
                bool $force_download,
                int $limit_bits_per_sec
            ): void {
                $size = @\filesize($filePath);
                if ($size === false) {
                    self::httpError(404, 'download data failed, because file not found');
                }

                $fp = @\fopen($filePath, 'rb');
                if ($fp === false) {
                    self::httpError(500, 'server error: cannot open file');
                }

                // 關掉所有輸出緩衝與 gzip
                while (\ob_get_level() > 0) { @\ob_end_clean(); }
                if (\function_exists('apache_setenv')) { @\apache_setenv('no-gzip', '1'); }
                @\ini_set('zlib.output_compression', 'Off');

                @\set_time_limit(0);

                // Range 處理
                $start = 0;
                $end   = $size - 1;
                $httpStatus = 200;

                if (isset($_SERVER['HTTP_RANGE'])) {
                    // 只處理最常見的單一 range：bytes=START-END
                    if (\preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
                        if ($m[1] !== '') $start = (int)$m[1];
                        if ($m[2] !== '') $end   = (int)$m[2];
                        if ($start > $end || $start >= $size) {
                            // 無效 Range
                            @\fclose($fp);
                            \header('HTTP/1.1 416 Range Not Satisfiable');
                            \header("Content-Range: bytes */{$size}");
                            exit;
                        }
                        $httpStatus = 206;
                    }
                }

                $length = $end - $start + 1;

                // 基本 header
                if (!\headers_sent()) {
                    if ($httpStatus === 206) {
                        \header('HTTP/1.1 206 Partial Content');
                        \header("Content-Range: bytes {$start}-{$end}/{$size}");
                        \header('Accept-Ranges: bytes');
                    } else {
                        \header('HTTP/1.1 200 OK');
                        \header('Accept-Ranges: bytes');
                    }

                    $disp = $force_download ? 'attachment' : 'inline';
                    \header("Content-Type: {$mime}");
                    \header("Content-Length: {$length}");
                    \header("Content-Disposition: {$disp}; filename=\"{$downloadName}\"; filename*=UTF-8''" . \rawurlencode($downloadName));
                    \header('Cache-Control: no-store, no-cache, must-revalidate, no-transform');
                    \header('Pragma: no-cache');
                    \header('Expires: 0');
                    \header('Content-Encoding: identity');
                    \header('Connection: keep-alive');
                }

                // 讀取位置移到 Range 開頭
                if ($start > 0) {
                    \fseek($fp, $start);
                }

                // 讀取與（可選）限速
                $bytesPerSec = $limit_bits_per_sec > 0 ? (int)\max(1, \floor($limit_bits_per_sec / 8)) : 0;
                $chunk = 1024 * 128; // 128KB 一次
                $sent  = 0;

                $tWindowStart = \microtime(true);
                $bytesInWindow = 0;

                while (!\feof($fp) && $sent < $length) {
                    $remain = $length - $sent;
                    $toRead = ($remain > $chunk) ? $chunk : $remain;
                    $buf = \fread($fp, $toRead);
                    if ($buf === false) break;

                    echo $buf;
                    $sent += \strlen($buf);
                    $bytesInWindow += \strlen($buf);

                    // 立即把資料推外送
                    @\flush();

                    if ($bytesPerSec > 0) {
                        // 簡單的「每秒配額」節流
                        $now = \microtime(true);
                        $elapsed = $now - $tWindowStart;
                        if ($elapsed > 0) {
                            $should = $bytesInWindow / $bytesPerSec; // 這些 bytes 理論上需要幾秒
                            if ($should > $elapsed) {
                                $sleep = (int)\round(($should - $elapsed) * 1_000_000);
                                if ($sleep > 0) { \usleep($sleep); }
                            }
                            // 每秒重置視窗（避免累積誤差）
                            if ($elapsed >= 1.0) {
                                $tWindowStart = $now;
                                $bytesInWindow = 0;
                            }
                        }
                    }
                }

                @\fclose($fp);
            }

            /** 遞迴刪除暫存資料夾 */
            private static function rrmdir(string $dir): void
            {
                if (!\is_dir($dir)) return;
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($it as $f) {
                    $f->isDir() ? @\rmdir($f->getPathname()) : @\unlink($f->getPathname());
                }
                @\rmdir($dir);
            }

            /** 輸出錯誤（若你的專案有 http::response_http 就用它，否則用標準 header） */
            private static function httpError(int $code, string $msg): void
            {
                if (\class_exists('\\ShTools\\http') && \method_exists('\\ShTools\\http', 'response_http')) {
                    \ShTools\http::response_http($code, $msg);
                } else {
                    \http_response_code($code);
                    \header('Content-Type: text/plain; charset=UTF-8');
                    echo $msg;
                }
                exit;
            }


            /*
                public static function send_download(string $path, ?string $downloadName = null, int $limit_bits_per_sec = 0): void
                {
                    $path = \trim($path);
                    if ($path === '') throw new \InvalidArgumentException('path 不得為空');

                    $real = \realpath($path);
                    if ($real === false) throw new \InvalidArgumentException("路徑不存在: {$path}");

                    $isDir = \is_dir($real);
                    $servePath = $real;
                    $tempZip = null;

                    if ($isDir) {
                        if (!\extension_loaded('zip')) throw new \RuntimeException('未載入 zip 擴充套件');
                        $base = \basename($real);
                        $tmp  = \tempnam(\sys_get_temp_dir(), 'dlzip_');
                        if ($tmp === false) throw new \RuntimeException('建立暫存檔失敗');
                        $zipPath = $tmp . '.zip';
                        @\unlink($tmp);

                        $zip = new \ZipArchive();
                        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                            throw new \RuntimeException('開啟 ZIP 失敗');
                        }

                        // 重要：就算是空資料夾，也先把根資料夾 entry 建進去
                        $zip->addEmptyDir($base . '/');

                        $it = new \RecursiveIteratorIterator(
                            new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS),
                            \RecursiveIteratorIterator::SELF_FIRST
                        );
                        foreach ($it as $fileInfo) {
                            $abs = $fileInfo->getPathname();
                            $rel = $base . '/' . ltrim(str_replace($real, '', $abs), \DIRECTORY_SEPARATOR);
                            if ($fileInfo->isDir()) {
                                $zip->addEmptyDir($rel . '/');
                            } elseif ($fileInfo->isFile()) {
                                $zip->addFile($abs, $rel);
                            }
                        }
                        $zip->close();

                        // 保險：確定檔案真的存在
                        if (!\is_file($zipPath)) {
                            throw new \RuntimeException('建立 ZIP 失敗（空目錄）');
                        }

                        $servePath = $zipPath;
                        $tempZip   = $zipPath;
                        if ($downloadName === null || $downloadName === '') $downloadName = $base . '.zip';
                    } else {
                        if (!\is_file($real) || !\is_readable($real)) {
                            throw new \InvalidArgumentException("檔案不存在或不可讀: {$path}");
                        }
                        if ($downloadName === null || $downloadName === '') $downloadName = \basename($real);
                    }


                    \ignore_user_abort(true);
                    \set_time_limit(0);
                    if (\function_exists('apache_setenv')) @\apache_setenv('no-gzip', '1');
                    @\ini_set('zlib.output_compression', '0');
                    while (\ob_get_level() > 0) { @\ob_end_clean(); }

                    $size = \filesize($servePath);
                    if ($size === false) $size = 0;

                    $fp = \fopen($servePath, 'rb');
                    if ($fp === false) {
                        if ($tempZip) @\unlink($tempZip);
                        throw new \RuntimeException('開啟檔案失敗');
                    }

                    $start = 0;
                    $end   = \max(0, $size - 1);
                    $code  = 200;

                    if (isset($_SERVER['HTTP_RANGE']) && \preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
                        $rs = $m[1] === '' ? null : (int)$m[1];
                        $re = $m[2] === '' ? null : (int)$m[2];
                        if ($rs === null && $re !== null) { $start = \max(0, $size - 1 - $re + 1); }
                        elseif ($rs !== null && $re === null) { $start = $rs; }
                        elseif ($rs !== null && $re !== null) { $start = $rs; $end = \min($end, $re); }
                        $start = \max(0, $start);
                        $end   = \max($start, $end);
                        $code  = 206;
                    }

                    if (!\headers_sent()) {
                        \http_response_code($code);
                        \header('Content-Type: application/octet-stream');
                        $fn = $downloadName;
                        $disp = 'attachment; filename="' . \str_replace('"', '\"', $fn) . '"; filename*=UTF-8\'\'' . \rawurlencode($fn);
                        \header('Content-Disposition: ' . $disp);
                        \header('Content-Transfer-Encoding: binary');
                        \header('Accept-Ranges: bytes');
                        if ($code === 206) {
                            \header("Content-Range: bytes {$start}-{$end}/{$size}");
                            \header('Content-Length: ' . (string)($end - $start + 1));
                        } else {
                            if ($size > 0) \header('Content-Length: ' . (string)$size);
                        }
                        \header('Cache-Control: no-store, max-age=0');
                        \header('Pragma: no-cache');
                        \header('Expires: 0');
                    }

                    if ($start > 0) \fseek($fp, $start);
                    $left = ($code === 206) ? ($end - $start + 1) : $size;

                    $chunk = 8192 * 8; // 64KB 基本塊
                    $bps   = self::bits_to_bytes_per_sec($limit_bits_per_sec); // 0 = 不限
                    $t0    = \microtime(true);
                    $sent  = 0;

                    while ($left > 0 && !\feof($fp)) {
                        $read = ($left > $chunk) ? $chunk : $left;
                        $buf  = \fread($fp, $read);
                        if ($buf === false) break;

                        echo $buf;
                        $len  = \strlen($buf);
                        $left -= $len;
                        $sent += $len;

                        // 節流：平均速率控制
                        if ($bps > 0) {
                            $elapsed  = \microtime(true) - $t0;
                            $expected = $sent / $bps;
                            if ($expected > $elapsed) {
                                $sleep = (int)\max(0, ($expected - $elapsed) * 1_000_000);
                                if ($sleep > 0) \usleep($sleep);
                            }
                        }

                        if (\connection_status() != \CONNECTION_NORMAL) break;
                        \flush();
                    }
                    \fclose($fp);
                    if ($tempZip) { @\unlink($tempZip); }
                    exit;
                }
            */


            //接收上傳檔案(拆分上傳)
            // quota_remain_bytes：剩餘可用空間（Byte），null 表示不限制
            public static function read_upload(
                string $field = 'file',
                ?string $targetDir = null,
                int $limit_bits_per_sec = 0,
                ?int $quota_remain_bytes = null,
                bool $auto_replace_name = false,
                string $replace_symbol = '-'
            ): array {
                if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                    throw new \RuntimeException('只接受 POST');
                }
                $h = static function(string $name): ?string {
                    $key = 'HTTP_' . \strtoupper(\str_replace('-', '_', $name));
                    return $_SERVER[$key] ?? null;
                };

                $uploadId   = $_POST['upload_id'] ?? $h('X-Upload-Id') ?? null;
                $chunkIndex = $_POST['chunk_index'] ?? $h('X-Chunk-Index') ?? null;
                $chunkTotal = $_POST['chunk_total'] ?? $h('X-Chunk-Total') ?? null;
                $filename   = $_POST['filename']    ?? $h('X-File-Name')  ?? null;

                $target  = $targetDir ?? ($_POST['target_dir'] ?? $h('X-Target-Dir') ?? null);
                $baseDir = $target ? \rtrim($target, "/\\") : (\rtrim(\sys_get_temp_dir(), "/\\") . \DIRECTORY_SEPARATOR . 'uploads');

                if ($uploadId === null || $chunkIndex === null || $chunkTotal === null) {
                    throw new \InvalidArgumentException('缺少必要參數：upload_id/chunk_index/chunk_total');
                }
                $chunkIndex = (int)$chunkIndex;
                $chunkTotal = (int)$chunkTotal;
                if ($chunkIndex < 0 || $chunkTotal < 1 || $chunkIndex >= $chunkTotal) {
                    throw new \InvalidArgumentException('分片索引或總數不合法');
                }

                // --- 檔名取得 ---
                if ($filename === null) {
                    if (isset($_FILES[$field]['name']) && \is_string($_FILES[$field]['name'])) $filename = $_FILES[$field]['name'];
                    else throw new \InvalidArgumentException('缺少檔名 filename');
                }
                $filename = \trim($filename);

                // 防呆：替代符號不可是空字串或含路徑分隔/ NUL；否則回退為 '-'
                if ($replace_symbol === '' || preg_match('#[\/\0]#', $replace_symbol)) {
                    $replace_symbol = '-';
                }

                // 先把不可能出現在檔名的字元統一替代（NUL、/、\）
                $filename = \str_replace(["\0", '/', '\\'], $replace_symbol, $filename);

                // 空名 / . / .. 一率視為非法（稍後若 auto 模式會修成符號）
                $isTrivialIllegal = ($filename === '' || $filename === '.' || $filename === '..');

                // --- 自動修正 or 嚴格驗證 ---
                if ($auto_replace_name) {
                    // 允許：英數、漢字、[]()_-、空白、點；其餘字元 → $replace_symbol
                    $filename = preg_replace('/[^A-Za-z0-9\p{Han}\[\]\(\)\-_. ]/u', $replace_symbol, $filename);

                    // 頭尾空白與點：改成替代符號（避免被檔案系統吞掉或有怪異名字）
                    $filename = preg_replace('/^[\s\.]+/u', $replace_symbol, $filename);
                    $filename = preg_replace('/[\s\.]+$/u', $replace_symbol, $filename);

                    // 折疊連續替代符號
                    $q = preg_quote($replace_symbol, '/');
                    $filename = preg_replace('/' . $q . '{2,}/', $replace_symbol, $filename);

                    // 若仍為空/點/雙點 → 指定為替代符號
                    if ($isTrivialIllegal || $filename === '' || $filename === '.' || $filename === '..') {
                        $filename = $replace_symbol;
                    }

                    // 長度限制（以字元數粗略限制 255）
                    if (mb_strlen($filename, 'UTF-8') > 255) {
                        $filename = mb_substr($filename, 0, 255, 'UTF-8');
                    }
                } else {
                    if ($isTrivialIllegal) {
                        throw new \InvalidArgumentException('檔名非法');
                    }
                    /* 允許：英數、漢字、[]()_-、空白、點 */
                    if (!preg_match('/^[A-Za-z0-9\p{Han}\[\]\(\)\-_\. ]+$/u', $filename)) {
                        throw new \InvalidArgumentException('檔名含非法字元');
                    }
                    /* 去除首尾的空白與點，避免奇怪檔名（嚴格模式是「移除」不是替代） */
                    $filename = preg_replace('/^[\s\.]+|[\s\.]+$/u', '', $filename);
                    if ($filename === '') {
                        throw new \InvalidArgumentException('檔名非法');
                    }
                    if (mb_strlen($filename, 'UTF-8') > 255) {
                        throw new \InvalidArgumentException('檔名過長');
                    }
                }

                if (!\is_dir($baseDir)) { if (!@\mkdir($baseDir, 0775, true)) throw new \RuntimeException("建立目錄失敗: {$baseDir}"); }
                if (!\is_writable($baseDir)) throw new \RuntimeException("目錄不可寫: {$baseDir}");

                // --- staging & meta：第一片決定 final filename；後續片沿用 ---
                $stagingRoot = $baseDir . \DIRECTORY_SEPARATOR . '.chunks';
                if (!\is_dir($stagingRoot)) { @\mkdir($stagingRoot, 0775, true); }
                $safeId  = \preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$uploadId);
                $staging = $stagingRoot . \DIRECTORY_SEPARATOR . $safeId;
                if (!\is_dir($staging)) { @\mkdir($staging, 0775, true); }

                $metaPath = $staging . \DIRECTORY_SEPARATOR . 'meta.json';
                if (!\file_exists($metaPath)) {
                    $meta = [
                        'upload_id'   => $uploadId,
                        'filename'    => $filename, // 已是替換後或驗證後的結果
                        'chunk_total' => $chunkTotal,
                        'created_at'  => \date('c'),
                        'ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
                    ];
                    @\file_put_contents($metaPath, \json_encode($meta, \JSON_UNESCAPED_UNICODE|\JSON_UNESCAPED_SLASHES), \LOCK_EX);
                } else {
                    // 後續分片統一採用第一片決定的檔名
                    $metaRaw = @\file_get_contents($metaPath);
                    $metaObj = $metaRaw ? @\json_decode($metaRaw, true) : null;
                    if ($metaObj && isset($metaObj['filename']) && \is_string($metaObj['filename']) && $metaObj['filename'] !== '') {
                        $filename = $metaObj['filename'];
                    }
                }

                // 取得分片內容至暫存檔
                $srcTmp = null;
                if (isset($_FILES[$field]) && \is_uploaded_file($_FILES[$field]['tmp_name'])) {
                    $srcTmp = $_FILES[$field]['tmp_name'];
                } else {
                    $tmp = \tempnam(\sys_get_temp_dir(), 'chunk_');
                    if ($tmp === false) throw new \RuntimeException('建立暫存檔失敗');
                    $in  = \fopen('php://input', 'rb');
                    $out = \fopen($tmp, 'wb');
                    if (!$in || !$out) {
                        if ($in) \fclose($in); if ($out) \fclose($out);
                        @\unlink($tmp);
                        throw new \RuntimeException('讀取請求內容失敗');
                    }
                    $bps = self::bits_to_bytes_per_sec($limit_bits_per_sec); // 0 = 不限
                    if ($bps > 0) self::copy_with_rate($in, $out, $bps);
                    else \stream_copy_to_stream($in, $out);
                    \fclose($in); \fclose($out);
                    $srcTmp = $tmp;
                }

                $partPath = $staging . \DIRECTORY_SEPARATOR . $chunkIndex . '.part';
                if (\file_exists($partPath)) { @\unlink($partPath); }
                if (!@\rename($srcTmp, $partPath)) {
                    if (!@\copy($srcTmp, $partPath)) { @\unlink($srcTmp); throw new \RuntimeException('寫入分片失敗'); }
                    @\unlink($srcTmp);
                }

                // 額度檢查：所有已收分片大小總和，若超過剩餘空間 → 清除 staging 並中止
                if (is_int($quota_remain_bytes) && $quota_remain_bytes >= 0) {
                    $parts = \glob($staging . \DIRECTORY_SEPARATOR . '*.part') ?: [];
                    $sum = 0;
                    foreach ($parts as $p) { $sum += (int)(@\filesize($p) ?: 0); }
                    if ($sum > $quota_remain_bytes) {
                        foreach ($parts as $p) { @\unlink($p); }
                        @\unlink($metaPath);
                        @\unlink($staging . \DIRECTORY_SEPARATOR . '.lock');
                        @\rmdir($staging);
                        throw new \RuntimeException('quota exceeded'); // 讓外層回應「insufficient space」
                    }
                }

                // 尚未收齊
                $parts = \glob($staging . \DIRECTORY_SEPARATOR . '*.part') ?: [];
                $received = \count($parts);
                if ($received < $chunkTotal) {
                    return ['done'=>false,'received'=>$received,'total'=>$chunkTotal,'upload_id'=>$uploadId,'staging'=>$staging];
                }

                // 收齊 → 合併
                $final    = self::unique_path($baseDir, $filename);
                $lockPath = $staging . \DIRECTORY_SEPARATOR . '.lock';
                $lock = \fopen($lockPath, 'c');
                if ($lock && \flock($lock, \LOCK_EX)) {
                    $out = \fopen($final, 'wb');
                    if (!$out) { if ($lock) { \flock($lock, \LOCK_UN); \fclose($lock); } throw new \RuntimeException('建立最終檔失敗'); }
                    for ($i = 0; $i < $chunkTotal; $i++) {
                        $pp = $staging . \DIRECTORY_SEPARATOR . $i . '.part';
                        if (!\is_file($pp)) { \fclose($out); if ($lock) { \flock($lock,\LOCK_UN); \fclose($lock);} throw new \RuntimeException("缺少分片: {$i}"); }
                        $in = \fopen($pp, 'rb');
                        \stream_copy_to_stream($in, $out);
                        \fclose($in);
                    }
                    \fclose($out);
                    for ($i = 0; $i < $chunkTotal; $i++) { @\unlink($staging . \DIRECTORY_SEPARATOR . $i . '.part'); }
                    @\unlink($metaPath); @\unlink($lockPath); @\rmdir($staging);
                } else {
                    if ($lock) \fclose($lock);
                    throw new \RuntimeException('取得合併鎖失敗');
                }

                $size = \filesize($final) ?: 0;
                return ['done'=>true,'path'=>$final,'filename'=>\basename($final),'size'=>$size];
            }


            /** 取得不覆蓋的唯一路徑，例如 file.txt → file (1).txt */
            private static function unique_path(string $dir, string $name): string
            {
                $dir  = rtrim($dir, "/\\");
                $name = trim($name);
                $ext  = '';
                $base = $name;

                $pos = strrpos($name, '.');
                if ($pos !== false) {
                    $ext  = substr($name, $pos);          // 含點
                    $base = substr($name, 0, $pos);
                }
                $i = 0;
                do {
                    $candidate = $dir . \DIRECTORY_SEPARATOR . ($i === 0 ? $base . $ext : "{$base} ({$i}){$ext}");
                    $i++;
                } while (file_exists($candidate));
                return $candidate;
            }

            // bit/s 轉 byte/s（0 表示不限）
            private static function bits_to_bytes_per_sec(int $bits): int
            {
                if ($bits <= 0) return 0;
                $b = intdiv($bits, 8);
                return $b > 0 ? $b : 1;
            }

            // 以平均速率 bytes/s 複製串流（節流用）
            private static function copy_with_rate($in, $out, int $bytesPerSec): void
            {
                $chunk = 8192 * 8; // 64KB
                $t0    = \microtime(true);
                $sent  = 0;
                while (!\feof($in)) {
                    $buf = \fread($in, $chunk);
                    if ($buf === false) break;
                    $len = \strlen($buf);
                    if ($len === 0) continue;
                    $w = \fwrite($out, $buf);
                    if ($w === false) throw new \RuntimeException('寫入失敗');
                    $sent += $w;

                    $elapsed  = \microtime(true) - $t0;
                    $expected = $sent / $bytesPerSec;
                    if ($expected > $elapsed) {
                        $sleep = (int)\max(0, ($expected - $elapsed) * 1_000_000);
                        if ($sleep > 0) \usleep($sleep);
                    }
                }
            }

            // 移動檔案或資料夾：不改名；$target_path 視為「目的父目錄」；$strong_mod=true 允許覆蓋（先刪除後移動）
            public static function move_file(string $source_path, string $target_path, bool $strong_mod = false): string
            {
                $source_path = \rtrim(\trim($source_path), "/\\");
                $target_path = \rtrim(\trim($target_path), "/\\");
                if ($source_path === '' || $target_path === '') {
                    throw new \InvalidArgumentException('source_path/target_path 不得為空');
                }

                $src = \realpath($source_path);
                if ($src === false) {
                    throw new \InvalidArgumentException("來源不存在: {$source_path}");
                }
                $baseName = \basename($src);
                $isDir    = \is_dir($src);

                // 目的地為「父目錄」，不允許改名
                $dstParent = $target_path;
                $dst       = $dstParent . \DIRECTORY_SEPARATOR . $baseName;

                // 建立目的父目錄
                if (!\is_dir($dstParent)) {
                    if (!@\mkdir($dstParent, 0775, true)) {
                        throw new \RuntimeException("建立目的父目錄失敗: {$dstParent}");
                    }
                }
                if (!\is_writable($dstParent)) {
                    throw new \RuntimeException("目的父目錄不可寫: {$dstParent}");
                }

                // 目的已存在：依 strong_mod 處理
                if (\file_exists($dst)) {
                    if (!$strong_mod) {
                        throw new \RuntimeException("目的已存在: {$dst}");
                    }
                    // 強制模式：先移除
                    $it = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($dst, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::CHILD_FIRST
                    );
                    foreach ($it as $f) {
                        $p = $f->getPathname();
                        if ($f->isDir()) { if (!@\rmdir($p)) { throw new \RuntimeException("刪除目錄失敗: {$p}"); } }
                        else             { if (!@\unlink($p)) { throw new \RuntimeException("刪除檔案失敗: {$p}"); } }
                    }
                    if (\is_dir($dst)) { if (!@\rmdir($dst)) { throw new \RuntimeException("清理目的地失敗: {$dst}"); } }
                    else { @\unlink($dst); }
                }

                // 先嘗試原子移動（同檔案系統最有效率）
                if (@\rename($src, $dst)) {
                    return $dst;
                }

                // rename 失敗 → 跨裝置或權限問題，改用「複製 + 刪除來源」
                if ($isDir) {
                    // 建立根目錄
                    if (!@\mkdir($dst, 0775, true) && !\is_dir($dst)) {
                        throw new \RuntimeException("建立目的目錄失敗: {$dst}");
                    }
                    $it = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::SELF_FIRST
                    );
                    foreach ($it as $f) {
                        $from = $f->getPathname();
                        $rel  = \substr($from, \strlen($src) + 1); // 相對於來源根
                        $to   = $dst . \DIRECTORY_SEPARATOR . $rel;

                        if ($f->isDir()) {
                            if (!\is_dir($to) && !@\mkdir($to, 0775, true)) {
                                throw new \RuntimeException("建立子目錄失敗: {$to}");
                            }
                        } else {
                            $parent = \dirname($to);
                            if (!\is_dir($parent) && !@\mkdir($parent, 0775, true)) {
                                throw new \RuntimeException("建立檔案父目錄失敗: {$parent}");
                            }
                            if (!@\copy($from, $to)) {
                                throw new \RuntimeException("複製失敗: {$from} -> {$to}");
                            }
                        }
                    }
                    // 移除來源樹
                    $rit = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::CHILD_FIRST
                    );
                    foreach ($rit as $f) {
                        $p = $f->getPathname();
                        if ($f->isDir()) { if (!@\rmdir($p)) { throw new \RuntimeException("刪除來源目錄失敗: {$p}"); } }
                        else             { if (!@\unlink($p)) { throw new \RuntimeException("刪除來源檔案失敗: {$p}"); } }
                    }
                    if (!@\rmdir($src)) {
                        throw new \RuntimeException("刪除來源根目錄失敗: {$src}");
                    }
                } else {
                    // 單一檔案
                    if (!@\copy($src, $dst)) {
                        throw new \RuntimeException("複製失敗: {$src} -> {$dst}");
                    }
                    if (!@\unlink($src)) {
                        // 回滾：刪掉已複製的目的檔
                        @\unlink($dst);
                        throw new \RuntimeException("刪除來源檔案失敗: {$src}");
                    }
                }

                return $dst;
            }

            //變更檔案&資料夾名稱
            public static function rename(string $target_path, string $new_name): string
            {
                $target_path = rtrim(trim($target_path), "/\\");
                $new_name    = trim($new_name);
                if ($target_path === '' || $new_name === '') {
                    throw new \InvalidArgumentException('target_path/new_name 不得為空');
                }

                // 來源存在檢查（保留符號連結也視為存在）
                $exists = file_exists($target_path) || is_link($target_path);
                if (!$exists) {
                    throw new \InvalidArgumentException("目標不存在: {$target_path}");
                }

                // 取實際父目錄與原名稱
                $real = realpath($target_path);
                // 若為符號連結，realpath 可能解析到實體；仍可用 dirname($target_path) 作為父目錄
                $parent = $real !== false ? dirname($real) : dirname($target_path);
                $origBase = basename($target_path);

                // 僅允許純名稱，不可含路徑元素
                if ($new_name === '.' || $new_name === '..' || str_contains($new_name, '/') || str_contains($new_name, '\\')) {
                    throw new \InvalidArgumentException('new_name 非法：不可含路徑分隔或為 . / ..');
                }

                // Unicode 正規化（若可用）
                if (class_exists('\Normalizer')) {
                    $nn = \Normalizer::normalize($new_name, \Normalizer::FORM_KC);
                    if ($nn !== null) $new_name = $nn;
                }

                // 平台命名規則檢查
                if (DIRECTORY_SEPARATOR === '\\') {
                    // Windows：禁用字元 + 結尾空白/點 + 保留名稱
                    if (preg_match('/[<>:"\/\\\\|?*\x00-\x1F]/u', $new_name)) {
                        throw new \InvalidArgumentException('new_name 含 Windows 非法字元');
                    }
                    if (rtrim($new_name, " .") !== $new_name) {
                        throw new \InvalidArgumentException('new_name 不能以空白或句點結尾（Windows）');
                    }
                    if (preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(\..*)?$/i', $new_name)) {
                        throw new \InvalidArgumentException('new_name 為 Windows 保留名稱');
                    }
                } else {
                    // POSIX（Linux/macOS）：禁止 / 與 NUL 與控制碼
                    if (preg_match('/[\/\0]/', $new_name) || preg_match('/[\x00-\x1F\x7F]/', $new_name)) {
                        throw new \InvalidArgumentException('new_name 含非法字元（POSIX）');
                    }
                    // macOS 亦採 POSIX 規則，/ 不允許；（此處不特別禁止冒號）
                }

                // 單一元件長度（位元組）限制
                if (strlen($new_name) > 255) {
                    throw new \InvalidArgumentException('new_name 過長（>255 bytes）');
                }

                // 若名稱相同，直接回傳
                if ($new_name === $origBase) {
                    return ($real !== false ? $real : ($parent . DIRECTORY_SEPARATOR . $origBase));
                }

                $dst = $parent . DIRECTORY_SEPARATOR . $new_name;

                // 目的不得已存在
                if (file_exists($dst) || is_link($dst)) {
                    throw new \RuntimeException("目的已存在：{$dst}");
                }

                // 執行更名
                if (!@rename($target_path, $dst)) {
                    $err = error_get_last();
                    $msg = $err['message'] ?? 'rename 失敗';
                    throw new \RuntimeException($msg);
                }

                return $dst;
            }

            //刪除檔案/資料夾
            public static function remove(string $target_path, bool $is_dir = false, bool $super_mode = false): void
            {
                $target_path = rtrim(trim($target_path), "/\\");
                if ($target_path === '' || $target_path === '.' || $target_path === '..') {
                    throw new \InvalidArgumentException('target_path 非法');
                }

                // 先處理符號連結：僅刪連結本身
                if (is_link($target_path)) {
                    if (!@unlink($target_path)) {
                        $msg = error_get_last()['message'] ?? '無法刪除符號連結';
                        throw new \RuntimeException($msg);
                    }
                    return;
                }

                $real = realpath($target_path);
                if ($real === false) {
                    throw new \InvalidArgumentException("目標不存在: {$target_path}");
                }

                // 根目錄額外保護
                if (!$super_mode && self::is_protected_system_dir($real)) {
                    throw new \RuntimeException("受保護的系統目錄不可刪除：{$real}");
                }

                if (is_dir($real)) {
                    if (!$is_dir) {
                        throw new \RuntimeException('目標為資料夾，請設定 is_dir=true 才能刪除');
                    }
                    // 遞迴刪除：對於連結一律 unlink，不深入追蹤
                    $it = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::CHILD_FIRST
                    );
                    foreach ($it as $f) {
                        $p = $f->getPathname();
                        if ($f->isLink() || $f->isFile()) {
                            if (!@unlink($p)) {
                                throw new \RuntimeException("刪除檔案/連結失敗: {$p}");
                            }
                        } else { // 目錄
                            if (!@rmdir($p)) {
                                throw new \RuntimeException("刪除目錄失敗: {$p}");
                            }
                        }
                    }
                    if (!@rmdir($real)) {
                        throw new \RuntimeException("刪除根目錄失敗: {$real}");
                    }
                    return;
                }

                // 普通檔案
                if (!@unlink($real)) {
                    $msg = error_get_last()['message'] ?? '刪除檔案失敗';
                    throw new \RuntimeException($msg);
                }
            }

            /** 判斷是否為受保護的系統「目錄本身」（僅阻擋精確匹配，不阻擋其子目錄） */
            private static function is_protected_system_dir(string $abs): bool
            {
                // 正規化
                $abs = rtrim($abs, "/\\");
                if ($abs === '') return true;

                if (DIRECTORY_SEPARATOR === '\\') {
                    // Windows：大小寫不敏感，統一為大寫與反斜線
                    $p = strtoupper(str_replace('/', '\\', $abs));
                    // 驅動器根（C:\、D:\…）
                    if (preg_match('/^[A-Z]:\\\\?$/', $p)) return true;

                    $protected = [
                        'C:\\WINDOWS',
                        'C:\\PROGRAM FILES',
                        'C:\\PROGRAM FILES (X86)',
                        'C:\\USERS',
                        'C:\\PROGRAMDATA',
                    ];
                    return in_array($p, $protected, true);
                }

                // POSIX（Linux/macOS）
                // 根目錄
                if ($abs === '/') return true;

                // 僅阻擋「目標等於下列之一」
                $protected = [
                    '/etc','/var','/usr','/home','/bin','/sbin','/lib','/lib64','/opt',
                    '/root','/boot','/proc','/sys','/dev','/run','/srv','/tmp','/System','/Applications','/Library','/Users'
                ];
                return in_array($abs, $protected, true);
            }

            // 檢查路徑是否有效（檔案或資料夾是否存在）
            // 不丟例外；存在回傳 true，不存在回傳 false。
            public static function check_path_exist(string $path): bool
            {
                $path = trim($path);
                if ($path === '') return false;

                // 直接判斷（含檔案/資料夾/有效的符號連結）
                if (@file_exists($path)) return true;

                // 有些情況尾端斜線會造成判斷失敗 → 去掉再試
                $alt = rtrim($path, "/\\");
                if ($alt !== '' && $alt !== $path && @file_exists($alt)) return true;

                // 試著解析相對路徑/符號連結
                $real = @realpath($path);
                return $real !== false && (@is_file($real) || @is_dir($real));
            }

            // 驗證並將路徑轉為絕對路徑（以呼叫者檔案所在目錄為基準）
            // $can_use_root=false 時：僅允許以 "./" 開頭的相對路徑；不可含 ".." 或 "~/"。
            // $can_use_root=true  時：允許以根目錄開頭（/...；Windows 亦允許 X:\...）。
            public static function check_path_valid_and_renew(string $path, bool $can_use_root = false): string
            {
                $raw = trim($path);
                if ($raw === '') throw new \InvalidArgumentException('path 不得為空');

                // 統一路徑分隔
                $p = str_replace('\\', '/', $raw);

                // 基本禁止：NUL/控制碼、..、~/ 起始
                if (str_contains($p, "\0") || preg_match('/[\x00-\x1F\x7F]/', $p)) {
                    throw new \InvalidArgumentException('path 含控制字元');
                }
                if (preg_match('#(^|/)\.\.(/|$)#', $p)) {
                    throw new \InvalidArgumentException('不允許 .. 走訪上層');
                }
                if (preg_match('#^~/#', $p)) {
                    throw new \InvalidArgumentException('不允許以 ~/ 起始');
                }

                // 是否絕對路徑
                $isAbs = ($p[0] === '/') || (\DIRECTORY_SEPARATOR === '\\' && preg_match('/^[A-Za-z]:\//', $p));

                if (!$can_use_root && $isAbs) {
                    throw new \InvalidArgumentException('僅允許以 ./ 開頭的相對路徑');
                }
                if (!$can_use_root && !preg_match('#^\./#', $p)) {
                    throw new \InvalidArgumentException('相對路徑必須以 ./ 開頭');
                }

                // 去除相對路徑開頭的 ./ 
                if (!$isAbs) {
                    $p = preg_replace('#^\.[/]+#', '', $p);
                }

                // 逐段名稱檢查
                $segs = array_values(array_filter(explode('/', $p), fn($s) => $s !== ''));
                foreach ($segs as $seg) {
                    if ($seg === '.' || $seg === '..') {
                        throw new \InvalidArgumentException('段名非法');
                    }
                    if (\DIRECTORY_SEPARATOR === '\\') {
                        // Windows 規則
                        if (preg_match('/[<>:"\/\\\\|?*\x00-\x1F]/u', $seg)) {
                            throw new \InvalidArgumentException("段名含 Windows 非法字元: {$seg}");
                        }
                        if (rtrim($seg, " .") !== $seg) {
                            throw new \InvalidArgumentException("段名不能以空白或句點結尾: {$seg}");
                        }
                        if (preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(\..*)?$/i', $seg)) {
                            throw new \InvalidArgumentException("段名為 Windows 保留名稱: {$seg}");
                        }
                    } else {
                        // POSIX 規則
                        if (preg_match('/[\/\0]/', $seg) || preg_match('/[\x00-\x1F\x7F]/', $seg)) {
                            throw new \InvalidArgumentException("段名含非法字元: {$seg}");
                        }
                    }
                    if (strlen($seg) > 255) {
                        throw new \InvalidArgumentException("段名過長: {$seg}");
                    }
                }

                // 組合絕對路徑（以呼叫者檔案的目錄為 base）
                $trail = str_ends_with($raw, '/') || str_ends_with($raw, '\\');

                if ($isAbs) {
                    $abs = implode('/', $segs);      // 去除多餘的 // 已處理
                    $abs = ($raw[0] === '/' ? '/' : '') . $abs;
                } else {
                    $base = self::caller_base_dir();
                    $abs  = rtrim(str_replace('\\', '/', $base), '/') . '/' . implode('/', $segs);
                }

                // 折疊多餘的連續斜線
                $abs = preg_replace('#/{2,}#', '/', $abs);

                // 轉為平台分隔符
                if (\DIRECTORY_SEPARATOR === '\\') {
                    $abs = str_replace('/', '\\', $abs);
                }

                // 保留輸入是否以分隔符結尾
                if ($trail && !str_ends_with($abs, \DIRECTORY_SEPARATOR)) {
                    $abs .= \DIRECTORY_SEPARATOR;
                }

                return $abs;
            }

            // 取得呼叫者檔案所在目錄（找出第一個與本檔不同的 frame）
            private static function caller_base_dir(): string
            {
                $bt = \debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS);
                foreach ($bt as $f) {
                    if (!isset($f['file'])) continue;
                    if (@\realpath($f['file']) !== @\realpath(__FILE__)) {
                        return \dirname($f['file']);
                    }
                }
                // 後援：使用目前工作目錄或本檔目錄
                $cwd = \getcwd();
                return $cwd !== false ? $cwd : \dirname(__FILE__);
            }

            // 僅驗證路徑格式是否允許：預設只接受以 "./" 開頭；若 $can_use_root=true 也接受以 "/" 開頭。
            // 禁止 ../、~、Windows 反斜線與控制字元；各段名稱不可為空/./..；回傳 bool。
            public static function check_path_allowed(
                string &$path,
                bool $can_use_root = false,
                bool $auto_replace_name = false,
                string $replace_symbol = '-'
            ): bool {
                $p = trim($path);
                if ($p === '') return false;

                // 先做一些整體層級的清理（只在 auto 模式）
                if ($auto_replace_name) {
                    // 統一分隔符：反斜線不當作分隔，直接替成符號，避免產生意外的跳脫
                    $p = str_replace('\\', $replace_symbol, $p);
                    // 折疊重複斜線
                    $p = preg_replace('#/{2,}#', '/', $p);
                }

                // 允許的開頭
                $isRel = str_starts_with($p, './');
                $isAbs = $can_use_root && str_starts_with($p, '/');
                if (!$isRel && !$isAbs) return false;

                // 禁止家目錄與上層跳脫（這類語意性片段不做修正；直接視為非法）
                if ($p[0] === '~') return false;
                if (preg_match('#(^|/)\.\.(?:/|$)#', $p)) return false;

                // 基本非法字元與樣式（整體）
                if (strpos($p, "\0") !== false || preg_match('/[\x00-\x1F\x7F]/', $p)) return false;
                if (strpos($p, '\\') !== false) return false;                     // 仍然禁止 Windows 反斜線
                if (preg_match('/^[A-Za-z]:[\\/]/', $p)) return false;            // 禁止磁碟機路徑
                if (strpos($p, '//') !== false) return false;                     // 不允許連續 //

                // 分段檢查/修正
                $parts = explode('/', $p);
                if ($isRel && $parts[0] === '.') array_shift($parts);             // 去掉開頭的 "."
                $hadTrailingSlash = ($p !== '/' && str_ends_with($p, '/'));
                if ($hadTrailingSlash) array_pop($parts);                         // 允許結尾斜線

                $fixed = [];
                foreach ($parts as $seg) {
                    // 空/單點/雙點：不允許（這是語意性錯誤，不嘗試自動修）
                    if ($seg === '' || $seg === '.' || $seg === '..') return false;

                    $orig = $seg;
                    if ($auto_replace_name) {
                        // 1) 替換常見非法字元（POSIX 控制字元 + 我們不接受的符號）
                        //    在 Windows 環境會再加強（保留名/禁字）
                        // 控制字元（含 DEL）
                        $seg = preg_replace('/[\x00-\x1F\x7F]/u', $replace_symbol, $seg);
                        // 明確不允許的（你原本全域已擋了 '\'，此處保險再處理）
                        $seg = str_replace('\\', $replace_symbol, $seg);

                        // 2) Windows 相容：禁字 + 段尾空白/點
                        $onWindows = (DIRECTORY_SEPARATOR === '\\');
                        if ($onWindows) {
                            // 禁字：<>:"\|?*
                            $seg = preg_replace('/[<>:"\\\\|?*]/u', $replace_symbol, $seg);
                            // 段尾空白或句點 → 以符號替代（而不是移除）
                            if (preg_match('/[ .]+$/u', $seg)) {
                                $seg = preg_replace('/[ .]+$/u', $replace_symbol, $seg);
                            }
                            // 保留名：CON/PRN/AUX/NUL/COM1..9/LPT1..9 → 尾端加符號
                            if (preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/iu', $seg)) {
                                $seg .= $replace_symbol;
                            }
                        }

                        // 3) 若整段被清到空，補一個符號
                        if ($seg === '') $seg = $replace_symbol;

                        // 4) 折疊連續的替代符號，避免出現 "---"
                        $quoted = preg_quote($replace_symbol, '/');
                        $seg = preg_replace('/' . $quoted . '{2,}/', $replace_symbol, $seg);

                        // 5) 長度限制（以 bytes 為準，最多 255）
                        if (strlen($seg) > 255) {
                            // 以 UTF-8 單位做安全截斷（避免切斷多位元組）
                            if (function_exists('mb_strcut')) {
                                $seg = mb_strcut($seg, 0, 255, 'UTF-8');
                            } else {
                                // 沒有 mbstring 的退路（可能會切斷多位元組）
                                $seg = substr($seg, 0, 255);
                            }
                        }
                    } else {
                        // 僅檢查（維持你原本的嚴格規則）
                        if (strlen($seg) > 255) return false;

                        if (DIRECTORY_SEPARATOR === '\\') {
                            if (preg_match('/[<>:"\\\\|?*\x00-\x1F]/u', $seg)) return false;
                            if (rtrim($seg, ' .') !== $seg) return false;             // 不得以空白或句點結尾
                            if (preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/i', $seg)) return false;
                        } else {
                            if (preg_match('/[\x00-\x1F\x7F]/', $seg)) return false;
                        }
                    }

                    $fixed[] = $seg;
                }

                // 回組路徑（如果有自動修正則套用）
                if ($auto_replace_name) {
                    $p = ($isAbs ? '' : './') . implode('/', $fixed) . ($hadTrailingSlash ? '/' : '');
                    // 再次保險檢查：不應該出現空段或 // 等
                    if (strpos($p, '//') !== false) $p = preg_replace('#/{2,}#', '/', $p);
                    // 更新呼叫端的變數
                    $path = $p;
                }

                return true;
            }


            // 讀取指定資料夾清單（含檔名/大小/型態/日期）
            // 回傳：array([ 'name'=>..., 'size'=>'10MB', 'type'=>'...', 'date'=>'YYYY/MM/DD HH:MM:SS' ], ...)
            public static function get_dir_list(string $path): array
            {
                $path = trim($path);
                if ($path === '') {
                    throw new \InvalidArgumentException('路徑不得為空');
                }

                $abs = \realpath($path);
                if ($abs === false || !\is_dir($abs)) {
                    throw new \InvalidArgumentException("不是有效的資料夾：{$path}");
                }

                // MIME 偵測器（可用就用，否則退回副檔名）
                $finfo = \class_exists('\finfo') ? new \finfo(\FILEINFO_MIME_TYPE) : null;

                $out = [];
                $dh = @\opendir($abs);
                if ($dh === false) {
                    throw new \RuntimeException("無法開啟資料夾：{$abs}");
                }

                try {
                    while (($name = \readdir($dh)) !== false) {
                        if ($name === '.' || $name === '..') continue;

                        $full = $abs . \DIRECTORY_SEPARATOR . $name;

                        // 取得型態與大小
                        if (@\is_dir($full)) {
                            $type  = '資料夾';
                            $bytes = self::dir_total_size($full);  // 遞迴計算
                        } else {
                            $type  = '檔案';
                            if ($finfo) {
                                $mime = @$finfo->file($full);
                                if (\is_string($mime) && $mime !== '') $type = $mime;
                            } else {
                                $ext = \pathinfo($name, \PATHINFO_EXTENSION);
                                if ($ext !== '') $type = \strtolower($ext);
                            }
                            $bytes = @\filesize($full) ?: 0;
                        }

                        $mtime = @\filemtime($full) ?: 0;

                        $out[] = [
                            'name' => $name,
                            'size' => self::format_bytes($bytes),
                            'type' => $type,
                            'date' => \date('Y/m/d H:i:s', $mtime),
                        ];
                    }
                } finally {
                    @\closedir($dh);
                }

                return $out;
            }

            // 取得「單一檔案」資訊
            public static function get_file_info(string $path): array
            {
                $path = \trim($path);
                if ($path === '') {
                    throw new \InvalidArgumentException('路徑不得為空');
                }

                $abs = \realpath($path);
                if ($abs === false || !\is_file($abs)) {
                    throw new \InvalidArgumentException("不是有效的檔案：{$path}");
                }
                if (!\is_readable($abs)) {
                    throw new \RuntimeException("檔案不可讀：{$abs}");
                }

                // 大小
                $bytes = (int) (@\filesize($abs) ?: 0);

                // 型態（優先 finfo，否則以副檔名退回；空檔補為 application/x-empty）
                $type = '檔案';
                if (\class_exists('\finfo')) {
                    $finfo = new \finfo(\FILEINFO_MIME_TYPE);
                    $mime  = @$finfo->file($abs);
                    if (\is_string($mime) && $mime !== '') $type = $mime;
                } else {
                    $ext = \pathinfo($abs, \PATHINFO_EXTENSION);
                    if ($ext !== '') $type = \strtolower($ext);
                }
                if ($bytes === 0 && $type === '檔案') {
                    $type = 'application/x-empty';
                }

                $mtime = @\filemtime($abs) ?: 0;

                return [
                    'name' => \basename($abs),
                    'size' => self::format_bytes($bytes),
                    'type' => $type,
                    'date' => \date('Y/m/d H:i:s', $mtime),
                ];
            }


            /** 遞迴計算資料夾總大小（不追蹤符號連結） */
            private static function dir_total_size(string $dir): int
            {
                $bytes = 0;
                try {
                    $it = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator(
                            $dir,
                            \FilesystemIterator::SKIP_DOTS // 不跟隨 symlink，避免循環
                        ),
                        \RecursiveIteratorIterator::SELF_FIRST
                    );
                    foreach ($it as $fi) {
                        /** @var \SplFileInfo $fi */
                        if ($fi->isFile()) {
                            $bytes += (int)$fi->getSize();
                        }
                    }
                } catch (\Throwable $e) {
                    // 讀不到的檔案/目錄略過（不拋例外，避免整體失敗）
                }
                return $bytes;
            }

            /** 將位元組數格式化為 B/KB/MB/GB/TB（1024 進位，去除多餘小數） */
            private static function format_bytes(int $bytes): string
            {
                $units = ['B','KB','MB','GB','TB','PB'];
                $i = 0;
                $val = (float)\max(0, $bytes);
                while ($val >= 1024 && $i < \count($units)-1) { $val /= 1024; $i++; }

                // 0/整數用整數，其餘最多兩位小數（去掉尾端 0）
                $s = ($val >= 100 || $i === 0) ? \number_format($val, 0) : \rtrim(rtrim(\number_format($val, 2, '.', ''), '0'), '.');
                return $s . $units[$i];
            }

            // 計算指定資料夾已使用大小（回傳位元組 Byte）
            // 不追蹤符號連結；若路徑不存在或不是資料夾會拋例外。
            public static function calculate_dir_used_size(string $path): int
            {
                $path = trim($path);
                if ($path === '') {
                    throw new \InvalidArgumentException('路徑不得為空');
                }

                $abs = \realpath($path);
                if ($abs === false || !\is_dir($abs)) {
                    throw new \InvalidArgumentException("不是有效的資料夾：{$path}");
                }

                // 直接重用類別裡的遞迴計算器（不追蹤 symlink）
                return self::dir_total_size($abs);
            }

            // 取得路徑大小（Byte）。可處理檔案/資料夾；預設不追蹤 symlink。
            public static function path_size_bytes(string $path, bool $follow_symlink = false): int
            {
                $path = \trim($path);
                if ($path === '') {
                    throw new \InvalidArgumentException('路徑不得為空');
                }

                // 若是符號連結
                if (\is_link($path)) {
                    if (!$follow_symlink) {
                        $st = @\lstat($path);
                        return \is_array($st) ? (int)($st['size'] ?? 0) : 0; // 連結本身大小
                    }
                    $rp = @\realpath($path);
                    if ($rp === false) return 0; // 壞掉的連結
                    $path = $rp; // 追蹤到實體
                }

                // 一般檔案
                if (@\is_file($path)) {
                    $sz = @\filesize($path);
                    return $sz === false ? 0 : (int)$sz;
                }

                // 資料夾（不追蹤內部 symlink）
                if (@\is_dir($path)) {
                    return self::dir_total_size($path);
                }

                throw new \InvalidArgumentException("不是有效的檔案或資料夾：{$path}");
            }


            // === 把多個來源壓成一個 zip ===
            /**
             * 將多個來源（檔案/資料夾）打包為 zip（支援密碼）。
             *
             * @param array       $sources   來源絕對路徑清單（檔案或資料夾）
             * @param string      $zipPath   目的 zip 絕對路徑（若已存在會覆蓋）
             * @param int         $level     壓縮等級：0=不壓縮；1~9=Deflate 等級；預設 6
             * @param string|null $password  若不為 null，使用此密碼加密（優先 AES-256）
             * @return string
             */
            public static function zip_paths(array $sources, string $zipPath, int $level = 6, ?string $password = null): string
            {
                if (!\extension_loaded('zip')) {
                    throw new \RuntimeException('未載入 zip 擴充套件（請安裝 php8.4-zip 並重啟 Apache）');
                }
                if (empty($sources)) {
                    throw new \InvalidArgumentException('來源清單不得為空');
                }

                $zipPath = \trim($zipPath);
                if ($zipPath === '' || \str_ends_with($zipPath, '/') || \str_ends_with($zipPath, '\\')) {
                    throw new \InvalidArgumentException('zipPath 必須是檔案路徑，而非目錄');
                }
                $zipDir = \dirname($zipPath);
                if (!@\is_dir($zipDir) && !@\mkdir($zipDir, 0775, true)) {
                    throw new \RuntimeException("建立目的資料夾失敗：{$zipDir}");
                }
                if (!@\is_writable($zipDir)) {
                    throw new \RuntimeException("目的資料夾不可寫：{$zipDir}");
                }
                if (@\is_file($zipPath) && !@\unlink($zipPath)) {
                    throw new \RuntimeException("無法覆蓋既有檔案：{$zipPath}");
                }

                $items = [];
                foreach ($sources as $src) {
                    $src = \rtrim(\trim((string)$src), "/\\");
                    if ($src === '') throw new \InvalidArgumentException('來源路徑不得為空');
                    $real = @\realpath($src);
                    if ($real === false || (!@\is_file($real) && !@\is_dir($real))) {
                        throw new \InvalidArgumentException("來源不存在或不可讀：{$src}");
                    }
                    $items[] = ['real'=>$real, 'base'=>\basename($real), 'is_dir'=>@\is_dir($real)];
                }

                $za = new \ZipArchive();
                if ($za->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException("開啟 zip 失敗：{$zipPath}");
                }

                $canSetEnc = \method_exists($za, 'setEncryptionName');
                $hasAES256 = \defined('\ZipArchive::EM_AES_256');
                $hasPKWARE = \defined('\ZipArchive::EM_TRAD_PKWARE');

                $addFileWithLevel = function(\ZipArchive $zip, string $abs, string $local) use ($level, $password, $canSetEnc, $hasAES256, $hasPKWARE) {
                    $local = \str_replace('\\', '/', $local);
                    if (!$zip->addFile($abs, $local)) {
                        throw new \RuntimeException("加入檔案失敗：{$abs}");
                    }
                    // 壓縮等級
                    if ($level <= 0) {
                        if (\method_exists($zip, 'setCompressionName')) {
                            $zip->setCompressionName($local, \ZipArchive::CM_STORE, 0);
                        }
                    } else {
                        if (\method_exists($zip, 'setCompressionName')) {
                            $zip->setCompressionName($local, \ZipArchive::CM_DEFLATE, \max(1, \min(9, $level)));
                        }
                    }
                    // 加密（逐檔設定）
                    if ($password !== null) {
                        if ($canSetEnc && $hasAES256) {
                            if (!$zip->setEncryptionName($local, \ZipArchive::EM_AES_256, $password)) {
                                throw new \RuntimeException("設定 AES-256 加密失敗：{$local}");
                            }
                        } elseif ($canSetEnc && $hasPKWARE) {
                            // 弱加密備援
                            if (!$zip->setEncryptionName($local, \ZipArchive::EM_TRAD_PKWARE, $password)) {
                                throw new \RuntimeException("設定 PKWARE 加密失敗：{$local}");
                            }
                        } else {
                            throw new \RuntimeException('此 PHP/libzip 不支援建立加密 ZIP（缺 setEncryptionName）');
                        }
                    }
                };

                foreach ($items as $it) {
                    $rootReal = $it['real'];
                    $rootBase = $it['base'];
                    if ($it['is_dir']) {
                        $za->addEmptyDir($rootBase . '/');
                        $iter = new \RecursiveIteratorIterator(
                            new \RecursiveDirectoryIterator($rootReal, \FilesystemIterator::SKIP_DOTS),
                            \RecursiveIteratorIterator::SELF_FIRST
                        );
                        $rootLen = \strlen($rootReal) + 1;
                        foreach ($iter as $fi) {
                            /** @var \SplFileInfo $fi */
                            if ($fi->isLink()) continue; // 不跟 symlink
                            $abs = $fi->getPathname();
                            $rel = \substr($abs, $rootLen);
                            $local = $rootBase . '/' . \str_replace('\\', '/', $rel);
                            if ($fi->isDir()) {
                                $za->addEmptyDir($local . '/');
                            } else {
                                $addFileWithLevel($za, $abs, $local);
                            }
                        }
                    } else {
                        $addFileWithLevel($za, $rootReal, $rootBase);
                    }
                }

                if (!$za->close()) {
                    throw new \RuntimeException('關閉 zip 檔案失敗');
                }
                return $zipPath;
            }



            // === 把 zip 解到指定資料夾（含基本安全檢查） ===
            /**
             * 解壓 zip 到指定資料夾（支援密碼；含 Zip-Slip 防護）。
             *
             * @param string      $zipPath
             * @param string      $destDir
             * @param string|null $password  若有密碼請提供
             * @return array  ['dest'=>string, 'files'=>int, 'dirs'=>int]
             */
            public static function unzip_to_dir(string $zipPath, string $destDir, ?string $password = null): array
            {
                if (!\extension_loaded('zip')) {
                    throw new \RuntimeException('未載入 zip 擴充套件（請安裝 php8.4-zip 並重啟 Apache）');
                }
                $zipPath = \trim($zipPath);
                $destDir = \rtrim(\trim($destDir), "/\\");
                if ($zipPath === '' || !@\is_file($zipPath) || !@\is_readable($zipPath)) {
                    throw new \InvalidArgumentException("來源 zip 不存在或不可讀：{$zipPath}");
                }
                if ($destDir === '') throw new \InvalidArgumentException('目的資料夾不得為空');
                if (!@\is_dir($destDir) && !@\mkdir($destDir, 0775, true)) {
                    throw new \RuntimeException("建立目的資料夾失敗：{$destDir}");
                }
                if (!@\is_writable($destDir)) {
                    throw new \RuntimeException("目的資料夾不可寫：{$destDir}");
                }

                $za = new \ZipArchive();
                if ($za->open($zipPath) !== true) {
                    throw new \RuntimeException("開啟 zip 失敗：{$zipPath}");
                }
                if ($password !== null) {
                    // 供讀取/解密之用
                    if (!@$za->setPassword($password)) {
                        $za->close();
                        throw new \RuntimeException('設定 ZIP 密碼失敗（可能密碼錯誤或不支援）');
                    }
                }

                $files = 0; $dirs = 0;
                for ($i = 0; $i < $za->numFiles; $i++) {
                    $stat = $za->statIndex($i);
                    if (!$stat || !isset($stat['name'])) continue;
                    $name = (string)$stat['name'];
                    $name = \str_replace('\\', '/', $name);
                    $name = \preg_replace('#^/+#', '', $name);
                    $name = \preg_replace('#^\./#', '', $name);
                    if (\preg_match('#(^|/)\.\.(?:/|$)#', $name)) {
                        $za->close();
                        throw new \RuntimeException("zip 內容含非法路徑：{$name}");
                    }
                    if ($name === '') continue;

                    $outPath = $destDir . \DIRECTORY_SEPARATOR . \str_replace('/', \DIRECTORY_SEPARATOR, $name);
                    if (\str_ends_with($name, '/')) {
                        if (!@\is_dir($outPath) && !@\mkdir($outPath, 0775, true)) {
                            $za->close();
                            throw new \RuntimeException("建立資料夾失敗：{$outPath}");
                        }
                        $dirs++;
                        continue;
                    }

                    $parent = \dirname($outPath);
                    if (!@\is_dir($parent) && !@\mkdir($parent, 0775, true)) {
                        $za->close();
                        throw new \RuntimeException("建立父目錄失敗：{$parent}");
                    }

                    $in = $za->getStream($stat['name']); // 若為加密檔，會使用 setPassword 的密碼
                    if ($in === false) {
                        $za->close();
                        throw new \RuntimeException("讀取壓縮內容失敗（密碼可能錯誤）：{$name}");
                    }
                    $out = \fopen($outPath, 'wb');
                    if ($out === false) {
                        \fclose($in);
                        $za->close();
                        throw new \RuntimeException("無法建立檔案：{$outPath}");
                    }
                    \stream_copy_to_stream($in, $out);
                    \fclose($in); \fclose($out);
                    $files++;
                }
                $za->close();
                return ['dest'=>$destDir, 'files'=>$files, 'dirs'=>$dirs];
            }


            // === 建立 RAR（多來源，完整覆蓋，保留樹狀結構） ===
            /**
             * 建立 RAR（多來源；支援密碼，選擇是否加密標頭）。
             *
             * @param array       $sources
             * @param string      $rarPath
             * @param int         $level         0..9 → 映射到 -m0..-m5
             * @param string|null $password      若提供則加密
             * @param bool        $encryptHeader true 時使用 -hp（連檔名一起加密）
             */
            public static function rar_create_paths(array $sources, string $rarPath, int $level = 6, ?string $password = null, bool $encryptHeader = false): string
            {
                $rar = self::find_executable_(['rar']);
                if ($rar === null) {
                    throw new \RuntimeException('系統未找到 "rar" 指令，請先安裝：sudo apt install -y rar');
                }
                if (empty($sources)) throw new \InvalidArgumentException('來源清單不得為空');

                $rarPath = \trim($rarPath);
                if ($rarPath === '' || \str_ends_with($rarPath, '/') || \str_ends_with($rarPath, '\\')) {
                    throw new \InvalidArgumentException('rarPath 必須是檔案路徑，而非目錄');
                }
                $rarDir = \dirname($rarPath);
                if (!@\is_dir($rarDir) && !@\mkdir($rarDir, 0775, true)) {
                    throw new \RuntimeException("建立目的資料夾失敗：{$rarDir}");
                }
                if (!@\is_writable($rarDir)) {
                    throw new \RuntimeException("目的資料夾不可寫：{$rarDir}");
                }
                if (@\is_file($rarPath) && !@\unlink($rarPath)) {
                    throw new \RuntimeException("無法覆蓋既有檔案：{$rarPath}");
                }

                $realSources = [];
                foreach ($sources as $src) {
                    $src = \rtrim(\trim((string)$src), "/\\");
                    if ($src === '') throw new \InvalidArgumentException('來源路徑不得為空');
                    $real = @\realpath($src);
                    if ($real === false || (!@\is_file($real) && !@\is_dir($real))) {
                        throw new \InvalidArgumentException("來源不存在或不可讀：{$src}");
                    }
                    $realSources[] = $real;
                }

                $lvl = \max(0, \min(9, $level));
                $map = [0=>0,1=>1,2=>1,3=>2,4=>2,5=>3,6=>3,7=>4,8=>4,9=>5];
                $rarM = $map[$lvl];

                $args = [];
                $args[] = escapeshellcmd($rar);
                $args[] = 'a';
                $args[] = '-r';
                $args[] = '-ep1';
                $args[] = '-idq';
                $args[] = '-y';
                $args[] = '-m' . $rarM;
                if ($password !== null) {
                    // 注意：密碼會出現在 process list 中（系統層風險，無法避免）
                    $args[] = $encryptHeader ? ('-hp' . escapeshellarg($password)) : ('-p' . escapeshellarg($password));
                }
                $args[] = escapeshellarg($rarPath);
                foreach ($realSources as $s) $args[] = escapeshellarg($s);

                $cmd = implode(' ', $args);
                $exit = 0; $out = self::run_cmd_capture_($cmd, $exit);
                if ($exit !== 0) {
                    throw new \RuntimeException("建立 RAR 失敗（exit={$exit}）：{$out}");
                }
                return $rarPath;
            }


            /**
             * 解壓 RAR 到指定資料夾（支援密碼）。
             *
             * @param string      $rarPath
             * @param string      $destDir
             * @param string|null $password
             * @return array      ['dest'=>string, 'entries'=>int]
             */
            public static function unrar_to_dir(string $rarPath, string $destDir, ?string $password = null): array
            {
                $rarPath = \trim($rarPath);
                $destDir = \rtrim(\trim($destDir), "/\\");
                if ($rarPath === '' || !@\is_file($rarPath) || !@\is_readable($rarPath)) {
                    throw new \InvalidArgumentException("來源 RAR 不存在或不可讀：{$rarPath}");
                }
                if ($destDir === '') throw new \InvalidArgumentException('目的資料夾不得為空');
                if (!@\is_dir($destDir) && !@\mkdir($destDir, 0775, true)) {
                    throw new \RuntimeException("建立目的資料夾失敗：{$destDir}");
                }
                if (!@\is_writable($destDir)) {
                    throw new \RuntimeException("目的資料夾不可寫：{$destDir}");
                }

                // 1) unrar
                $unrar = self::find_executable_(['unrar']);
                if ($unrar !== null) {
                    $listCmd = escapeshellcmd($unrar) . ' lb -idq ' . escapeshellarg($rarPath);
                    $exit1 = 0; $listOut = self::run_cmd_capture_($listCmd, $exit1);
                    $entries = ($exit1 === 0) ? \max(0, \count(array_filter(explode("\n", $listOut), 'strlen'))) : 0;

                    $args = [escapeshellcmd($unrar), 'x', '-o+', '-idq', '-y'];
                    $args[] = ($password !== null) ? ('-p' . escapeshellarg($password)) : '-p-'; // -p- 表示空密碼且不互動
                    $args[] = escapeshellarg($rarPath);
                    $args[] = escapeshellarg($destDir);
                    $cmd = implode(' ', $args);
                    $exit = 0; $out = self::run_cmd_capture_($cmd, $exit);
                    if ($exit !== 0) {
                        throw new \RuntimeException("解壓 RAR 失敗（exit={$exit}）：{$out}");
                    }
                    return ['dest'=>$destDir, 'entries'=>$entries];
                }

                // 2) 7z
                $seven = self::find_executable_(['7z','7za']);
                if ($seven !== null) {
                    $listCmd = escapeshellcmd($seven) . ' l -ba ' . escapeshellarg($rarPath);
                    $exit1 = 0; $listOut = self::run_cmd_capture_($listCmd, $exit1);
                    $entries = 0;
                    if ($exit1 === 0) {
                        foreach (explode("\n", $listOut) as $line) {
                            if (\preg_match('/\s+\d{2}:\d{2}:\d{2}\s+.\s+(\d+)\s+(\d+)\s+(.+)$/', $line)) $entries++;
                        }
                    }
                    $args = [escapeshellcmd($seven), 'x', '-y'];
                    if ($password !== null) $args[] = '-p' . escapeshellarg($password);
                    $args[] = '-o' . $destDir;
                    $args[] = escapeshellarg($rarPath);
                    $cmd = implode(' ', $args);
                    $exit = 0; $out = self::run_cmd_capture_($cmd, $exit);
                    if ($exit !== 0) {
                        throw new \RuntimeException("7z 解壓失敗（exit={$exit}）：{$out}");
                    }
                    return ['dest'=>$destDir, 'entries'=>$entries];
                }

                // 3) PHP rar 擴充（如果有）
                if (\extension_loaded('rar') && \class_exists('\RarArchive')) {
                    $rar = ($password !== null)
                        ? \RarArchive::open($rarPath, $password)
                        : \RarArchive::open($rarPath);
                    if ($rar === false) {
                        throw new \RuntimeException("RarArchive 開啟失敗（可能密碼錯誤）：{$rarPath}");
                    }
                    $entries = 0;
                    $list = $rar->getEntries();
                    if (\is_array($list)) {
                        foreach ($list as $e) {
                            /** @var \RarEntry $e */
                            $name = \str_replace('\\', '/', $e->getName());
                            $name = \preg_replace('#^/+#', '', $name);
                            $name = \preg_replace('#^\./#', '', $name);
                            if (\preg_match('#(^|/)\.\.(?:/|$)#', $name)) {
                                $rar->close();
                                throw new \RuntimeException("RAR 內容含非法路徑：{$name}");
                            }
                            $outPath = $destDir . \DIRECTORY_SEPARATOR . \str_replace('/', \DIRECTORY_SEPARATOR, $name);
                            $parent  = \dirname($outPath);
                            if (!@\is_dir($parent) && !@\mkdir($parent, 0775, true)) {
                                $rar->close();
                                throw new \RuntimeException("建立父目錄失敗：{$parent}");
                            }
                            if (!$e->extract($destDir, null, $password)) {
                                $rar->close();
                                throw new \RuntimeException("解壓失敗：{$name}");
                            }
                            $entries++;
                        }
                    }
                    $rar->close();
                    return ['dest'=>$destDir, 'entries'=>$entries];
                }

                throw new \RuntimeException('系統未找到 unrar/7z，且 PHP 未啟用 rar 擴充；請安裝：sudo apt install -y unrar 或 p7zip-full');
            }


            // === 私有工具：找可執行檔 ===
            /**
             * 嘗試在 PATH 與常見路徑中找到可執行檔。
             * @param array $names 例如 ['rar'] 或 ['7z','7za']
             * @return string|null 完整路徑（或指令名），找不到回傳 null
             */
            private static function find_executable_(array $names): ?string
            {
                $cands = [];
                foreach ($names as $n) {
                    $n = \trim($n);
                    if ($n === '') continue;
                    if (str_contains($n, '/')) { // 給的是全路徑
                        $cands[] = $n;
                    } else {
                        $cands[] = "/usr/bin/{$n}";
                        $cands[] = "/usr/local/bin/{$n}";
                        $cands[] = "/snap/bin/{$n}";
                        $cands[] = $n; // 交給 PATH
                    }
                }
                foreach ($cands as $p) {
                    if ($p === '') continue;
                    // 若是絕對路徑
                    if (str_starts_with($p, '/')) {
                        if (@is_file($p) && @is_executable($p)) return $p;
                        continue;
                    }
                    // PATH 搜尋
                    if (\function_exists('shell_exec')) {
                        $out = @shell_exec('command -v ' . escapeshellarg($p) . ' 2>/dev/null');
                        if (\is_string($out) && ($found = \trim($out)) !== '') {
                            return $found;
                        }
                    }
                }
                return null;
            }


            // === 私有工具：執行外部指令，抓 stdout+stderr 與 exit code ===
            /**
             * @param string $cmd  完整命令列（已做好 escapeshellarg）
             * @param int    $exit 以參考帶回 Exit Code
             * @return string      stdout+stderr
             */
            private static function run_cmd_capture_(string $cmd, ?int &$exit = null): string
            {
                $desc = [
                    1 => ['pipe', 'w'], // stdout
                    2 => ['pipe', 'w'], // stderr
                ];
                $p = @proc_open($cmd, $desc, $pipes);
                if (!\is_resource($p)) {
                    $exit = 127;
                    return 'proc_open failed';
                }
                $out = stream_get_contents($pipes[1] ?? null) ?: '';
                $err = stream_get_contents($pipes[2] ?? null) ?: '';
                if (isset($pipes[1])) @fclose($pipes[1]);
                if (isset($pipes[2])) @fclose($pipes[2]);
                $exit = @proc_close($p);
                return \trim($out . ($err !== '' ? ("\n" . $err) : ''));
            }


            // === 建立 .tar.gz（多來源；覆蓋；保留樹狀；優先用 tar/gzip，無則退 PharData） ===
            /**
             * 將多個來源（檔案/資料夾）打包為 .tar.gz
             *
             * @param array  $sources    來源絕對路徑清單（檔案或資料夾）
             * @param string $targzPath  輸出 .tar.gz 檔案絕對路徑（已存在會覆蓋）
             * @param int    $level      gzip 壓縮等級 0~9（預設 6）
             * @return string            實際輸出的 .tar.gz 路徑
             */
            public static function tar_gz_create_paths(array $sources, string $targzPath, int $level = 6): string
            {
                if (empty($sources)) {
                    throw new \InvalidArgumentException('來源清單不得為空');
                }

                $targzPath = \trim($targzPath);
                if ($targzPath === '' || \str_ends_with($targzPath, '/') || \str_ends_with($targzPath, '\\')) {
                    throw new \InvalidArgumentException('targzPath 必須是檔案路徑，而非目錄');
                }
                $outDir = \dirname($targzPath);
                if (!@\is_dir($outDir) && !@\mkdir($outDir, 0775, true)) {
                    throw new \RuntimeException("建立目的資料夾失敗：{$outDir}");
                }
                if (!@\is_writable($outDir)) {
                    throw new \RuntimeException("目的資料夾不可寫：{$outDir}");
                }
                if (@\is_file($targzPath) && !@\unlink($targzPath)) {
                    throw new \RuntimeException("無法覆蓋既有檔案：{$targzPath}");
                }

                // 驗證來源、轉 realpath
                $items = [];
                foreach ($sources as $src) {
                    $src = \rtrim(\trim((string)$src), "/\\");
                    if ($src === '') throw new \InvalidArgumentException('來源路徑不得為空');
                    $real = @\realpath($src);
                    if ($real === false || (!@\is_file($real) && !@\is_dir($real))) {
                        throw new \InvalidArgumentException("來源不存在或不可讀：{$src}");
                    }
                    $items[] = ['real'=>$real, 'dir'=>\dirname($real), 'base'=>\basename($real)];
                }

                // 優先用系統 tar/gzip（效率最好）
                $tar = self::find_executable_(['tar']);
                if ($tar !== null) {
                    $lvl = \max(0, \min(9, $level));
                    // 以環境變數控制 gzip 等級與不寫入原檔名（-n）
                    $envPrefix = 'env GZIP=' . escapeshellarg('-n -' . $lvl);

                    $args = [];
                    $args[] = $envPrefix;
                    $args[] = escapeshellcmd($tar);
                    $args[] = '-czf';
                    $args[] = escapeshellarg($targzPath);

                    // 用多組 -C <dir> <name>，確保根層就是 basename（/tmp/aaa → 內部為 "aaa/..."）
                    foreach ($items as $it) {
                        $args[] = '-C';
                        $args[] = escapeshellarg($it['dir']);
                        $args[] = '--';
                        $args[] = escapeshellarg($it['base']);
                    }

                    $cmd = implode(' ', $args);
                    $exit = 0; $out = self::run_cmd_capture_($cmd, $exit);
                    if ($exit !== 0) {
                        throw new \RuntimeException("建立 .tar.gz 失敗（exit={$exit}）：{$out}");
                    }
                    return $targzPath;
                }

                // 退回：PharData（建立 .tar 再壓 .gz；大型檔案會較佔 I/O）
                if (!\extension_loaded('phar')) {
                    throw new \RuntimeException('系統無 tar 指令且未啟用 phar 擴充，無法建立 .tar.gz');
                }

                // 先建 .tar，再 compress 成 .tar.gz（PharData::compress 會產生同名 .gz）
                $tarPath = \preg_replace('/\.gz$/i', '', $targzPath);
                if (@\is_file($tarPath)) { @\unlink($tarPath); }

                try {
                    $tar = new \PharData($tarPath);
                } catch (\Throwable $e) {
                    throw new \RuntimeException("建立 tar 物件失敗：{$e->getMessage()}");
                }

                foreach ($items as $it) {
                    $real = $it['real'];
                    $base = $it['base'];
                    if (\is_dir($real)) {
                        // 建根目錄 entry
                        $tar->addEmptyDir($base . '/');
                        // 遞迴加入（以 base 為前綴）
                        $iter = new \RecursiveIteratorIterator(
                            new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS),
                            \RecursiveIteratorIterator::SELF_FIRST
                        );
                        $rootLen = \strlen($real) + 1;
                        foreach ($iter as $fi) {
                            /** @var \SplFileInfo $fi */
                            if ($fi->isLink()) continue;
                            $abs = $fi->getPathname();
                            $rel = \substr($abs, $rootLen);
                            $local = $base . '/' . \str_replace('\\', '/', $rel);
                            if ($fi->isDir()) $tar->addEmptyDir($local . '/');
                            else $tar->addFile($abs, $local);
                        }
                    } else {
                        $tar->addFile($real, $base);
                    }
                }

                try {
                    $tar->compress(\Phar::GZ); // 會產生 $tarPath . '.gz'
                } catch (\Throwable $e) {
                    @\unlink($tarPath);
                    throw new \RuntimeException("壓縮 .gz 失敗：{$e->getMessage()}");
                }
                // 移除中間 .tar
                @\unlink($tarPath);

                // PharData 生成的檔名應該就是 $targzPath；若不同，搬到指定路徑
                if (!@\is_file($targzPath)) {
                    $gen = $tarPath . '.gz';
                    if (@\is_file($gen)) {
                        if (!@\rename($gen, $targzPath)) {
                            throw new \RuntimeException("移動壓縮檔失敗：{$gen} → {$targzPath}");
                        }
                    }
                }
                if (!@\is_file($targzPath)) {
                    throw new \RuntimeException("未找到輸出檔：{$targzPath}");
                }
                return $targzPath;
            }


            // === 解壓 .tar.gz 到資料夾（zip-slip 防護；優先用 tar，無則退 PharData） ===
            /**
             * 解壓 .tar.gz 到指定資料夾
             *
             * @param string $targzPath 來源 .tar.gz 檔
             * @param string $destDir   目的資料夾（不存在會建立）
             * @return array            ['dest'=>string, 'entries'=>int]
             */
            public static function untar_gz_to_dir(string $targzPath, string $destDir): array
            {
                $targzPath = \trim($targzPath);
                $destDir   = \rtrim(\trim($destDir), "/\\");
                if ($targzPath === '' || !@\is_file($targzPath) || !@\is_readable($targzPath)) {
                    throw new \InvalidArgumentException("來源 .tar.gz 不存在或不可讀：{$targzPath}");
                }
                if ($destDir === '') {
                    throw new \InvalidArgumentException('目的資料夾不得為空');
                }
                if (!@\is_dir($destDir) && !@\mkdir($destDir, 0775, true)) {
                    throw new \RuntimeException("建立目的資料夾失敗：{$destDir}");
                }
                if (!@\is_writable($destDir)) {
                    throw new \RuntimeException("目的資料夾不可寫：{$destDir}");
                }

                $tar = self::find_executable_(['tar']);
                if ($tar !== null) {
                    // 先列清單做 zip-slip 防護
                    $listCmd = implode(' ', [
                        escapeshellcmd($tar), '-tzf', escapeshellarg($targzPath)
                    ]);
                    $exit1 = 0; $listOut = self::run_cmd_capture_($listCmd, $exit1);
                    if ($exit1 !== 0) {
                        throw new \RuntimeException("讀取壓縮清單失敗：{$listOut}");
                    }

                    $entries = 0;
                    $lines = preg_split("/\r\n|\n|\r/", (string)$listOut);
                    foreach ($lines as $name) {
                        $name = \trim((string)$name);
                        if ($name === '') continue;
                        // 禁止絕對路徑與 .. 逃逸
                        $name = \str_replace('\\', '/', $name);
                        if ($name[0] === '/' || \preg_match('#(^|/)\.\.(?:/|$)#', $name)) {
                            throw new \RuntimeException("壓縮內容含非法路徑：{$name}");
                        }
                        $entries++;
                    }

                    // 解壓：覆蓋、避免改變擁有者
                    $extractCmd = implode(' ', [
                        escapeshellcmd($tar),
                        '-xzf', escapeshellarg($targzPath),
                        '-C',   escapeshellarg($destDir),
                        '--overwrite',
                        '--no-same-owner'
                    ]);
                    $exit = 0; $out = self::run_cmd_capture_($extractCmd, $exit);
                    if ($exit !== 0) {
                        throw new \RuntimeException("解壓 .tar.gz 失敗（exit={$exit}）：{$out}");
                    }
                    return ['dest'=>$destDir, 'entries'=>$entries];
                }

                // 退回：PharData（需先解 .gz → .tar，再 extract；可能較吃 I/O）
                if (!\extension_loaded('phar')) {
                    throw new \RuntimeException('系統無 tar 指令且未啟用 phar 擴充，無法解壓 .tar.gz');
                }
                try {
                    $pdGz = new \PharData($targzPath);
                    $tarPath = \preg_replace('/\.gz$/i', '', $targzPath);
                    if (@\is_file($tarPath)) { @\unlink($tarPath); }
                    $pdGz->decompress(); // 產生 .tar
                    $pd = new \PharData($tarPath);
                } catch (\Throwable $e) {
                    throw new \RuntimeException("讀取/解壓 .gz 失敗：{$e->getMessage()}");
                }

                // （PharData 無法像 tar 那樣方便做 zip-slip 檢查；一般情況下檔名為相對路徑）
                // 直接解壓（覆蓋）
                try {
                    $pd->extractTo($destDir, null, true);
                } catch (\Throwable $e) {
                    @\unlink($tarPath);
                    throw new \RuntimeException("解壓 .tar 失敗：{$e->getMessage()}");
                }
                @\unlink($tarPath);

                // 粗估 entries：遍歷目錄
                $entries = 0;
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($destDir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::SELF_FIRST
                );
                foreach ($it as $fi) {
                    $entries++;
                }
                return ['dest'=>$destDir, 'entries'=>$entries];
            }




        }

        //安全性工具
        class secure
        {
            /*
                在RSA加密中 oaep如為true則會在加密時加隨機種子，使每次的加密都會是不同的結果，但在解密時也需啟動oaep功能

                在RSA加密中的 passphrase 適用於填寫密鑰的密碼，如沒有則填null

                $keyIsPath=true 表示使用檔案路徑

            */
            /** 產生 RSA 金鑰（預設 2048 bits） 使用passphrase可以使密鑰添加密碼 */
            public static function rsa_generate(int $bits = 2048, ?string $passphrase = null, int $cipher = OPENSSL_CIPHER_AES_256_CBC): array
            {
                if ($bits < 1024 || $bits > 16384) throw new \InvalidArgumentException('bits 需在 1024–16384');

                $res = \openssl_pkey_new([
                    'private_key_type' => \OPENSSL_KEYTYPE_RSA,
                    'private_key_bits' => $bits,
                ]);
                if ($res === false) throw new \RuntimeException('pkey_new 失敗');

                $args = [];
                if ($passphrase !== null && $passphrase !== '') {
                    $args = [
                        'encrypt_key'        => true,
                        'encrypt_key_cipher' => $cipher, // 例：OPENSSL_CIPHER_AES_256_CBC
                    ];
                }

                if (!\openssl_pkey_export($res, $privPem, $passphrase ?? '', $args)) {
                    throw new \RuntimeException('pkey_export 失敗');
                }
                $det = \openssl_pkey_get_details($res);
                if ($det === false || empty($det['key'])) throw new \RuntimeException('pkey_get_details 失敗');

                return ['public' => $det['key'], 'private' => $privPem];
            }

            //檢查pem的public key
            public static function isPemPublicKey(string $pem): bool
            {
                // 1. 基本格式檢查：必須有 BEGIN/END 標頭
                $pattern = '/-----BEGIN (?:PUBLIC KEY|RSA PUBLIC KEY)-----(.*?)-----END (?:PUBLIC KEY|RSA PUBLIC KEY)-----/s';
                if (!preg_match($pattern, $pem)) {
                    return false;
                }

                // 2. 用 OpenSSL 嘗試解析公鑰
                $pubKey = @openssl_pkey_get_public($pem);
                if ($pubKey === false) {
                    return false;
                }

                // 3. 釋放資源並回傳成功
                if (PHP_VERSION_ID < 80000 && is_resource($pubKey)) 
                {
                    openssl_free_key($pubKey); // 或 openssl_pkey_free($pubKey)
                }
                return true;
            }

            // 檢查 PEM 的 private key（可帶密碼；加密而未提供密碼會回 false）
            public static function isPemPrivateKey(string $pem, ?string $passphrase = null): bool
            {
                $pem = trim($pem);
                // BEGIN/END 必須匹配，同類型（用反向參照）
                if (!preg_match('/-----BEGIN ([A-Z ]+PRIVATE KEY)-----[\s\S]+?-----END \1-----/m', $pem)) {
                    return false;
                }
                $priv = @\openssl_pkey_get_private($pem, $passphrase ?? '');
                if ($priv === false) {
                    return false;
                }
                
                if (PHP_VERSION_ID < 80000 && is_resource($priv)) 
                {
                    openssl_free_key($priv); // 或 openssl_pkey_free($pubKey)
                }
                return true;
            }

            /** RSA 公鑰加密，回傳 Base64；$keyIsPath=true 表示 $publicKey 是檔案路徑 */
            public static function rsa_encrypt(string $publicKey, string $data, bool $keyIsPath = false, bool $oaep = true): string
            {
                $pubStr = self::readKey($publicKey, $keyIsPath);
                $pub = \openssl_pkey_get_public($pubStr);
                if ($pub === false) self::osslFail('pkey_get_public');

                $det = \openssl_pkey_get_details($pub);
                if ($det === false || empty($det['bits'])) self::osslFail('pkey_get_details');
                $keyBytes = intdiv((int)$det['bits'], 8);
                $padConst = $oaep ? \OPENSSL_PKCS1_OAEP_PADDING : \OPENSSL_PKCS1_PADDING;
                $maxPlain = $oaep ? ($keyBytes - 42) : ($keyBytes - 11);
                if ($maxPlain <= 0) throw new \RuntimeException('金鑰或 padding 異常');

                $out = '';
                for ($i = 0, $len = strlen($data); $i < $len; $i += $maxPlain) {
                    $chunk = substr($data, $i, $maxPlain);
                    if (!\openssl_public_encrypt($chunk, $enc, $pub, $padConst)) self::osslFail('public_encrypt');
                    $out .= $enc; // 每塊固定 keyBytes 長
                }
                return \base64_encode($out);
            }

            /** RSA 私鑰解密；$cipherB64 為 Base64，回傳明文 */
            public static function rsa_decrypt(string $privateKey, string $cipherB64, bool $keyIsPath = false, bool $oaep = true, ?string $passphrase = null): string
            {
                $privStr = self::readKey($privateKey, $keyIsPath);
                $priv = \openssl_pkey_get_private($privStr, $passphrase ?? '');
                if ($priv === false) self::osslFail('pkey_get_private');

                $det = \openssl_pkey_get_details($priv);
                if ($det === false || empty($det['bits'])) self::osslFail('pkey_get_details');
                $keyBytes = intdiv((int)$det['bits'], 8);
                $padConst = $oaep ? \OPENSSL_PKCS1_OAEP_PADDING : \OPENSSL_PKCS1_PADDING;

                $raw = \base64_decode($cipherB64, true);
                if ($raw === false) throw new \InvalidArgumentException('cipher 非合法 Base64');
                if ($raw === '' && $cipherB64 !== '') return ''; // 空明文情境

                if ($keyBytes <= 0 || (strlen($raw) % $keyBytes) !== 0) {
                    throw new \RuntimeException('密文長度與金鑰不符');
                }

                $out = '';
                for ($i = 0, $len = strlen($raw); $i < $len; $i += $keyBytes) {
                    $block = substr($raw, $i, $keyBytes);
                    if (!\openssl_private_decrypt($block, $dec, $priv, $padConst)) self::osslFail('private_decrypt');
                    $out .= $dec;
                }
                return $out;
            }

            /** 私鑰簽名，回傳 Base64 簽章 ， $algo: sha256|sha384|sha512|sha1 */
            public static function rsa_sign(string $privateKey, string $data, bool $keyIsPath = false, string $algo = 'sha512', ?string $passphrase = null): string
            {
                $privStr = self::readKey($privateKey, $keyIsPath);
                $priv = \openssl_pkey_get_private($privStr, $passphrase ?? '');
                if ($priv === false) self::osslFail('pkey_get_private');

                $algConst = self::sigAlgo($algo);
                if (!\openssl_sign($data, $sig, $priv, $algConst)) self::osslFail('sign');
                return \base64_encode($sig);
            }

            /** 公鑰驗簽，回傳 bool ， $algo: sha256|sha384|sha512|sha1*/
            public static function rsa_verify(string $publicKey, string $data, string $signatureB64, bool $keyIsPath = false, string $algo = 'sha512'): bool
            {
                $pubStr = self::readKey($publicKey, $keyIsPath);
                $pub = \openssl_pkey_get_public($pubStr);
                if ($pub === false) self::osslFail('pkey_get_public');

                $sig = \base64_decode($signatureB64, true);
                if ($sig === false) throw new \InvalidArgumentException('signature 非合法 Base64');

                $algConst = self::sigAlgo($algo);
                $r = \openssl_verify($data, $sig, $pub, $algConst);
                if ($r === 1) return true;
                if ($r === 0) return false;
                self::osslFail('verify');
            }

            //讀取RSA Key
            private static function readKey(string $keyOrPath, bool $isPath): string
            {
                $keyOrPath = trim($keyOrPath);
                if ($keyOrPath === '') throw new \InvalidArgumentException('金鑰不得為空');

                if ($isPath) {
                    if (!\is_file($keyOrPath) || !\is_readable($keyOrPath)) {
                        throw new \InvalidArgumentException("無法讀取金鑰檔案: {$keyOrPath}");
                    }
                    $s = \file_get_contents($keyOrPath);
                    if ($s === false) throw new \RuntimeException('讀取金鑰檔案失敗');
                    return $s;
                }
                return $keyOrPath;
            }

            //將字串演算法名映射到 OpenSSL 常數。未支援的值丟 InvalidArgumentException
            private static function sigAlgo(string $algo): int
            {
                return match (\strtolower($algo)) {
                    'sha256' => \OPENSSL_ALGO_SHA256,
                    'sha384' => \OPENSSL_ALGO_SHA384,
                    'sha512' => \OPENSSL_ALGO_SHA512,
                    'sha1'   => \OPENSSL_ALGO_SHA1,
                    default  => throw new \InvalidArgumentException('不支援的簽名雜湊演算法'),
                };
            }

            /** 丟出含 OpenSSL 最後錯誤字串的例外 */
            private static function osslFail(string $where): never
            {
                $msg = $where . ' 失敗';
                if ($e = \openssl_error_string()) $msg .= ': ' . $e;
                throw new \RuntimeException($msg);
            }



            /*
                AES 加密
                $plaintext 要被加密的明文
                $bundle 等待被解密的密文與資訊
                $$aad 額外驗證參數，不加密，但被認證。解密時須提供相同值；用於綁定情境（如使用者ID、協議版本）
            */
            /** 產生 AES 金鑰；bits=128/192/256；回傳 Base64（金鑰原始長度=16/24/32 bytes） */
            public static function aes_keygen(int $bits = 256): string
            {
                if (!in_array($bits, [128,192,256], true)) {
                    throw new \InvalidArgumentException('bits 只能是 128/192/256');
                }
                $key = \random_bytes(intdiv($bits, 8));
                return \base64_encode($key);
            }

            /** AES-GCM 加密；key 為 Base64；回傳 ['alg','iv','tag','ct'] 皆為 Base64 */
            public static function aes_encrypt(string $keyB64, string $plaintext, ?string $aad = null): array
            {
                $key = \base64_decode($keyB64, true);
                if ($key === false || !in_array(\strlen($key), [16,24,32], true)) {
                    throw new \InvalidArgumentException('金鑰 Base64 非法或長度錯誤');
                }
                $alg = match (\strlen($key)) {
                    16 => 'aes-128-gcm',
                    24 => 'aes-192-gcm',
                    32 => 'aes-256-gcm',
                };
                if (!\in_array($alg, \openssl_get_cipher_methods(), true)) {
                    throw new \RuntimeException("此環境不支援 {$alg}");
                }

                $iv  = \random_bytes(12);               // 推薦 12 bytes
                $tag = '';
                $ct  = \openssl_encrypt(
                    $plaintext, $alg, $key,
                    \OPENSSL_RAW_DATA, $iv, $tag,
                    $aad ?? '', 16                       // 128-bit 認證標籤
                );
                if ($ct === false || $tag === '') {
                    throw new \RuntimeException('AES-GCM 加密失敗');
                }

                return [
                    'alg' => $alg,
                    'iv'  => \base64_encode($iv),
                    'tag' => \base64_encode($tag),
                    'ct'  => \base64_encode($ct),
                ];
            }

            /** AES-GCM 解密；bundle 需包含 encrypt 回傳的 ['alg','iv','tag','ct'] */
            public static function aes_decrypt(string $keyB64, array $bundle, ?string $aad = null): string
            {
                foreach (['alg','iv','tag','ct'] as $k) {
                    if (!isset($bundle[$k]) || !is_string($bundle[$k])) {
                        throw new \InvalidArgumentException("bundle 缺少欄位: {$k}");
                    }
                }

                $key = \base64_decode($keyB64, true);
                $iv  = \base64_decode($bundle['iv'], true);
                $tag = \base64_decode($bundle['tag'], true);
                $ct  = \base64_decode($bundle['ct'], true);
                if ($key === false || $iv === false || $tag === false || $ct === false) {
                    throw new \InvalidArgumentException('bundle 或金鑰 Base64 解碼失敗');
                }
                if (!in_array(\strlen($key), [16,24,32], true)) {
                    throw new \InvalidArgumentException('金鑰長度錯誤');
                }
                if (\strlen($iv) !== 12 || \strlen($tag) < 12) {
                    throw new \InvalidArgumentException('IV 或 TAG 長度不合法');
                }

                $pt = \openssl_decrypt(
                    $ct, $bundle['alg'], $key,
                    \OPENSSL_RAW_DATA, $iv, $tag,
                    $aad ?? ''
                );
                if ($pt === false) {
                    throw new \RuntimeException('驗證失敗或解密錯誤');
                }
                return $pt;
            }

            /** 檔案加密（JSON bundle）寫到系統 tmp，回傳完整路徑 */
            //$prefix 產生暫存檔名的前綴，$tmpDir 暫存目錄需可寫入，$maxBytes來源檔大小上限（位元組）。用來防止吃光記憶體
            public static function aes_encrypt_file_to_tmp(string $keyB64, string $srcPath, ?string $aad = null, string $prefix = 'enc_', ?string $tmpDir = null, int $maxBytes = 200000000): string 
            {
                $srcPath = trim($srcPath);
                if ($srcPath === '' || !is_file($srcPath) || !is_readable($srcPath)) {
                    throw new \InvalidArgumentException("來源不可讀: {$srcPath}");
                }
                $size = \filesize($srcPath);
                if ($size === false || $size > $maxBytes) {
                    throw new \InvalidArgumentException('來源大小異常或超出上限');
                }
                $pt = \file_get_contents($srcPath);
                if ($pt === false) throw new \RuntimeException('讀取來源失敗');

                $bundle = self::aes_encrypt($keyB64, $pt, $aad); // 需已實作
                $json   = \json_encode($bundle, \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);

                $dir  = $tmpDir ? rtrim($tmpDir, "/\\") : \sys_get_temp_dir();
                if (!is_dir($dir) || !is_writable($dir)) {
                    throw new \InvalidArgumentException("tmp 目錄不可寫: {$dir}");
                }
                $path = self::make_tmp_path($dir, $prefix, 'json');
                if (\file_put_contents($path, $json, \LOCK_EX) === false) {
                    throw new \RuntimeException('寫入加密檔失敗');
                }
                return $path;
            }

            /** 加密檔（JSON bundle）→明文檔寫到 tmp，回傳完整路徑 */
            public static function aes_decrypt_file_to_tmp(string $keyB64, string $encBundleJsonPath, ?string $aad = null, string $prefix = 'dec_', ?string $tmpDir = null, int $maxBytes = 200000000): string 
            {
                $encBundleJsonPath = trim($encBundleJsonPath);
                if ($encBundleJsonPath === '' || !is_file($encBundleJsonPath) || !is_readable($encBundleJsonPath)) {
                    throw new \InvalidArgumentException("來源不可讀: {$encBundleJsonPath}");
                }
                $size = \filesize($encBundleJsonPath);
                if ($size === false || $size > $maxBytes) {
                    throw new \InvalidArgumentException('來源大小異常或超出上限');
                }
                $json = \file_get_contents($encBundleJsonPath);
                if ($json === false) throw new \RuntimeException('讀取來源失敗');

                $bundle = \json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
                if (!\is_array($bundle)) throw new \UnexpectedValueException('JSON 結構錯誤');

                $pt = self::aes_decrypt($keyB64, $bundle, $aad); // 需已實作

                $dir  = $tmpDir ? rtrim($tmpDir, "/\\") : \sys_get_temp_dir();
                if (!is_dir($dir) || !is_writable($dir)) {
                    throw new \InvalidArgumentException("tmp 目錄不可寫: {$dir}");
                }
                $path = self::make_tmp_path($dir, $prefix, 'bin');
                if (\file_put_contents($path, $pt, \LOCK_EX) === false) {
                    throw new \RuntimeException('寫入解密檔失敗');
                }
                return $path;
            }

            /** 把 tmp 檔移動到目的路徑；跨磁碟自動 copy+unlink；$overwrite=false 時目的檔不可存在 */
            // $tmpPath暫存檔完整路徑需存在且可讀，$destPath目的檔完整路徑，overwrite:bool目的檔存在時是否覆寫
            public static function move_from_tmp(string $tmpPath, string $destPath, bool $overwrite = false): void
            {
                $tmpPath  = trim($tmpPath);
                $destPath = trim($destPath);
                if ($tmpPath === '' || $destPath === '') {
                    throw new \InvalidArgumentException('路徑不得為空');
                }
                if (!\is_file($tmpPath) || !\is_readable($tmpPath)) {
                    throw new \InvalidArgumentException("來源不可讀: {$tmpPath}");
                }
                $destDir = \dirname($destPath);
                if (!\is_dir($destDir) || !\is_writable($destDir)) {
                    throw new \InvalidArgumentException("目的目錄不可寫: {$destDir}");
                }
                if (\file_exists($destPath) && !$overwrite) {
                    throw new \InvalidArgumentException("目的已存在: {$destPath}");
                }

                // 先嘗試 rename（同檔系統最快）
                if (@\rename($tmpPath, $destPath) === false) {
                    // 跨裝置：copy + unlink
                    if (\copy($tmpPath, $destPath) === false) {
                        throw new \RuntimeException('移動失敗（copy 失敗）');
                    }
                    if (!@\unlink($tmpPath)) {
                        // 清理失敗時，避免殘留兩份
                        @\unlink($destPath);
                        throw new \RuntimeException('移動失敗（刪除 tmp 檔失敗）');
                    }
                }
            }

            //在指定目錄產生不重複檔名
            private static function make_tmp_path(string $dir, string $prefix, string $ext): string
            {
                do {
                    $name = $prefix . \bin2hex(\random_bytes(8)) . ($ext ? ".{$ext}" : '');
                    $path = $dir . DIRECTORY_SEPARATOR . $name;
                } while (\file_exists($path));
                return $path;
            }


            /* password */
            //產生雜湊：優先 Argon2id，否則 bcrypt
            public static function hash_password(string $password, ?string $pepper = null, int $argonMemory = 131072, int $argonTime = 4, int $argonThreads = 2, int $bcryptCost = 12): string 
            {
                /*
                    password:string 要雜湊的明文。
                    pepper:?string 伺服器端祕密。若提供，先做 HMAC-SHA256 再雜湊。
                    argonMemory:int Argon2id 記憶體成本（KiB），預設 131072=128MiB。
                    argonTime:int Argon2id 時間成本，預設 4。
                    argonThreads:int Argon2id 執行緒數，預設 2。
                    bcryptCost:int bcrypt 成本，預設 12。
                    回傳：string（可存入 VARCHAR(255)）
                */
                $pwd = self::apply_pepper($password, $pepper);

                if (defined('PASSWORD_ARGON2ID')) {
                    return password_hash($pwd, PASSWORD_ARGON2ID, [
                        'memory_cost' => max(8192, $argonMemory),
                        'time_cost'   => max(1, $argonTime),
                        'threads'     => max(1, $argonThreads),
                    ]);
                }
                return password_hash($pwd, PASSWORD_BCRYPT, ['cost' => max(10, $bcryptCost)]);
            }

            /** 驗證密碼與雜湊是否相符 */
            public static function verify_password(string $password, string $hash, ?string $pepper = null): bool
            {
                /*
                    password:string 使用者輸入。
                    hash:string 先前存放的雜湊。
                    pepper:?string 與當初雜湊時相同的 pepper。
                */
                return password_verify(self::apply_pepper($password, $pepper), $hash);
            }

            /** 判斷是否需依當前參數重算雜湊（登入後可用來升級） */
            public static function needs_rehash(string $hash, int $argonMemory = 131072, int $argonTime = 4, int $argonThreads = 2, int $bcryptCost = 12): bool 
            {
                /*
                    hash:string 既有雜湊。
                    argonMemory:int 期望的 Argon2id 設定。
                    argonTime:int 同上。
                    argonThreads:int 同上。
                    bcryptCost:int 期望的 bcrypt 成本。
                    回傳：bool（true 代表應該重算）。
                */
                $info = password_get_info($hash);
                if (defined('PASSWORD_ARGON2ID')) {
                    $opts = ['memory_cost'=>$argonMemory,'time_cost'=>$argonTime,'threads'=>$argonThreads];
                    return $info['algo'] !== PASSWORD_ARGON2ID || password_needs_rehash($hash, PASSWORD_ARGON2ID, $opts);
                }
                $opts = ['cost'=>$bcryptCost];
                return $info['algo'] !== PASSWORD_BCRYPT || password_needs_rehash($hash, PASSWORD_BCRYPT, $opts);
            }

            //產生pepper key
            public static function generate_pepper(int $bytes = 32, string $format = 'base64'): string
            {
                if ($bytes < 16 || $bytes > 64) {
                    throw new \InvalidArgumentException('bytes 必須在 16–64');
                }
                $raw = \random_bytes($bytes);
                return $format === 'hex' ? \bin2hex($raw) : \base64_encode($raw);
            }

            //把 pepper 套用到明文，HMAC-SHA256 輸出二進位字串供後續雜湊
            private static function apply_pepper(string $password, ?string $pepper): string
            {
                if ($pepper === null || $pepper === '') return $password;
                return hash_hmac('sha256', $password, $pepper, true); // 回傳 binary
            }


            /** UUID v4（無連字號，固定 32 hex） */
            public static function uuid_v4_compact(): string
            {
                $b = random_bytes(16);
                $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); // version 4
                $b[8] = chr((ord($b[8]) & 0x3f) | 0x80); // variant 10xx
                return bin2hex($b); // 32字元
            }

            /*安全隨機字串（無連字號），可指定長度$length 預設32；$alphabet: 'hex' 或 'base62'*/
            public static function secure_id(int $length = 32, string $alphabet = 'base62'): string
            {
                if ($length < 1 || $length > 1024) {
                    throw new \InvalidArgumentException('length 範圍 1–1024');
                }

                if ($alphabet === 'hex') {
                    // 每個位元組 -> 2 個 hex；裁切到指定長度
                    $bytes = random_bytes(intdiv($length + 1, 2));
                    return substr(bin2hex($bytes), 0, $length);
                }

                if ($alphabet === 'base62') {
                    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
                    $n = strlen($chars); // 62
                    $out = '';
                    for ($i = 0; $i < $length; $i++) {
                        $idx = random_int(0, $n - 1);   // 無偏差
                        $out .= $chars[$idx];
                    }
                    return $out;
                }

                throw new \InvalidArgumentException('alphabet 僅支援 hex/base62');
            }

            //cloudflare 機器人驗證
            public static function cf_turnstile_check(string $priveate_key, string $need_check_token, ?string $ip = null): array
            {
                $secret = trim($priveate_key);
                $token  = trim($need_check_token);
                if ($secret === '' || $token === '') {
                    return ['status'=>false, 'msg'=>['error-codes'=>['missing-input']]];
                }

                $endpoint = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
                $postBody = http_build_query(
                    array_filter([
                        'secret'   => $secret,
                        'response' => $token,
                        'remoteip' => $ip,
                    ], fn($v) => $v !== null),
                    '', '&'
                );

                $raw = null; $err = null;

                if (function_exists('curl_init')) {
                    $ch = curl_init($endpoint);
                    curl_setopt_array($ch, [
                        CURLOPT_POST           => true,
                        CURLOPT_POSTFIELDS     => $postBody,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT        => 8,
                        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
                    ]);
                    $raw = curl_exec($ch);
                    if ($raw === false) $err = curl_error($ch);
                    curl_close($ch);
                } else {
                    $ctx = stream_context_create([
                        'http' => [
                            'method'  => 'POST',
                            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                            'content' => $postBody,
                            'timeout' => 8,
                        ]
                    ]);
                    $raw = @file_get_contents($endpoint, false, $ctx);
                    if ($raw === false) $err = 'http-error';
                }

                if ($raw === null || $raw === false) {
                    return ['status'=>false, 'msg'=>['error-codes'=>['transport-error', $err]]];
                }

                $data = json_decode($raw, true);
                if (!is_array($data)) {
                    return ['status'=>false, 'msg'=>['error-codes'=>['bad-json'], 'raw'=>$raw]];
                }

                // $data 範例：['success'=>true, 'challenge_ts'=>'...', 'hostname'=>'...', 'error-codes'=>[]]
                return ['status'=>!empty($data['success']), 'msg'=>$data];
            }

        }

        //資料庫
        class sql extends def
        {
            /*
                ====== 例外 ======
                @throws \InvalidArgumentException 當 $ip 非有效 IPv4/IPv6（或未開 allow 時給了 domain）

                ====== Exceptions ======
                @throws \InvalidArgumentException when $ip is not a valid IPv4/IPv6 (or domain not allowed)
            */

            private string $sql_ip = "", $sql_account = "", $sql_password = "", $sql_db_name = "";
            private int $sql_port = 3306;

            /** 連線物件 / The single persistent connection */
            private ?\mysqli $conn = null;

            /** 交易層級（0=未在交易；>0 表示巢狀深度）/ TX nesting level */
            private int $txLevel = 0;

            /** 是否持有 LOCK TABLES / whether tables are locked */
            private bool $tablesLocked = false;

            // ===== Domain/DNS 支援設定 =====
            private bool $allow_use_domain_in_ip = false;

            /** 若使用 domain，保留原始 host */
            private ?string $origin_domain = null;

            /** DNS 候選 IP 清單（只收 IPv4 A record） */
            private array $dns_candidates = [];

            /** 每次檢查 DNS 的間隔（秒） */
            private int $dns_check_interval_sec = 60;

            /** 上次 DNS 解析時間（epoch seconds） */
            private int $dns_last_check_ts = 0;

            /** DNS cache 檔案路徑（跨 request） */
            private ?string $dns_cache_file = null;

            /** 連線重試上限 */
            private int $connect_max_attempts = 5;

            //初始化 / Constructor
            function __construct(
                string $ip,
                string $account,
                string $password,
                string $db_name,
                bool $password_can_blank = false,
                int $port = 3306,

                // === 新增參數 ===
                bool $allow_use_domain_in_ip = false,
                int $dns_check_interval_sec = 60,
                int $connect_max_attempts = 5,
                ?string $dns_cache_dir = null
            ) {
                /*
                    $ip -> sql server ip 或 domain（需 allow_use_domain_in_ip=true）
                    $account -> sql account
                    $password -> sql password
                    $db_name -> database
                    $password_can_blank -> if sql password is blank than need set true
                    $port -> sql service port

                    $allow_use_domain_in_ip -> 是否允許 domain 作為 ip 參數
                    $dns_check_interval_sec -> DNS 固定檢查間隔（預設 60s）
                    $connect_max_attempts -> 多 IP/連線失敗時最大嘗試次數（預設 5）
                    $dns_cache_dir -> DNS 快取資料夾（預設 sys_get_temp_dir()/shtools_dns_cache）
                */

                $ip       = trim($ip);
                $account  = trim($account);
                $password = trim($password);
                $db_name  = trim($db_name);

                if ($ip === '' || $account === '' || $db_name === '') {
                    throw new \InvalidArgumentException('必填參數不得為空 / Required parameters must not be empty');
                }

                // 帳號長度檢查 / account format check
                if (!preg_match('/^[A-Za-z0-9_@.\-]{1,32}$/', $account)) {
                    throw new \InvalidArgumentException('SQL 帳號格式不合法或超長（<=32）/ Invalid SQL account format or too long (<=32)');
                }
                // DB 名稱長度檢查 / db name format check
                if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db_name)) {
                    throw new \InvalidArgumentException('DB 名稱格式不合法或超長（<=64）/ Invalid DB name format or too long (<=64)');
                }

                if (!$password_can_blank && $password === '') {
                    throw new \InvalidArgumentException('密碼不得為空 / Password must not be empty');
                }

                if ($port < 1 || $port > 65535) {
                    throw new \InvalidArgumentException("無效 Port: {$port} / Invalid Port: {$port}");
                }

                // 新增：domain 允許與 DNS 設定
                $this->allow_use_domain_in_ip = $allow_use_domain_in_ip;
                $this->dns_check_interval_sec = max(10, (int)$dns_check_interval_sec); // 避免太小造成 DNS 壓力
                $this->connect_max_attempts   = max(1, min(50, (int)$connect_max_attempts)); // 合理限制

                // cache dir
                $dir = $dns_cache_dir ? rtrim($dns_cache_dir, '/\\') : (sys_get_temp_dir() . '/shtools_dns_cache');
                if (!is_dir($dir)) {
                    @mkdir($dir, 0700, true);
                }

                $isIp = (\ShTools\def::is_ipv4($ip, true) || \ShTools\def::is_ipv6($ip, true));

                if (!$isIp) {
                    if (!$this->allow_use_domain_in_ip) {
                        throw new \InvalidArgumentException("無效 IP: {$ip} / Invalid IP: {$ip}");
                    }
                    if (!$this->is_hostname($ip)) {
                        throw new \InvalidArgumentException("無效 Hostname: {$ip} / Invalid Hostname: {$ip}");
                    }

                    $this->origin_domain = $ip;
                    $this->dns_cache_file = $dir . '/' . sha1($ip . ':' . $port) . '.json';

                    // 先從 cache 載入，並視需要做 DNS refresh
                    $this->load_dns_cache();
                    $this->ensure_dns_candidates(false); // 可能會 refresh & 保存
                } else {
                    // 仍維持純 IP 模式
                    $this->sql_ip = $ip;
                }

                $this->sql_account  = $account;
                $this->sql_password = $password;   // 若允許空密碼，上述檢查已放行 / may be blank if allowed
                $this->sql_db_name  = $db_name;
                $this->sql_port     = $port;
            }

            /** 析構：釋放資源 / Destructor: release resources */
            public function __destruct()
            {
                try {
                    if ($this->conn instanceof \mysqli) {
                        if ($this->tablesLocked) {
                            @\mysqli_query($this->conn, 'UNLOCK TABLES');
                        }
                        if ($this->txLevel > 0) {
                            @$this->conn->rollback();
                        }
                        @$this->conn->close();
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
            }

            // =========================
            // DNS / Domain helpers
            // =========================

            private function is_hostname(string $host): bool
            {
                $host = trim($host);
                if ($host === '' || strlen($host) > 253) return false;
                if (!preg_match('/^[A-Za-z0-9.-]+$/', $host)) return false;

                $labels = explode('.', $host);
                foreach ($labels as $lb) {
                    if ($lb === '' || strlen($lb) > 63) return false;
                    if ($lb[0] === '-' || $lb[strlen($lb)-1] === '-') return false;
                    if (!preg_match('/^[A-Za-z0-9-]+$/', $lb)) return false;
                }
                return true;
            }

            /** 從 DNS 取得 IPv4 候選（A record），並回傳排序後的 unique list */
            private function dns_query_candidates_ipv4(string $domain): array
            {
                // 1) 優先用 gethostbynamel：通常會跟 CNAME，且只回 IPv4
                $ips = @gethostbynamel($domain);
                if (is_array($ips) && !empty($ips)) {
                    $out = [];
                    foreach ($ips as $ip) {
                        $ip = (string)$ip;
                        if (\ShTools\def::is_ipv4($ip, true)) $out[] = $ip;
                    }
                    $out = array_values(array_unique($out));
                    sort($out, SORT_STRING);
                    if (!empty($out)) return $out;
                }

                // 2) fallback：dns_get_record(DNS_A)
                $records = @dns_get_record($domain, DNS_A);
                $ips = [];
                if (is_array($records)) {
                    foreach ($records as $r) {
                        if (!empty($r['ip']) && \ShTools\def::is_ipv4((string)$r['ip'], true)) {
                            $ips[] = (string)$r['ip'];
                        }
                    }
                }
                $ips = array_values(array_unique($ips));
                sort($ips, SORT_STRING);
                if (!empty($ips)) return $ips;

                // 3) 再 fallback：dns_get_record(DNS_CNAME) → 追一次目標的 A
                $cn = @dns_get_record($domain, DNS_CNAME);
                if (is_array($cn) && !empty($cn[0]['target'])) {
                    $target = (string)$cn[0]['target'];
                    $target = rtrim($target, '.');

                    $records2 = @dns_get_record($target, DNS_A);
                    $ips2 = [];
                    if (is_array($records2)) {
                        foreach ($records2 as $r) {
                            if (!empty($r['ip']) && \ShTools\def::is_ipv4((string)$r['ip'], true)) {
                                $ips2[] = (string)$r['ip'];
                            }
                        }
                    }
                    $ips2 = array_values(array_unique($ips2));
                    sort($ips2, SORT_STRING);
                    if (!empty($ips2)) return $ips2;
                }

                return [];
            }


            /** 載入 DNS cache（跨 request），只做「讀取」，不做 refresh */
            private function load_dns_cache(): void
            {
                if (!$this->dns_cache_file || !is_file($this->dns_cache_file)) return;

                $raw = @file_get_contents($this->dns_cache_file);
                if ($raw === false || $raw === '') return;

                $j = json_decode($raw, true);
                if (!is_array($j)) return;

                $ts = isset($j['ts']) ? (int)$j['ts'] : 0;
                $c  = isset($j['candidates']) && is_array($j['candidates']) ? $j['candidates'] : [];
                $cur = isset($j['current']) ? (string)$j['current'] : '';

                $cands = [];
                foreach ($c as $ip) {
                    $ip = (string)$ip;
                    if (\ShTools\def::is_ipv4($ip, true)) $cands[] = $ip;
                }
                $cands = array_values(array_unique($cands));
                sort($cands, SORT_STRING);

                $this->dns_last_check_ts = $ts > 0 ? $ts : 0;
                $this->dns_candidates    = $cands;

                // current 若合法就先用（後面 ensure 會確認是否仍在 candidates）
                if (\ShTools\def::is_ipv4($cur, true)) {
                    $this->sql_ip = $cur;
                }
            }

            /** 儲存 DNS cache（跨 request） */
            private function save_dns_cache(): void
            {
                if (!$this->dns_cache_file) return;

                $payload = [
                    'ts'         => $this->dns_last_check_ts,
                    'current'    => $this->sql_ip,
                    'candidates' => array_values($this->dns_candidates),
                ];

                // 使用檔案鎖避免多 worker 同時寫
                $fh = @fopen($this->dns_cache_file, 'c+');
                if (!$fh) return;

                @flock($fh, LOCK_EX);
                ftruncate($fh, 0);
                rewind($fh);
                fwrite($fh, json_encode($payload, JSON_UNESCAPED_SLASHES));
                fflush($fh);
                @flock($fh, LOCK_UN);
                @fclose($fh);
            }

            /**
             * 確保 dns_candidates 是最新（每 60s refresh 一次）
             * 規則：
             * - 若目前 sql_ip 仍在新 candidates 中 -> 유지（不換）
             * - 若目前 sql_ip 不在 -> 換成 candidates[0]
             */
            private function ensure_dns_candidates(bool $force): void
            {
                if (!$this->origin_domain) return;

                $now = time();
                if (!$force && $this->dns_last_check_ts > 0) {
                    if (($now - $this->dns_last_check_ts) < $this->dns_check_interval_sec) {
                        // interval 未到：但仍要保證 current 合法（例如 cache 有 current 但 candidates 空）
                        if ($this->sql_ip !== '' && !empty($this->dns_candidates)) {
                            if (in_array($this->sql_ip, $this->dns_candidates, true)) return;
                        }
                        // 若 candidates 空或 current 不在，仍需要 refresh
                    }
                }

                $cands = $this->dns_query_candidates_ipv4($this->origin_domain);
                if (empty($cands)) {
                    throw new \InvalidArgumentException("DNS 解析失敗（無 A record）：{$this->origin_domain}");
                }

                $current = $this->sql_ip;
                if ($current === '' || !\ShTools\def::is_ipv4($current, true) || !in_array($current, $cands, true)) {
                    // current 不存在於新集合 -> 重新挑選
                    $current = $cands[0];
                }

                $this->dns_candidates    = $cands;
                $this->sql_ip            = $current;
                $this->dns_last_check_ts = $now;
                $this->save_dns_cache();
            }

            /** 連線嘗試順序：current 先，其餘 candidates 後 */
            private function build_connect_attempt_list(): array
            {
                // 非 domain 模式：就只用 sql_ip
                if (!$this->origin_domain) {
                    return [$this->sql_ip];
                }

                // domain 模式：可能需要 refresh
                $this->ensure_dns_candidates(false);

                $list = [];
                $cur = $this->sql_ip;
                if (\ShTools\def::is_ipv4($cur, true) && in_array($cur, $this->dns_candidates, true)) {
                    $list[] = $cur;
                }
                foreach ($this->dns_candidates as $ip) {
                    if ($ip !== $cur) $list[] = $ip;
                }
                return $list;
            }

            // =========================
            // Connection
            // =========================

            /**
             * 建立或取得單一連線
             * Get or create the single mysqli connection
             */
            private function getConn(): \mysqli
            {
                if ($this->check_connect_status()) {
                    return $this->conn;
                }

                // 若是 domain 模式，每次建立連線前都跑一次「可能 refresh DNS」
                $attemptHosts = $this->build_connect_attempt_list();

                $lastErr = '';
                $tried = [];
                $attempt = 0;

                foreach ($attemptHosts as $hostIp) {
                    $attempt++;
                    if ($attempt > $this->connect_max_attempts) break;

                    $tried[] = $hostIp;

                    $mysqli = \mysqli_init();
                    if (!$mysqli) {
                        throw new \RuntimeException('mysqli_init 失敗 / mysqli_init failed');
                    }

                    \mysqli_options($mysqli, \MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);

                    // 抑制 warning，改用錯誤字串回報
                    $ok = @\mysqli_real_connect(
                        $mysqli,
                        $hostIp,
                        $this->sql_account,
                        $this->sql_password,
                        $this->sql_db_name,
                        $this->sql_port
                    );

                    if (!$ok) {
                        $lastErr = \mysqli_connect_error();
                        @\mysqli_close($mysqli);
                        continue; // 換下一個 IP
                    }

                    if (!\mysqli_set_charset($mysqli, 'utf8mb4')) {
                        $lastErr = \mysqli_error($mysqli);
                        @\mysqli_close($mysqli);
                        continue; // 換下一個 IP
                    }

                    // 成功：更新 current ip 並寫入 cache
                    $this->sql_ip = $hostIp;
                    $this->conn = $mysqli;

                    if ($this->origin_domain) {
                        // 成功後寫回 current，並更新 ts（代表此時 DNS 狀態是可用的）
                        $this->dns_last_check_ts = time();
                        // candidates 不改（仍以 ensure_dns_candidates 的結果為準）
                        $this->save_dns_cache();
                    }

                    return $this->conn;
                }

                $hostInfo = $this->origin_domain ? ($this->origin_domain . ' -> ' . implode(', ', $attemptHosts)) : $this->sql_ip;
                $triedStr = implode(', ', $tried);
                throw new \RuntimeException(
                    '連線錯誤: ' . ($lastErr ?: 'unknown') .
                    " / Host={$hostInfo} / Tried={$triedStr}"
                );
            }

            /**
             * 檢查是否已連線（且可 ping）
             * Check whether connection is alive (ping ok)
             * @return bool
             */
            private function check_connect_status(): bool
            {
                return ($this->conn instanceof \mysqli) && @$this->conn->ping();
            }

            /**
             * 執行 SQL
             * - 防注入：預備語句 + 參數綁定（自動推斷型別 i/d/s；bool 視為 i）
             * - SELECT：回傳 array<array<string,mixed>>
             * - INSERT/UPDATE/DELETE：回傳 bool（執行是否成功）
             * - 失敗會丟出 \RuntimeException，error code 置於 Exception code（如 1062 duplicate）
             */
            public function execute_sql(string $sql, array $params = [], ?string $types = null): array|bool
            {
                $mysqli = $this->getConn(); // ensure single live connection

                $stmt = \mysqli_prepare($mysqli, $sql);
                if ($stmt === false) {
                    throw new \RuntimeException('Prepare 失敗: ' . \mysqli_error($mysqli));
                }

                if ($params) {
                    if ($types !== null && strlen($types) !== count($params)) {
                        \mysqli_stmt_close($stmt);
                        throw new \RuntimeException('types 長度與參數數量不符 / types length mismatches params count');
                    }

                    if ($types === null) {
                        $types = '';
                        foreach ($params as $k => $v) {
                            if (is_bool($v) || is_int($v)) { $types .= 'i'; $params[$k] = (int)$v; }
                            elseif (is_float($v))         { $types .= 'd'; }
                            else                          { $types .= 's'; }
                        }
                    }
                    \mysqli_stmt_bind_param($stmt, $types, ...$params);
                }

                if (!\mysqli_stmt_execute($stmt)) {
                    $errno = \mysqli_stmt_errno($stmt) ?: \mysqli_errno($mysqli);
                    $err   = \mysqli_stmt_error($stmt) ?: \mysqli_error($mysqli);
                    \mysqli_stmt_close($stmt);
                    throw new \RuntimeException('Execute 失敗: ' . $err, $errno);
                }

                $result = \mysqli_stmt_get_result($stmt);

                if ($result instanceof \mysqli_result) {
                    $fields = $result->fetch_fields();
                    $rows   = [];
                    while ($row = $result->fetch_assoc()) {
                        foreach ($fields as $f) {
                            $name = $f->name;
                            $val  = $row[$name];
                            if ($val === null) continue;

                            if ($f->type === \MYSQLI_TYPE_TINY && $f->length == 1) {
                                $row[$name] = (bool)(int)$val;
                                continue;
                            }
                            if ($f->type === \MYSQLI_TYPE_BIT && $f->length == 1) {
                                $row[$name] = is_string($val) ? (bool)ord($val) : (bool)$val;
                            }
                        }
                        $rows[] = $row;
                    }
                    $result->free();
                    \mysqli_stmt_close($stmt);
                    return $rows;
                }

                \mysqli_stmt_close($stmt);
                return true;
            }

            // —— 交易控制 / Transaction control ——

            public function begin(): void
            {
                if ($this->tablesLocked) {
                    throw new \LogicException('已鎖表時不可開始交易 / Cannot BEGIN while tables are locked');
                }
                $mysqli = $this->getConn();
                if ($this->txLevel === 0) {
                    if (!$mysqli->begin_transaction()) {
                        throw new \RuntimeException('BEGIN 失敗 / BEGIN failed: ' . $mysqli->error);
                    }
                } else {
                    $sp = 'sp_' . $this->txLevel;
                    if (!$mysqli->query("SAVEPOINT {$sp}")) {
                        throw new \RuntimeException('SAVEPOINT 失敗 / SAVEPOINT failed: ' . $mysqli->error);
                    }
                }
                $this->txLevel++;
            }

            public function commit(): void
            {
                if ($this->txLevel <= 0) {
                    throw new \LogicException('不在交易中 / Not in transaction');
                }
                $mysqli = $this->getConn();
                $this->txLevel--;
                if ($this->txLevel === 0) {
                    if (!$mysqli->commit()) {
                        throw new \RuntimeException('COMMIT 失敗 / COMMIT failed: ' . $mysqli->error);
                    }
                } else {
                    $sp = 'sp_' . $this->txLevel;
                    if (!$mysqli->query("RELEASE SAVEPOINT {$sp}")) {
                        throw new \RuntimeException('RELEASE SAVEPOINT 失敗 / RELEASE SAVEPOINT failed: ' . $mysqli->error);
                    }
                }
            }

            public function rollback(): void
            {
                if ($this->txLevel <= 0) {
                    throw new \LogicException('不在交易中 / Not in transaction');
                }
                $mysqli = $this->getConn();
                $this->txLevel--;
                if ($this->txLevel === 0) {
                    if (!$mysqli->rollback()) {
                        throw new \RuntimeException('ROLLBACK 失敗 / ROLLBACK failed: ' . $mysqli->error);
                    }
                } else {
                    $sp = 'sp_' . $this->txLevel;
                    if (!$mysqli->query("ROLLBACK TO SAVEPOINT {$sp}")) {
                        throw new \RuntimeException('ROLLBACK TO SAVEPOINT 失敗 / ROLLBACK TO SAVEPOINT failed: ' . $mysqli->error);
                    }
                }
            }

            public function in_transaction(callable $fn): mixed
            {
                $this->begin();
                try {
                    $ret = $fn($this);
                    $this->commit();
                    return $ret;
                } catch (\Throwable $e) {
                    try { $this->rollback(); } catch (\Throwable $ignored) {}
                    throw $e;
                }
            }

            // —— 表鎖 / Table locks ——

            public function lock_tables(array $map): void
            {
                if ($this->txLevel > 0) {
                    throw new \LogicException('交易期間不可鎖表 / Cannot LOCK TABLES during a transaction');
                }
                if ($this->tablesLocked) {
                    throw new \LogicException('已鎖表，請先解鎖 / Tables already locked; call unlock_tables() first');
                }
                if (empty($map)) {
                    throw new \InvalidArgumentException('鎖表清單不得為空 / Lock map cannot be empty');
                }

                $parts = [];
                foreach ($map as $tbl => $mode) {
                    $mode = strtoupper(trim((string)$mode));
                    if (!in_array($mode, ['READ','WRITE'], true)) {
                        throw new \InvalidArgumentException("不支援的鎖模式: {$mode} / Unsupported lock mode");
                    }
                    $parts[] = $this->quoteTableName($tbl) . ' ' . $mode;
                }

                $sql = 'LOCK TABLES ' . implode(', ', $parts);
                $mysqli = $this->getConn();
                if (!$mysqli->query($sql)) {
                    throw new \RuntimeException('LOCK TABLES 失敗 / LOCK TABLES failed: ' . $mysqli->error);
                }
                $this->tablesLocked = true;
            }

            public function unlock_tables(): void
            {
                $mysqli = $this->getConn();
                if (!$mysqli->query('UNLOCK TABLES')) {
                    throw new \RuntimeException('UNLOCK TABLES 失敗 / UNLOCK TABLES failed: ' . $mysqli->error);
                }
                $this->tablesLocked = false;
            }

            private function quoteTableName(string $name): string
            {
                $name = trim($name);
                if ($name === '') {
                    throw new \InvalidArgumentException('表名不得為空 / Table name cannot be empty');
                }
                if (!preg_match('/^[A-Za-z0-9_]+(\.[A-Za-z0-9_]+)?$/', $name)) {
                    throw new \InvalidArgumentException("表名不合法 / Invalid table name: {$name}");
                }
                if (str_contains($name, '.')) {
                    [$db, $tbl] = explode('.', $name, 2);
                    return '`' . $db . '`.`' . $tbl . '`';
                }
                return '`' . $name . '`';
            }

            // —— 便捷查詢 ——

            private function getShareLockSuffix(\mysqli $mysqli): string
            {
                $ver = (string)$mysqli->server_info;
                if (stripos($ver, 'mariadb') !== false) {
                    return ' LOCK IN SHARE MODE';
                }
                $num = preg_replace('~[^0-9.].*$~', '', $ver);
                if ($num !== '' && version_compare($num, '8.0.0', '>=')) {
                    return ' FOR SHARE';
                }
                return ' LOCK IN SHARE MODE';
            }

            public function select(string $sql, array $params = [], ?string $types = null, string $lock = ''): array
            {
                $trim = ltrim($sql);
                if (stripos($trim, 'select ') !== 0) {
                    throw new \InvalidArgumentException('select() 僅允許 SELECT 語句 / SELECT only');
                }

                $clean = rtrim($sql, " \t\n\r\0\x0B;");

                if ($lock !== '') {
                    if ($this->txLevel <= 0) {
                        throw new \LogicException('鎖定查詢必須在交易中 / Locked SELECT must be in a transaction');
                    }

                    $alreadyLocked =
                        preg_match('~\bFOR\s+UPDATE\b~i', $clean) ||
                        preg_match('~\bLOCK\s+IN\s+SHARE\s+MODE\b~i', $clean) ||
                        preg_match('~\bFOR\s+SHARE\b~i', $clean);

                    if (!$alreadyLocked) {
                        $mode = strtolower($lock);
                        switch ($mode) {
                            case 'update':
                            case 'for_update':
                                $clean .= ' FOR UPDATE';
                                break;

                            case 'share':
                            case 'for_share':
                            case 'in_share_mode':
                            case 'lock_share':
                                $clean .= $this->getShareLockSuffix($this->getConn());
                                break;

                            default:
                                break;
                        }
                    }
                }

                $res = $this->execute_sql($clean, $params, $types);
                return is_array($res) ? $res : [];
            }

            public function selectForUpdate(string $sql, array $params = [], ?string $types = null): array
            {
                return $this->select($sql, $params, $types, 'update');
            }

            public function selectShared(string $sql, array $params = [], ?string $types = null): array
            {
                return $this->select($sql, $params, $types, 'share');
            }

            // ===== 你的原有輔助 =====

            public function get_db_tables_name(): array
            {
                $sql_req = "SELECT TABLE_NAME
                            FROM information_schema.TABLES
                            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
                            ORDER BY TABLE_NAME";
                $sql_res = $this->execute_sql($sql_req);
                $sql_res = array_values(array_column($sql_res, 'TABLE_NAME'));
                return $sql_res;
            }

            public function get_tables_index_name(string $tables_name): array
            {
                $tables_name = trim($tables_name);
                if ($tables_name === '') {
                    throw new \InvalidArgumentException('表名不得為空 / Table name cannot be empty');
                }

                $all = $this->get_db_tables_name();
                if (!in_array($tables_name, $all, true)) {
                    throw new \InvalidArgumentException("表不存在：{$tables_name} / Table does not exist: {$tables_name}");
                }

                $sql = "SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, NUMERIC_PRECISION,
                            NUMERIC_SCALE, COLUMN_TYPE, IS_NULLABLE
                        FROM information_schema.COLUMNS
                        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                        ORDER BY ORDINAL_POSITION";
                $rows = $this->execute_sql($sql, [$tables_name], 's');

                $numericTypes = ['tinyint','smallint','mediumint','int','bigint','decimal','numeric','float','double'];

                $out = [];
                foreach ($rows as $r) {
                    $name    = $r['COLUMN_NAME'];
                    $dtype   = strtolower($r['DATA_TYPE']);
                    $charLen = $r['CHARACTER_MAXIMUM_LENGTH'];
                    $numPrec = $r['NUMERIC_PRECISION'];

                    $length = null;
                    if ($charLen !== null) {
                        $length = (int)$charLen;
                    } elseif ($numPrec !== null) {
                        $length = (int)$numPrec;
                    }

                    $isNumeric = in_array($dtype, $numericTypes, true);
                    $unsigned  = $isNumeric ? str_contains($r['COLUMN_TYPE'], 'unsigned') : null;
                    $zerofill  = $isNumeric ? str_contains($r['COLUMN_TYPE'], 'zerofill') : null;

                    $out[$name] = [
                        'data_type'           => $dtype,
                        'length'              => $length,
                        'No_negative_numbers' => $unsigned,
                        'no_null'             => ($r['IS_NULLABLE'] === 'NO'),
                        'write_zero'          => $zerofill,
                    ];
                }
                return $out;
            }

            public function get_enum_list(string $table, string $column): array
            {
                $table  = trim($table);
                $column = trim($column);
                if ($table === '' || $column === '') {
                    throw new \InvalidArgumentException('表名/欄位名不得為空 / Table/column cannot be empty');
                }

                $all = $this->get_db_tables_name();
                if (!in_array($table, $all, true)) {
                    throw new \InvalidArgumentException("表不存在：{$table} / Table does not exist: {$table}");
                }

                $sql  = "SELECT DATA_TYPE, COLUMN_TYPE
                        FROM information_schema.COLUMNS
                        WHERE TABLE_SCHEMA = DATABASE()
                        AND TABLE_NAME = ?
                        AND COLUMN_NAME = ?
                        LIMIT 1";
                $row = $this->execute_sql($sql, [$table, $column], 'ss');
                if (!$row || !isset($row[0])) {
                    throw new \InvalidArgumentException("欄位不存在：{$table}.{$column} / Column does not exist: {$table}.{$column}");
                }
                $dataType  = strtolower($row[0]['DATA_TYPE']);
                $columnTyp = (string)$row[0]['COLUMN_TYPE'];

                if ($dataType !== 'enum') {
                    throw new \UnexpectedValueException("欄位非 ENUM：{$table}.{$column} / Not an ENUM column: {$table}.{$column}");
                }

                $open = strpos($columnTyp, '(');
                $close = strrpos($columnTyp, ')');
                if ($open === false || $close === false || $close <= $open) {
                    throw new \RuntimeException("無法解析 ENUM 定義：{$columnTyp} / Cannot parse ENUM: {$columnTyp}");
                }
                $payload = substr($columnTyp, $open + 1, $close - $open - 1);

                $vals = [];
                $i = 0; $n = strlen($payload);
                while ($i < $n) {
                    while ($i < $n && ($payload[$i] === ',' || $payload[$i] === ' ')) { $i++; }
                    if ($i >= $n) break;
                    if ($payload[$i] !== "'") { break; }
                    $i++;
                    $buf = '';
                    while ($i < $n) {
                        $ch = $payload[$i];
                        if ($ch === "'") {
                            if ($i+1 < $n && $payload[$i+1] === "'") {
                                $buf .= "'"; $i += 2; continue;
                            }
                            $i++; break;
                        }
                        $buf .= $ch; $i++;
                    }
                    $vals[] = $buf;
                    while ($i < $n && $payload[$i] !== ',' && $payload[$i] !== "'") { $i++; }
                }

                return $vals;
            }

            public function get_last_insert_id(): int
            {
                $mysqli = $this->getConn();
                return (int)$mysqli->insert_id;
            }
        }


        //log輸出
        class log extends http
        {
            /* ===== config（皆 private，透過 setting() 設定） ===== */
            private static string $baseDir = __DIR__ . '/log';
            private static string $filePrefix = 'log_';
            private static int    $maxBytes = 0;     // 0=不限
            private static int    $maxFiles = 0;     // 0=不限（不刪舊檔）
            private static string $tz = 'UTC';       // server time 顯示用
            private static bool   $pretty = true;    // 美化輸出
            private static bool   $ready  = false;

            private function __construct() {} // 禁止實例化

            /*
            設定或調整參數（可部分提供）
            keys: dir, maxBytes, maxFiles, timezone, prefix, pretty
            */
            public static function setting(array $opt): void
            {
                /*
                    log::setting([
                            'dir'      => __DIR__ . '/logs',
                            'maxBytes' => 20_000_000,     // 20MB
                            'maxFiles' => 5,              // 每日最多 5 份
                            'timezone' => 'Asia/Taipei',  // server 時間欄位
                            'prefix'   => 'log_',         // 預設即可
                            'pretty'   => true            // 美化 JSON
                        ]);
                */
                if (isset($opt['dir'])) {
                    $dir = rtrim((string)$opt['dir'], "/\\");
                    if ($dir === '') throw new \InvalidArgumentException('dir 不得為空');
                    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                        throw new \RuntimeException("建立目錄失敗: {$dir}");
                    }
                    if (!is_writable($dir)) throw new \InvalidArgumentException("dir 不可寫: {$dir}");
                    self::$baseDir = $dir;
                }
                if (isset($opt['maxBytes'])) {
                    $v = (int)$opt['maxBytes'];
                    if ($v < 0) throw new \InvalidArgumentException('maxBytes 必須 >= 0');
                    self::$maxBytes = $v;
                }
                if (isset($opt['maxFiles'])) {
                    $v = (int)$opt['maxFiles'];
                    if ($v < 0) throw new \InvalidArgumentException('maxFiles 必須 >= 0');
                    self::$maxFiles = $v;
                }
                if (isset($opt['timezone'])) {
                    $tz = (string)$opt['timezone'];
                    new \DateTimeZone($tz); // 驗證
                    self::$tz = $tz;
                }
                if (isset($opt['prefix'])) {
                    $p = trim((string)$opt['prefix']);
                    if ($p === '' || preg_match('/[\/\\\\\0]/', $p)) {
                        throw new \InvalidArgumentException('prefix 非法');
                    }
                    self::$filePrefix = $p;
                }
                if (isset($opt['pretty'])) {
                    self::$pretty = (bool)$opt['pretty'];
                }
                self::$ready = true;
            }

            /* 查詢目前設定（唯讀） */
            public static function get_config(): array
            {
                return [
                    'dir'      => self::$baseDir,
                    'prefix'   => self::$filePrefix,
                    'maxBytes' => self::$maxBytes,
                    'maxFiles' => self::$maxFiles,
                    'timezone' => self::$tz,
                    'pretty'   => self::$pretty,
                ];
            }

            /* 
            寫入一筆 log
            @param string $msg  內容
            @param string $type 類別（可空字串）
            */
            public static function write(string $msg, string $type = ''): void
            {
                if (!self::$ready) {
                    self::setting([]); // 用預設值並確保目錄存在
                }

                [$utcStrMs, $srvStr] = self::nowStrings();
                $http = parent::get_http_info();

                // scheme（考慮代理）
                $scheme = 'http';
                if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') $scheme = 'https';
                if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];

                $host = $http['host'] ?? 'unknown';
                $uri  = $http['request_uri'] ?? '/';
                $fullUrl = $host !== 'unknown' ? "{$scheme}://{$host}{$uri}" : $uri;

                $entry = [
                    'time' => [
                        'UTC'    => $utcStrMs,       // YYYY-MM-DD HH:MM:SS.mmm
                        'server' => $srvStr,         // YYYY-MM-DD HH:MM:SS
                    ],
                    'http_info' => [
                        'ip'         => $http['real_remote_addr'] ?? ($http['remote_addr'] ?? 'unknown'),
                        'user_agent' => $http['user_agent'] ?? 'unknown',
                        'scheme'     => $scheme,
                        'session_id' => \session_id() ?: '',
                        'url'        => $fullUrl,
                        'method'     => $http['request_method'] ?? parent::method(),
                    ],
                    'msg'  => $msg,
                    'type' => $type,
                ];

                $flags = \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_INVALID_UTF8_SUBSTITUTE;
                if (self::$pretty) $flags |= \JSON_PRETTY_PRINT;
                $json = \json_encode($entry, $flags);
                if ($json === false) {
                    // fallback，避免丟失
                    $json = '{"time":{"UTC":"' . $utcStrMs . '","server":"' . $srvStr . '"},"msg":"[JSON_ENCODE_FAIL]"}';
                }
                $json .= PHP_EOL; // 分隔每筆

                $target = self::pickActiveFile();              // 依日期與大小決定寫入檔
                self::rotateCapIfNeeded($target);             // 控制當日檔案數
                self::append($target, $json);                 // 寫入
            }

            /*  寫入一筆資料使用臨時setting */
            public static function write_with(array $opt, string $msg, string $type = ''):void
            {
                /*
                    以臨時設定寫一筆 log，結束後還原原設定
                    @param array  $opt  同 setting() 可用鍵：dir,maxBytes,maxFiles,timezone,prefix,pretty
                    @param string $msg
                    @param string $type
                */
                $old = self::get_config();
                self::setting($opt);
                try 
                {
                    self :: write($msg, $type);
                } 
                finally 
                { 
                    self::setting($old); 
                }
            }

            /* ===== 私有：時間字串 ===== */
            private static function nowStrings(): array
            {
                $utc = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
                $srv = new \DateTimeImmutable('now', new \DateTimeZone(self::$tz));

                // 毫秒（u=微秒）
                $ms = (int) floor(((int)$utc->format('u')) / 1000);
                $utcStrMs = $utc->format('Y-m-d H:i:s') . sprintf('.%03d', $ms);
                $srvStr   = $srv->format('Y-m-d H:i:s');
                return [$utcStrMs, $srvStr];
            }

            /* ===== 私有：決定當前寫入檔 ===== */
            private static function pickActiveFile(): string
            {
                $dir = self::$baseDir;
                // 確保目錄存在
                if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                    throw new \RuntimeException("建立目錄失敗: {$dir}");
                }

                $date = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d'); // 依需求以「當日 UTC」分檔
                $pattern = $dir . DIRECTORY_SEPARATOR . self::$filePrefix . $date . '_*.log';
                $files = \glob($pattern) ?: [];

                // 找當日最大 N
                $maxN = -1;
                foreach ($files as $f) {
                    if (preg_match('/_(\d+)\.log$/', $f, $m)) {
                        $n = (int)$m[1];
                        if ($n > $maxN) $maxN = $n;
                    }
                }
                $n = max(0, $maxN);
                $path = $dir . DIRECTORY_SEPARATOR . self::$filePrefix . $date . '_' . $n . '.log';

                // 若沒有任何檔，從 0 開始
                if ($maxN === -1) return $path;

                // 檢查大小規則
                if (self::$maxBytes > 0 && is_file($path)) {
                    $size = @filesize($path) ?: 0;
                    if ($size >= self::$maxBytes) {
                        $n++;
                        $path = $dir . DIRECTORY_SEPARATOR . self::$filePrefix . $date . '_' . $n . '.log';
                    }
                }
                return $path;
            }

            /* ===== 私有：控制當日檔案上限 ===== */
            private static function rotateCapIfNeeded(string $target): void
            {
                if (self::$maxFiles === 0) return;

                $dir  = dirname($target);
                $base = basename($target);
                if (!preg_match('/^(.+?)_(\d+)\.log$/', $base, $m)) return;
                $prefixWithDate = $m[1]; // log_YYYY-MM-DD
                $list = \glob($dir . DIRECTORY_SEPARATOR . $prefixWithDate . '_*.log') ?: [];

                // 依 N 排序
                usort($list, function($a, $b) {
                    preg_match('/_(\d+)\.log$/', $a, $ma);
                    preg_match('/_(\d+)\.log$/', $b, $mb);
                    return ((int)$ma[1]) <=> ((int)$mb[1]);
                });

                // 刪掉最舊的，直到剩下 <= maxFiles-1（因為當前要寫入的檔可能是新檔）
                while (count($list) > self::$maxFiles) {
                    $old = array_shift($list);
                    @unlink($old);
                }
            }

            /* ===== 私有：追加寫入（含鎖） ===== */
            private static function append(string $file, string $data): void
            {
                $fh = @fopen($file, 'ab');
                if ($fh === false) {
                    @error_log("[log] open fail: {$file}");
                    return;
                }
                // 鎖 + 寫入
                if (@flock($fh, LOCK_EX)) {
                    @fwrite($fh, $data);
                    @flock($fh, LOCK_UN);
                }
                @fclose($fh);
            }
        }

        //discord web hook tools
        class discord
        {
            private string $discord_webhook;

            public function __construct(string $discord_webHook)
            {
                $u = trim($discord_webHook);
                // 基本格式檢查（Discord 官方/舊網域）
                $ok = (bool)preg_match(
                    '#^https://(discord(?:app)?\.com)/api/webhooks/\d+/[A-Za-z0-9_\-\.]+$#',
                    $u
                );
                if (!$ok) {
                    throw new \InvalidArgumentException('Webhook URL 非法');
                }
                $this->discord_webhook = $u;
            }

            /**
             * 純文字訊息
             * @param string $user_name        顯示名稱（可空字串代表不覆寫）
             * @param string $message          內容，>2000 會截斷
             * @param string $head_sticker_url 大頭貼 URL（可空字串）
             */
            public function send_message(string $user_name, string $message, string $head_sticker_url = ''): array
            {
                $username = trim($user_name);
                if ($username !== '' && mb_strlen($username) > 80) {
                    $username = mb_substr($username, 0, 80);
                }

                $content = trim($message);
                if ($content === '') {
                    throw new \InvalidArgumentException('message 不得為空');
                }
                if (mb_strlen($content) > 2000) {
                    $content = mb_substr($content, 0, 2000);
                }

                $payload = [
                    'content'           => $content,
                    'allowed_mentions'  => ['parse' => []], // 避免意外 @everyone
                ];
                if ($username !== '')     { $payload['username']   = $username; }
                if ($head_sticker_url !== '') { $payload['avatar_url'] = $head_sticker_url; }

                return $this->post_json($payload);
            }

            /**
             * 送出嵌入式訊息
             * @param array|string $embedJsonOrArray  單一 embed（物件）或 embeds 陣列。
             *                                        若傳字串，必須是 JSON（單一 embed 或 embeds 陣列皆可）。
             * @param string|null  $user_name         可選：覆寫顯示名稱
             * @param string|null  $head_sticker_url  可選：覆寫頭像 URL
             * @param string|null  $content           可選：同時附上文字
             */
            public function send_object(array|string $embedJsonOrArray, ?string $user_name = null, ?string $head_sticker_url = null, ?string $content = null): array
            {
                // 正規化為 embeds 陣列
                if (is_string($embedJsonOrArray)) {
                    $decoded = json_decode($embedJsonOrArray, true);
                    if ($decoded === null) {
                        throw new \InvalidArgumentException('embed JSON 解析失敗');
                    }
                    $embedArr = $decoded;
                } else {
                    $embedArr = $embedJsonOrArray;
                }

                // 若是單一 embed 物件，包成陣列
                $embeds = array_is_list($embedArr) ? $embedArr : [$embedArr];

                // 簡易長度防呆（Discord 一則最多 10 個 embeds）
                if (count($embeds) === 0) {
                    throw new \InvalidArgumentException('embeds 不得為空');
                }
                if (count($embeds) > 10) {
                    throw new \InvalidArgumentException('embeds 最多 10 個');
                }

                $payload = [
                    'embeds'            => $embeds,
                    'allowed_mentions'  => ['parse' => []],
                ];
                if ($content !== null) {
                    $c = trim($content);
                    if ($c !== '') {
                        $payload['content'] = mb_strlen($c) > 2000 ? mb_substr($c, 0, 2000) : $c;
                    }
                }
                if ($user_name !== null) {
                    $u = trim($user_name);
                    if ($u !== '') $payload['username'] = mb_substr($u, 0, 80);
                }
                if ($head_sticker_url !== null && $head_sticker_url !== '') {
                    $payload['avatar_url'] = $head_sticker_url;
                }

                return $this->post_json($payload);
            }

            /**
             * 建立單一 Embed 的 JSON（全部參數可為 null；回傳字串 JSON）
             * - $color：0xRRGGBB（十進位整數），例：0x00FF00 = 65280
             * - $timestamp：ISO8601（例：date('c')），null 則不帶
             * - $fields：每個元素為 ['name'=>string,'value'=>string,'inline'=>bool]，可空陣列
             */
            public function build_embed_json(
                ?string $title            = null,
                ?string $description      = null,
                ?string $url              = null,
                ?int    $color            = null,
                ?string $timestamp        = null,
                ?string $author_name      = null,
                ?string $author_url       = null,
                ?string $author_icon_url  = null,
                ?string $footer_text      = null,
                ?string $footer_icon_url  = null,
                ?string $image_url        = null,
                ?string $thumbnail_url    = null,
                ?array  $fields           = null
            ): string {
                $embed = [];

                if ($title !== null)       { $embed['title'] = mb_substr($title, 0, 256); }
                if ($description !== null) { $embed['description'] = mb_substr($description, 0, 4096); }
                if ($url !== null)         { $embed['url'] = $url; }
                if ($color !== null)       { $embed['color'] = max(0, min(0xFFFFFF, $color)); }
                if ($timestamp !== null)   { $embed['timestamp'] = $timestamp; }

                // author
                $author = [];
                if ($author_name !== null)     { $author['name'] = mb_substr($author_name, 0, 256); }
                if ($author_url !== null)      { $author['url']  = $author_url; }
                if ($author_icon_url !== null) { $author['icon_url'] = $author_icon_url; }
                if ($author) { $embed['author'] = $author; }

                // footer
                $footer = [];
                if ($footer_text !== null)      { $footer['text'] = mb_substr($footer_text, 0, 2048); }
                if ($footer_icon_url !== null)  { $footer['icon_url'] = $footer_icon_url; }
                if ($footer) { $embed['footer'] = $footer; }

                if ($image_url !== null)     { $embed['image']     = ['url' => $image_url]; }
                if ($thumbnail_url !== null) { $embed['thumbnail'] = ['url' => $thumbnail_url]; }

                // fields
                if (is_array($fields) && !empty($fields)) {
                    $out = [];
                    foreach ($fields as $f) {
                        if (!is_array($f)) continue;
                        $name  = isset($f['name'])  ? (string)$f['name']  : '';
                        $value = isset($f['value']) ? (string)$f['value'] : '';
                        $inline= isset($f['inline'])? (bool)$f['inline']  : false;
                        if ($name === '' || $value === '') continue;
                        $out[] = [
                            'name'   => mb_substr($name, 0, 256),
                            'value'  => mb_substr($value, 0, 1024),
                            'inline' => $inline
                        ];
                        if (count($out) >= 25) break; // Discord 上限 25
                    }
                    if ($out) $embed['fields'] = $out;
                }

                return json_encode($embed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            // --------------------------
            // HTTP
            // --------------------------
            private function post_json(array $payload): array
            {
                $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($body === false) {
                    throw new \RuntimeException('JSON 編碼失敗');
                }

                // 使用 cURL
                if (function_exists('curl_init')) {
                    $ch = curl_init($this->discord_webhook);
                    curl_setopt_array($ch, [
                        CURLOPT_POST           => true,
                        CURLOPT_HTTPHEADER     => [
                            'Content-Type: application/json',
                            'Accept: application/json',
                            'User-Agent: ShTools/discord-webhook'
                        ],
                        CURLOPT_POSTFIELDS     => $body,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_HEADER         => true,
                        CURLOPT_TIMEOUT        => 30,
                    ]);
                    $resp = curl_exec($ch);
                    if ($resp === false) {
                        $err = curl_error($ch);
                        curl_close($ch);
                        throw new \RuntimeException('cURL 失敗: ' . $err);
                    }
                    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $hSize  = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                    $rawHdr = substr($resp, 0, $hSize);
                    $rawBody= substr($resp, $hSize);
                    curl_close($ch);

                    // 429 限流，尊重 Retry-After（秒或毫秒），重試一次
                    if ($status === 429) {
                        $retry = $this->parse_retry_after($rawHdr);
                        if ($retry > 0) usleep((int)round($retry * 1_000_000));
                        // 再送一次
                        return $this->post_json($payload);
                    }

                    if ($status !== 204 && ($status < 200 || $status >= 300)) {
                        throw new \RuntimeException("HTTP {$status}: " . ($rawBody ?: ''));
                    }
                    return ['status' => $status, 'body' => $rawBody ?: ''];
                }

                // 後備：stream
                $ctx = stream_context_create([
                    'http' => [
                        'method'  => 'POST',
                        'header'  => "Content-Type: application/json\r\nUser-Agent: ShTools/discord-webhook\r\n",
                        'content' => $body,
                        'ignore_errors' => true,
                        'timeout' => 30,
                    ]
                ]);
                $resp = @file_get_contents($this->discord_webhook, false, $ctx);
                $meta = $http_response_header ?? [];
                $code = 0;
                foreach ($meta as $l) {
                    if (preg_match('#^HTTP/\S+\s+(\d+)#', $l, $m)) { $code = (int)$m[1]; break; }
                }
                if ($code === 429) {
                    $retry = $this->parse_retry_after(implode("\r\n", $meta));
                    if ($retry > 0) usleep((int)round($retry * 1_000_000));
                    return $this->post_json($payload);
                }
                if ($code !== 204 && ($code < 200 || $code >= 300)) {
                    throw new \RuntimeException("HTTP {$code}: " . (string)$resp);
                }
                return ['status' => $code, 'body' => (string)$resp];
            }

            private function parse_retry_after(string $rawHeaders): float
            {
                $retry = 0.0;
                foreach (preg_split("/\r?\n/", $rawHeaders) as $line) {
                    if (stripos($line, 'Retry-After:') === 0) {
                        $v = trim(substr($line, strlen('Retry-After:')));
                        // 可能是秒或毫秒
                        if (is_numeric($v)) {
                            $n = (float)$v;
                            // Discord 常回毫秒（文件亦有秒版），>1000 視為毫秒
                            $retry = ($n > 1000) ? $n / 1000.0 : $n;
                        }
                    } elseif (stripos($line, 'X-RateLimit-Reset-After:') === 0) {
                        $v = trim(substr($line, strlen('X-RateLimit-Reset-After:')));
                        if (is_numeric($v)) $retry = max($retry, (float)$v);
                    }
                }
                return $retry;
            }
        }

        /**
         * zoho_mail - SMTP(寄信)/IMAP(收信) 一體的 Zoho Mail 封裝
         * 需求：PHP 8+、啟用 php-imap 擴充、可用的 PHPMailer（建議 composer 安裝）
         *
         * 使用方式（範例）：
         * $zm = new zoho_mail([
         *   'smtp_user' => 'your@zohomail.com',
         *   'smtp_pass' => '***',
         *   'from_name' => 'your@zohomail.com'
         * ]);
         * $zm->send_mail(['a@ex.com','b@ex.com'], ['c@ex.com'], ['d@ex.com'], null,
         *                '主旨', '<b>哈囉</b> 😄', ['/path/a.txt','/path/b.pdf'], '---\n公司頁尾', true);
         */
        class zoho_mail
        {
            // SMTP
            private string $smtp_host;
            private int    $smtp_port;
            private string $smtp_secure; // 'tls' 或 'ssl'
            private bool   $smtp_auth;
            private string $smtp_user;
            private string $smtp_pass;
            private ?string $from_name;

            // IMAP
            private string $imap_host;
            private int    $imap_port;
            private string $imap_enc;    // 'ssl' | 'tls'（IMAP 多半 ssl/993）
            private string $imap_mailbox; // 'INBOX'
            private string $imap_user;
            private string $imap_pass;

            // 附件總大小限制（Zoho 個人/免費 20MB；此為郵件總大小，MIME base64 會放大，故本地檢查使用安全係數）
            private int    $max_email_size_bytes;   // 20 * 1024 * 1024
            private float  $mime_overhead_ratio;    // base64 膨脹約 1.33，這裡用 1.37 略保守

            // 可選的 PHPMailer autoload 路徑（若你未用 composer、或未在全域 autoload，可設定）
            private ?string $phpmailer_autoload;

            public function __construct(array $opts = [])
            {
                // 預設（依 Zoho 官方文件）——個人/免費用戶
                $this->smtp_host = $opts['smtp_host'] ?? 'smtp.zoho.com';
                $this->smtp_port = (int)($opts['smtp_port'] ?? 587); // TLS
                $this->smtp_secure = $opts['smtp_secure'] ?? 'tls';  // 'tls' or 'ssl'
                $this->smtp_auth = true;
                $this->smtp_user = $opts['smtp_user'] ?? '';
                $this->smtp_pass = $opts['smtp_pass'] ?? '';
                $this->from_name = $opts['from_name'] ?? null;

                $this->imap_host = $opts['imap_host'] ?? 'imap.zoho.com';
                $this->imap_port = (int)($opts['imap_port'] ?? 993);
                $this->imap_enc  = $opts['imap_enc']  ?? 'ssl';
                $this->imap_mailbox = $opts['imap_mailbox'] ?? 'INBOX';
                $this->imap_user = $opts['imap_user'] ?? ($this->smtp_user ?? '');
                $this->imap_pass = $opts['imap_pass'] ?? ($this->smtp_pass ?? '');

                // 20MB（含附件的郵件總大小）；本地檢查用 20MB / 1.37 ≈ 14.6MB 的附件總和較保險
                $this->max_email_size_bytes = (int)($opts['max_email_size_bytes'] ?? (20 * 1024 * 1024));
                $this->mime_overhead_ratio  = (float)($opts['mime_overhead_ratio'] ?? 1.37);

                $this->phpmailer_autoload = $opts['phpmailer_autoload'] ?? null;

                // 檢查 PHPMailer 可用
                if (!class_exists(PHPMailer::class)) {
                    if ($this->phpmailer_autoload && is_file($this->phpmailer_autoload)) {
                        require_once $this->phpmailer_autoload;
                    }
                    if (!class_exists(PHPMailer::class)) {
                        throw new \RuntimeException('PHPMailer 未載入，請以 composer 安裝或提供 autoload 路徑');
                    }
                }
                // 檢查 IMAP 擴充
                if (!function_exists('imap_open')) {
                    // 只有寄信也能用，但你要收/刪/查就必須安裝 php-imap
                    // 可不直接拋出，延遲到需要 IMAP 的時候再檢查
                }
            }

            /* ======================== 對外 API ======================== */

            /**
             * 寄送郵件（多收件者、CC、BCC；可 HTML、頁尾、回執、附件）
             *
             * @param array|string      $to         多人支援（陣列/逗號字串）
             * @param array|string|null $cc
             * @param array|string|null $bcc
             * @param string|null       $replyTo
             * @param string|null       $subject    主旨（主旨與內文至少一個要有值）
             * @param string|null       $htmlBody   內文（支援 HTML/UTF-8/emoji）
             * @param array|null        $attachments 檔案路徑陣列
             * @param string|null       $footerHtml 頁尾（會自動加到內文最後；可為 null）
             * @param bool              $requestReadReceipt 是否要求回執（預設 false）
             * @return array [status=>bool, msg=>string, message_id=>?string, to=>array, cc=>array, bcc=>array]
             */
            public function send_mail(
                array|string $to,
                array|string|null $cc,
                array|string|null $bcc,
                ?string $replyTo,
                ?string $subject,
                ?string $htmlBody,
                ?array $attachments = null,
                ?string $footerHtml = null,
                bool $requestReadReceipt = false
            ): array {
                // 驗證收件人
                $toList  = $this->normalizeEmails($to);
                $ccList  = $this->normalizeEmails($cc);
                $bccList = $this->normalizeEmails($bcc);
                if (!$toList && !$ccList && !$bccList) {
                    return ['status'=>false, 'msg'=>'至少要有一個收件人（To/CC/BCC）'];
                }

                // 主旨/內文至少一個有值
                if (!$subject && !$htmlBody) {
                    return ['status'=>false, 'msg'=>'主旨與內文不可同時為空'];
                }

                // 附件檢查（總和：以 base64 膨脹係數估算，防止超過 Zoho 限制）
                $attachInfo = $this->checkAttachments($attachments ?? []);
                if (!$attachInfo['ok']) {
                    return ['status'=>false, 'msg'=>$attachInfo['msg']];
                }

                try {
                    $mail = $this->makeMailer();

                    $mail->setFrom($this->smtp_user, $this->from_name ?: $this->smtp_user);
                    foreach ($toList as $e)  { $mail->addAddress($e); }
                    foreach ($ccList as $e)  { $mail->addCC($e); }
                    foreach ($bccList as $e) { $mail->addBCC($e); }
                    if ($replyTo && $this->isEmail($replyTo)) {
                        $mail->addReplyTo($replyTo);
                    }

                    // 回執要求（MDN）
                    if ($requestReadReceipt) {
                        $mail->addCustomHeader('Disposition-Notification-To', $this->smtp_user);
                        $mail->addCustomHeader('Return-Receipt-To', $this->smtp_user);
                        $mail->addCustomHeader('X-Confirm-Reading-To', $this->smtp_user);
                    }

                    $mail->Subject = $subject ?? '';
                    $mail->isHTML(true);
                    $mail->CharSet = 'UTF-8';
                    $mail->Encoding = 'base64';

                    $body = $htmlBody ?? '';
                    if ($footerHtml) {
                        $body .= $this->wrapFooter($footerHtml);
                    }
                    $mail->Body    = $body;
                    $mail->AltBody = strip_tags($htmlBody ?? '');

                    foreach ($attachments ?? [] as $p) {
                        if (is_string($p) && is_file($p)) {
                            $mail->addAttachment($p);
                        }
                    }

                    $ok = $mail->send();
                    return [
                        'status'      => $ok,
                        'msg'         => $ok ? 'sent' : 'send() returned false',
                        'message_id'  => $mail->getLastMessageID(),
                        'to'          => $toList,
                        'cc'          => $ccList,
                        'bcc'         => $bccList,
                    ];
                } catch (PHPMailerException $e) {
                    return ['status'=>false, 'msg'=>'PHPMailer: '.$e->getMessage()];
                } catch (\Throwable $e) {
                    return ['status'=>false, 'msg'=>'Error: '.$e->getMessage()];
                }
            }

            /**
             * 回覆郵件（以 IMAP UID 指定原始郵件）
             *
             * @param int               $uid
             * @param array|string      $to
             * @param array|string|null $cc
             * @param array|string|null $bcc
             * @param string            $htmlBody
             * @param string|null       $footerHtml
             * @param bool              $requestReadReceipt
             * @return array
             */
            public function reply_mail(
                int $uid,
                array|string $to,
                array|string|null $cc,
                array|string|null $bcc,
                string $htmlBody,
                ?string $footerHtml = null,
                bool $requestReadReceipt = false
            ): array {
                $orig = $this->get_mail_info($uid);
                if (!$orig['status']) {
                    return $orig; // 帶回錯誤
                }

                $origId  = $orig['data']['message_id'] ?? null;
                $origRef = $orig['data']['references'] ?? null;
                $origSub = $orig['data']['subject'] ?? '';
                $subject = $this->makeReplySubject($origSub);

                $toList  = $this->normalizeEmails($to);
                $ccList  = $this->normalizeEmails($cc);
                $bccList = $this->normalizeEmails($bcc);
                if (!$toList && !$ccList && !$bccList) {
                    return ['status'=>false, 'msg'=>'至少要有一個收件人（To/CC/BCC）'];
                }

                // 建信並注入 In-Reply-To / References
                try {
                    $mail = $this->makeMailer();
                    $mail->setFrom($this->smtp_user, $this->from_name ?: $this->smtp_user);
                    foreach ($toList as $e)  { $mail->addAddress($e); }
                    foreach ($ccList as $e)  { $mail->addCC($e); }
                    foreach ($bccList as $e) { $mail->addBCC($e); }

                    if ($requestReadReceipt) {
                        $mail->addCustomHeader('Disposition-Notification-To', $this->smtp_user);
                        $mail->addCustomHeader('Return-Receipt-To', $this->smtp_user);
                        $mail->addCustomHeader('X-Confirm-Reading-To', $this->smtp_user);
                    }
                    if ($origId) {
                        $mail->addCustomHeader('In-Reply-To', $origId);
                        $refs = trim(($origRef ? $origRef.' ' : '').$origId);
                        $mail->addCustomHeader('References', $refs);
                    }

                    $mail->Subject = $subject;
                    $mail->isHTML(true);
                    $mail->CharSet = 'UTF-8';
                    $mail->Encoding = 'base64';

                    $body = $htmlBody;
                    if ($footerHtml) {
                        $body .= $this->wrapFooter($footerHtml);
                    }
                    $mail->Body    = $body;
                    $mail->AltBody = strip_tags($htmlBody);

                    $ok = $mail->send();
                    return [
                        'status'      => $ok,
                        'msg'         => $ok ? 'sent' : 'send() returned false',
                        'message_id'  => $mail->getLastMessageID(),
                        'to'          => $toList,
                        'cc'          => $ccList,
                        'bcc'         => $bccList,
                        'in_reply_to' => $origId,
                    ];
                } catch (PHPMailerException $e) {
                    return ['status'=>false, 'msg'=>'PHPMailer: '.$e->getMessage()];
                } catch (\Throwable $e) {
                    return ['status'=>false, 'msg'=>'Error: '.$e->getMessage()];
                }
            }

            /**
             * 取得單封郵件資訊（以 IMAP UID）
             * 回傳：message_id/subject/from/to/date/size/flags/references/raw_header
             */
            public function get_mail_info(int $uid): array
            {
                $imap = $this->imapConnect();
                if (!$imap) return ['status'=>false, 'msg'=>'IMAP 連線失敗'];

                try {
                    $ov = imap_fetch_overview($imap, (string)$uid, FT_UID);
                    if (!$ov || !isset($ov[0])) {
                        return ['status'=>false, 'msg'=>'找不到郵件'];
                    }
                    $o = $ov[0];
                    $hdr = imap_fetchheader($imap, $uid, FT_UID) ?: '';
                    $parsed = $this->parseHeader($hdr);

                    $data = [
                        'uid'         => $uid,
                        'message_id'  => $parsed['message_id'] ?? null,
                        'references'  => $parsed['references'] ?? null,
                        'subject'     => $o->subject ?? null,
                        'from'        => $o->from ?? null,
                        'to'          => $o->to ?? null,
                        'date'        => $o->date ?? null,
                        'size'        => $o->size ?? null,
                        'seen'        => (isset($o->seen) && $o->seen) ? true : false,
                        'flagged'     => (isset($o->flagged) && $o->flagged) ? true : false,
                        'answered'    => (isset($o->answered) && $o->answered) ? true : false,
                        'deleted'     => (isset($o->deleted) && $o->deleted) ? true : false,
                        'draft'       => (isset($o->draft) && $o->draft) ? true : false,
                        'raw_header'  => $hdr,
                    ];
                    return ['status'=>true, 'data'=>$data];
                } finally {
                    imap_close($imap);
                }
            }

            /**
             * 取得 INBOX 全部郵件概覽（可能很多；你可自行改成支援搜尋/分頁）
             * 回傳每筆含：uid/message_id/subject/from/to/date/size/seen
             */
            public function get_all_mail(): array
            {
                $imap = $this->imapConnect();
                if (!$imap) return ['status'=>false, 'msg'=>'IMAP 連線失敗'];

                try {
                    $ids = imap_search($imap, 'ALL', SE_UID) ?: [];
                    $list = [];
                    foreach ($ids as $uid) {
                        $ov = imap_fetch_overview($imap, (string)$uid, FT_UID);
                        if (!$ov || !isset($ov[0])) continue;
                        $o = $ov[0];
                        $hdr = imap_fetchheader($imap, $uid, FT_UID) ?: '';
                        $parsed = $this->parseHeader($hdr);
                        $list[] = [
                            'uid'        => (int)$uid,
                            'message_id' => $parsed['message_id'] ?? null,
                            'subject'    => $o->subject ?? null,
                            'from'       => $o->from ?? null,
                            'to'         => $o->to ?? null,
                            'date'       => $o->date ?? null,
                            'size'       => $o->size ?? null,
                            'seen'       => (isset($o->seen) && $o->seen) ? true : false,
                        ];
                    }
                    return ['status'=>true, 'data'=>$list];
                } finally {
                    imap_close($imap);
                }
            }

            /** 刪除郵件（以 IMAP UID） */
            public function del_mail(int $uid): array
            {
                $imap = $this->imapConnect();
                if (!$imap) return ['status'=>false, 'msg'=>'IMAP 連線失敗'];

                try {
                    if (!imap_delete($imap, (string)$uid, FT_UID)) {
                        return ['status'=>false, 'msg'=>'刪除標記失敗'];
                    }
                    if (!imap_expunge($imap)) {
                        return ['status'=>false, 'msg'=>'EXPUNGE 失敗'];
                    }
                    return ['status'=>true, 'msg'=>'deleted'];
                } finally {
                    imap_close($imap);
                }
            }

            /* ======================== 內部工具 ======================== */

            private function makeMailer(): PHPMailer
            {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = $this->smtp_host;
                $mail->Port       = $this->smtp_port;
                $mail->SMTPAuth   = $this->smtp_auth;
                $mail->Username   = $this->smtp_user;
                $mail->Password   = $this->smtp_pass;

                if (strtolower($this->smtp_secure) === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // 465
                } else {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // 587
                }

                return $mail;
            }

            private function imapConnect()
            {
                if (!function_exists('imap_open')) {
                    throw new \RuntimeException('未安裝 php-imap 擴充，無法使用 IMAP 功能');
                }
                $enc = strtolower($this->imap_enc) === 'ssl' ? '/ssl' : '/tls';
                $mailbox = sprintf('{%s:%d%s}%s', $this->imap_host, $this->imap_port, $enc, $this->imap_mailbox);
                $imap = @imap_open($mailbox, $this->imap_user, $this->imap_pass, 0, 1, []);
                return $imap ?: false;
            }

            /** 主旨若未以 "Re:" 開頭則補上 */
            private function makeReplySubject(string $sub): string
            {
                $s = trim($sub);
                if (preg_match('/^(re|re:)\s*/i', $s)) return $s;
                return 'Re: '.$s;
            }

            /** 包裝頁尾 HTML（簡單樣式） */
            private function wrapFooter(string $footerHtml): string
            {
                $css = 'margin-top:16px;padding-top:12px;border-top:1px solid #e5e7eb;color:#6b7280;font-size:12px;line-height:1.5;';
                return '<div style="'.$css.'">'.$footerHtml.'</div>';
            }

            /** 檢查附件總大小（以 base64 膨脹率估算，避免超 20MB 郵件上限） */
            private function checkAttachments(array $paths): array
            {
                $sum = 0;
                foreach ($paths as $p) {
                    if (!is_string($p) || !is_file($p)) {
                        return ['ok'=>false, 'msg'=>"附件不存在: {$p}"];
                    }
                    $size = filesize($p);
                    if ($size === false) return ['ok'=>false, 'msg'=>"無法取得附件大小: {$p}"];
                    $sum += $size;
                }
                // MIME base64 約 +33%，再留些緩衝
                $estimatedMimeSize = (int)ceil($sum * $this->mime_overhead_ratio);
                if ($estimatedMimeSize > $this->max_email_size_bytes) {
                    $mb = round($this->max_email_size_bytes / 1024 / 1024, 2);
                    return ['ok'=>false, 'msg'=>"附件總大小估計將超過郵件上限（約 {$mb} MB，含編碼膨脹）"];
                }
                return ['ok'=>true, 'msg'=>'ok', 'bytes'=>$sum, 'mime_bytes'=>$estimatedMimeSize];
            }

            /** 允許傳入：陣列 / 逗號或分號分隔字串；過濾出合法 email */
            private function normalizeEmails(array|string|null $in): array
            {
                $arr = [];
                if (is_string($in)) {
                    // 允許逗號/分號/空白
                    $parts = preg_split('/[;, \t\r\n]+/', $in, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $arr = array_map('trim', $parts);
                } elseif (is_array($in)) {
                    $arr = array_map(fn($v)=>is_string($v)?trim($v):'', $in);
                } else {
                    return [];
                }
                $out = [];
                foreach ($arr as $e) {
                    if ($this->isEmail($e)) $out[] = $e;
                }
                return array_values(array_unique($out));
            }

            private function isEmail(string $e): bool
            {
                return (bool)filter_var($e, FILTER_VALIDATE_EMAIL);
            }

            /** 解析 header 中的常見欄位：Message-ID、References */
            private function parseHeader(string $raw): array
            {
                $lines = preg_split("/\r?\n/", $raw) ?: [];
                $buf = '';
                $hdrs = [];
                foreach ($lines as $ln) {
                    if ($ln === '' || $ln === "\r") continue;
                    if (preg_match('/^[\x21-\x39\x3b-\x7e]+:/', $ln)) {
                        if ($buf !== '') {
                            $this->hdrPush($hdrs, $buf);
                        }
                        $buf = $ln;
                    } else {
                        // folded
                        $buf .= ' '.$ln;
                    }
                }
                if ($buf !== '') $this->hdrPush($hdrs, $buf);
                return [
                    'message_id' => $hdrs['message-id'] ?? null,
                    'references' => $hdrs['references'] ?? null,
                ];
            }

            private function hdrPush(array &$arr, string $line): void
            {
                [$k, $v] = array_pad(explode(':', $line, 2), 2, '');
                $k = strtolower(trim($k));
                $v = trim($v);
                $arr[$k] = $v;
            }
        }
        

        /**
         * OOP Router（前綴最長匹配）
         * - 註冊：$rt->get('test'), $rt->post('/test/2')
         * - 匹配策略：在當前 METHOD 的路由中，選擇「最長前綴」；找不到時，再看所有 METHOD 的最長前綴→回 405
         * - 子參數：$this->tail() 會回傳去掉註冊路徑後的剩餘 segments
         * - 標頭：$this->headers() / $this->header('X-Token')
         * - 自訂回應：setNotFound() / setMethodNotAllowed() / setError()
         * - 例外攔截：installGlobalExceptionHandler()
         * - 建構時可設定：error_log、timezone、是否啟動 session、session_lifetime
         */
        final class Router extends http
        {
            /** @var array<string, array<int, array{parts:array<int,string>, handler:callable, isClosure:bool}>> */
            private array $routes = [
                'GET'=>[], 'POST'=>[], 'PUT'=>[], 'PATCH'=>[], 'DELETE'=>[], 'OPTIONS'=>[], 'HEAD'=>[],
            ];

            private array  $currentTail   = [];
            private ?array $headersCache  = null;

            /** @var callable():void */
            private $onNotFound;
            /** @var callable(array $allowed):void */
            private $onMethodNotAllowed;
            /** @var callable(\Throwable $e):void */
            private $onError;

            /** 組態 */
            private string $errorLogPath;
            private string $timezone;
            private bool   $sessionEnabled;
            private int    $sessionLifetime;

            /**
             * @param array{
             *   strict_types?:bool,          // 僅做標示，無法在執行期切換 declare
             *   error_log?:string,           // 預設：當前目錄/log/php-error.log
             *   timezone?:string,            // 預設：Asia/Taipei
             *   session?:bool,               // 預設：false
             *   session_lifetime?:int        // 預設：7200 秒
             * } $opt
             */
            public function __construct(array $opt = [])
            {
                $this->errorLogPath    = (string)($opt['error_log']        ?? (static::baseDir() . '/log/php-error.log'));
                $this->timezone        = (string)($opt['timezone']         ?? 'Asia/Taipei');
                $this->sessionEnabled  = (bool)  ($opt['session']          ?? false);
                $this->sessionLifetime = (int)   ($opt['session_lifetime'] ?? 7200);

                \ini_set('log_errors', '1');
                \ini_set('display_errors', '0');          // 預設不在前端顯示
                \ini_set('display_startup_errors', '0');  // 預設不在前端顯示
                \error_reporting(\E_ALL);                 // 仍把所有等級寫入 error_log
                
                $dir = \dirname($this->errorLogPath);
                if (!\is_dir($dir)) { @\mkdir($dir, 0775, true); }
                \ini_set('error_log', $this->errorLogPath);

                if ($this->timezone !== '') { @\date_default_timezone_set($this->timezone); }

                $this->onNotFound = function (): void {
                    http::response_http(404, ['status'=>'false','msg'=>'Not Found'], true);
                };
                $this->onMethodNotAllowed = function (array $allowed): void {
                    http::response_http(
                        405,
                        ['status'=>'false','msg'=>'Method Not Allowed','allow'=>$allowed],
                        true,
                        ['Allow'=>\implode(',', $allowed)]
                    );
                };
                $this->onError = function (\Throwable $e): void {
                    \error_log(\sprintf('[ROUTER] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
                    http::response_http(500, ['status'=>'false','msg'=>'Server Error'], true);
                };

                if ($this->sessionEnabled) { $this->startSession($this->sessionLifetime); }
            }

            /* ===== 註冊 ===== */
            public function get(string $path, callable $fn): self   { return $this->on('GET', $path, $fn); }
            public function post(string $path, callable $fn): self  { return $this->on('POST', $path, $fn); }
            public function put(string $path, callable $fn): self   { return $this->on('PUT', $path, $fn); }
            public function patch(string $path, callable $fn): self { return $this->on('PATCH', $path, $fn); }
            public function delete(string $path, callable $fn): self{ return $this->on('DELETE', $path, $fn); }
            public function any(string $path, callable $fn): self
            {
                foreach (\array_keys($this->routes) as $m) $this->on($m, $path, $fn);
                return $this;
            }

            /* ===== 自訂回應 ===== */
            public function setNotFound(callable $fn): self { $this->onNotFound = $fn; return $this; }
            public function setMethodNotAllowed(callable $fn): self { $this->onMethodNotAllowed = $fn; return $this; }
            public function setError(callable $fn): self { $this->onError = $fn; return $this; }

            /* ===== 例外攔截（選用） ===== */
            public function installGlobalExceptionHandler(?callable $fn = null): void
            {
                $handler = $fn ?? function (\Throwable $e): void {
                    \error_log(\sprintf('[UNCAUGHT] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
                    if (\PHP_SAPI !== 'cli') { \http_response_code(500); }
                    http::response_http(500, ['status'=>'false','msg'=>'Unhandled Exception'], true);
                };
                \set_exception_handler($handler(...));
            }

            /* ===== Session ===== */
            public function configureSessionLifetime(int $seconds): void
            {
                if ($seconds < 1) {
                    throw new \InvalidArgumentException('session lifetime 必須 >= 1');
                }
                $this->sessionLifetime = $seconds;

                $wasActive = (\session_status() === \PHP_SESSION_ACTIVE);
                $sessName = null;
                $sessId   = null;

                // 若已啟動，先關閉以避免 ini_set 警告
                if ($wasActive) {
                    $sessName = \session_name();
                    $sessId   = \session_id();
                    \session_write_close();
                }

                // 更新設定與 Cookie 參數
                \ini_set('session.gc_maxlifetime', (string)$seconds);
                $this->setSessionCookieParams($seconds);

                // 需要重新開啟並刷新 Set-Cookie（更新 expires 等）
                if ($wasActive) {
                    if ($sessId !== '') {
                        \session_id($sessId); // 延續同一 ID
                    }

                    \session_start(); // 重新啟動

                    // 可能已輸出標頭就無法送 Set-Cookie；此時至少 session 已恢復
                    if (!\headers_sent() && $sessName !== null) {
                        $cp = \session_get_cookie_params();
                        \setcookie($sessName, \session_id(), [
                            'expires'  => \time() + $seconds,
                            'path'     => $cp['path']     ?: '/',
                            'domain'   => $cp['domain']   ?? '',
                            'secure'   => (bool)($cp['secure']   ?? false),
                            'httponly' => (bool)($cp['httponly'] ?? true),
                            'samesite' => $cp['samesite'] ?? 'Lax',
                        ]);
                    }
                }
            }

            public function startSession(?int $lifetime = null): void
            {
                if (\session_status() === \PHP_SESSION_ACTIVE) return;
                $lt = $lifetime ?? $this->sessionLifetime;
                \ini_set('session.gc_maxlifetime', (string)$lt);
                $this->setSessionCookieParams($lt);
                @\session_cache_limiter('');
                \session_start();
            }

            private function setSessionCookieParams(int $lifetime): void
            {
                $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                \session_set_cookie_params([
                    'lifetime' => $lifetime,
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => $secure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            /* ===== 派發（最長前綴匹配） ===== */
            public function dispatch(): void
            {
                $method = http::method();
                $segs   = http::segments();

                // 先在當前 METHOD 中找「最長前綴」
                $bestIdx = null; $bestLen = -1; $bestRoute = null;
                foreach ($this->routes[$method] ?? [] as $idx => $r) {
                    $len = $this->prefixMatchLen($r['parts'], $segs);
                    if ($len >= 0 && $len > $bestLen) { $bestLen = $len; $bestIdx = $idx; $bestRoute = $r; }
                }
                if ($bestRoute !== null) {
                    $this->currentTail  = \array_slice($segs, $bestLen);
                    $this->headersCache = null;
                    try {
                        if ($bestRoute['isClosure']) {
                            /** @var \Closure $c */
                            $c = $bestRoute['handler'];
                            $c = $c->bindTo($this, self::class);
                            $c();
                        } else {
                            ($bestRoute['handler'])();
                        }
                    } catch (\Throwable $e) {
                        ($this->onError)($e);
                    }
                    return;
                }

                // 當前 METHOD 沒有任何前綴匹配，改在「所有 METHOD」中找最長前綴，若存在則 405
                $bestLenAll = -1; $bestPartsAll = null; $allowed = [];
                foreach ($this->routes as $m => $list) {
                    foreach ($list as $r) {
                        $len = $this->prefixMatchLen($r['parts'], $segs);
                        if ($len >= 0) {
                            if ($len > $bestLenAll) {
                                $bestLenAll = $len;
                                $bestPartsAll = $r['parts'];
                                $allowed = [$m => true];
                            } elseif ($bestLenAll >=0 && $bestPartsAll !== null && $len === $bestLenAll && $r['parts'] === $bestPartsAll) {
                                $allowed[$m] = true;
                            }
                        }
                    }
                }
                if ($bestLenAll >= 0) {
                    ($this->onMethodNotAllowed)(\array_keys($allowed));
                    return;
                }

                // 完全無匹配
                ($this->onNotFound)();
            }

            /** 當 parts 完全匹配 segs 的前綴時回傳匹配長度，否則回傳 -1 */
            private function prefixMatchLen(array $parts, array $segs): int
            {
                $n = \count($parts);
                if (\count($segs) < $n) return -1;
                for ($i=0; $i<$n; $i++) {
                    if ($segs[$i] !== $parts[$i]) return -1;
                }
                return $n;
            }

            /* ===== Handler 可用工具 ===== */
            public function tail(): array { return $this->currentTail; }

            public function headers(): array
            {
                return parent :: get_header();
            }

            public function header(string $name, ?string $default = null): ?string
            {
                $k = \strtolower(\str_replace('_', '-', $name));
                $all = $this->headers();
                return $all[$k] ?? $default;
            }

            /* ===== 內部 ===== */
            private function on(string $method, string $path, callable $fn): self
            {
                $m = \strtoupper($method);
                $this->routes[$m][] = [
                    'parts'     => $this->split($path),
                    'handler'   => $fn,
                    'isClosure' => $fn instanceof \Closure,
                ];
                return $this;
            }

            private function split(string $path): array
            {
                $path = \trim($path);
                if ($path === '' || $path === '/') return [];
                return \array_values(\array_filter(\explode('/', \trim($path, '/')), fn($s)=>$s!==''));
            }

            private static function baseDir(): string
            {
                return \dirname(__FILE__);
            }

            // 類別內新增：切換前端錯誤顯示（預設關閉）
            public function display_log(bool $show = false): void
            {
                if ($show) {
                    \ini_set('display_errors', '1');
                    \ini_set('display_startup_errors', '1');
                    \error_reporting(\E_ALL);
                } else {
                    \ini_set('display_errors', '0');
                    \ini_set('display_startup_errors', '0');
                    // 仍記錄完整等級到後端 log
                    \error_reporting(\E_ALL);
                }
            }
        }

        
        class viewer_token
        {
            /** token 存放目錄（檔案制） */
            private static function storeDir(): string {
                $dir = \realpath(__DIR__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'view_tokens';
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                return $dir;
            }

            /** 產生隨機 token */
            private static function genToken(): string {
                return bin2hex(random_bytes(32)); // 64 hex
            }

            /** 建立 token：$absPath 必須是實體檔案路徑；$ttlSec 預設 10 分鐘 */
            public static function create(string $absPath, string $mime = 'application/pdf', int $ttlSec = 600, ?string $bindUser = null): array
            {
                $real = \realpath($absPath);
                if ($real === false || !\is_file($real) || !\is_readable($real)) {
                    throw new \InvalidArgumentException('viewer_token.create: 路徑不存在或不可讀');
                }
                $exp = time() + max(60, $ttlSec);
                $tok = self::genToken();

                $row = [
                    'path'       => $real,
                    'mime'       => $mime,
                    'expire_at'  => $exp,
                    'user'       => $bindUser,
                    'created_at' => date('c'),
                ];

                $file = self::storeDir() . DIRECTORY_SEPARATOR . $tok . '.json';
                file_put_contents($file, json_encode($row, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), LOCK_EX);
                return ['token'=>$tok, 'expire_at'=>$exp];
            }

            /** 驗證 token（回傳 row 或 null）；可選擇比對 user */
            public static function validate(string $token, ?string $expectUser = null): ?array
            {
                $p = self::storeDir() . DIRECTORY_SEPARATOR . preg_replace('/[^A-Za-z0-9]/', '', $token) . '.json';
                if (!is_file($p)) return null;
                $row = json_decode(file_get_contents($p), true);
                if (!is_array($row)) { @unlink($p); return null; }
                if (!isset($row['expire_at']) || time() > (int)$row['expire_at']) { @unlink($p); return null; }
                if ($expectUser !== null && ($row['user'] ?? null) !== $expectUser) return null;
                // 只允許檔案、只允許存在
                $real = $row['path'] ?? '';
                if ($real === '' || !\is_file($real) || !\is_readable($real)) { @unlink($p); return null; }
                return $row;
            }

            /** 單次失效（若你想看完就失效可開啟；此案例先保留） */
            public static function destroy(string $token): void
            {
                $p = self::storeDir() . DIRECTORY_SEPARATOR . preg_replace('/[^A-Za-z0-9]/', '', $token) . '.json';
                if (is_file($p)) @unlink($p);
            }

            /** 清掉過期 token（可在 cron 或請求尾端呼叫） */
            public static function cleanup(): void
            {
                $dir = self::storeDir();
                $list = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
                $now = time();
                foreach ($list as $f) {
                    $row = @json_decode(@file_get_contents($f), true);
                    $exp = (int)($row['expire_at'] ?? 0);
                    if ($exp <= 0 || $now > $exp) @unlink($f);
                }
            }
        }

?>