<?php
namespace ApiBootstrap;


use PHPMailer\PHPMailer\PHPMailer;

const SQL_RETRY_INTERVAL_SEC = 300;

function append_sql_log(string $stage, string $message, array $context = []): void
{
    $logDir = root_path() . "backend/logs";
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }

    $line = sprintf("[%s] stage=%s msg=%s", date('c'), sanitize_log_value($stage), sanitize_log_value($message));
    foreach ($context as $key => $value) {
        $line .= sprintf(" %s=%s", sanitize_log_value((string)$key), sanitize_log_value($value));
    }
    $line .= PHP_EOL;

    $logFile = $logDir . "/sql_" . date('Ymd') . ".log";
    if (@file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX) === false) {
        @error_log("[SQL_LOG_WRITE_FAILED] " . trim($line));
    }
}

function sanitize_log_value(mixed $value): string
{
    if (is_bool($value)) return $value ? 'true' : 'false';
    if ($value === null) return 'null';
    if (is_array($value) || is_object($value)) {
        $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    $value = str_replace(["\r", "\n"], ' ', (string)$value);
    return trim($value);
}

function sensitive_keys(): array
{
    return [
        'password',
        'passwd',
        'pwd',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'cookie',
        'set-cookie',
        'api_key',
        'secret',
        'private_key',
        'csrf',
        'x-csrf-token',
    ];
}

function sanitize_context(mixed $value): mixed
{
    if (is_array($value)) {
        $out = [];
        foreach ($value as $key => $item) {
            $keyString = strtolower((string)$key);
            $masked = false;
            foreach (sensitive_keys() as $needle) {
                if (str_contains($keyString, $needle)) {
                    $masked = true;
                    break;
                }
            }
            $out[$key] = $masked ? '********' : sanitize_context($item);
        }
        return $out;
    }

    if (is_object($value)) {
        return sanitize_context(get_object_vars($value));
    }

    if (is_string($value)) {
        return str_replace(["\r", "\n"], ' ', $value);
    }

    return $value;
}

function request_id(): string
{
    static $id = null;
    if ($id !== null) return $id;

    $incoming = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
    if (is_string($incoming) && preg_match('/^[A-Za-z0-9._:-]{8,128}$/', $incoming) === 1) {
        $id = $incoming;
        return $id;
    }

    try {
        $id = date('Ymd') . '-' . bin2hex(random_bytes(16));
    } catch (\Throwable $e) {
        $id = date('Ymd') . '-' . str_replace('.', '', uniqid('', true));
    }

    return $id;
}

function request_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

function security_config(): array
{
    $config = config();
    $security = is_array($config['security'] ?? null) ? $config['security'] : [];

    return [
        'enable_cors' => (bool)($security['enable_cors'] ?? $config['enable_cors'] ?? false),
        'enable_csrf' => (bool)($security['enable_csrf'] ?? $config['enable_csrf'] ?? true),
        'cors' => is_array($security['cors'] ?? null) ? $security['cors'] : [],
        'csrf' => is_array($security['csrf'] ?? null) ? $security['csrf'] : [],
        'headers' => is_array($security['headers'] ?? null) ? $security['headers'] : [],
    ];
}

function validate_security_config(array $security): array
{
    $warnings = [];
    $cors = is_array($security['cors'] ?? null) ? $security['cors'] : [];
    $allowOrigins = is_array($cors['allow_origins'] ?? null) ? $cors['allow_origins'] : [];
    $allowCredentials = (bool)($cors['allow_credentials'] ?? true);

    if (($security['enable_cors'] ?? false) && $allowCredentials && in_array('*', $allowOrigins, true)) {
        $warnings[] = 'CORS allow_credentials=true cannot be used with wildcard origin.';
    }

    return $warnings;
}

function router_security_options(): array
{
    $security = security_config();
    $cors = $security['cors'];
    $csrf = $security['csrf'];

    return [
        'enable_cors' => (bool)$security['enable_cors'],
        'cors_policy' => [
            'allow_origins' => is_array($cors['allow_origins'] ?? null) ? $cors['allow_origins'] : [],
            'allow_methods' => is_array($cors['allow_methods'] ?? null) ? $cors['allow_methods'] : ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
            'allow_headers' => is_array($cors['allow_headers'] ?? null) ? $cors['allow_headers'] : ['Content-Type', 'Authorization', 'X-CSRF-Token'],
            'allow_credentials' => (bool)($cors['allow_credentials'] ?? true),
        ],
        'enable_csrf' => (bool)$security['enable_csrf'],
        'csrf_policy' => [
            'methods' => is_array($csrf['methods'] ?? null) ? $csrf['methods'] : ['POST', 'PUT', 'PATCH', 'DELETE'],
            'header' => (string)($csrf['header'] ?? 'x-csrf-token'),
            'field' => (string)($csrf['field'] ?? '_csrf'),
            'session_key' => (string)($csrf['session_key'] ?? 'csrf_token'),
            'ttl' => (int)($csrf['ttl'] ?? 7200),
            'max_tokens' => (int)($csrf['max_tokens'] ?? 10),
            'consume' => (bool)($csrf['consume'] ?? false),
            'fail_status' => (int)($csrf['fail_status'] ?? 419),
        ],
    ];
}

function log_event(string $category, string $event, array $context = []): void
{
    $safeCategory = preg_replace('/[^a-z0-9_-]/i', '_', $category) ?: 'app';
    $dir = root_path() . 'backend/logs/' . $safeCategory;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $record = [
        'time' => date('c'),
        'level' => $context['level'] ?? ($category === 'error' ? 'error' : 'info'),
        'event' => $event,
        'request_id' => request_id(),
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'path' => request_path(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'context' => sanitize_context($context),
    ];

    $file = $dir . '/' . $safeCategory . '_' . date('Ymd') . '.log';
    $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
        @error_log('[LOG_WRITE_FAILED] ' . $line);
    }
}


function runtime_dir(): string
{
    return root_path() . 'backend/runtime';
}

function app_write_lock_path(): string
{
    return runtime_dir() . '/app_write.lock';
}

function app_write_lock_status(): ?array
{
    $path = app_write_lock_path();
    if (!is_file($path)) {
        return null;
    }

    $json = @file_get_contents($path);
    if ($json === false || trim($json) === '') {
        return [
            'enabled' => true,
            'reason' => 'unknown',
        ];
    }

    $data = json_decode($json, true);
    if (!is_array($data)) {
        return [
            'enabled' => true,
            'reason' => 'invalid_lock_file',
        ];
    }

    return $data;
}

function request_is_write_method(): bool
{
    return in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
}

function enforce_app_write_lock(string $entry): void
{
    if (!request_is_write_method()) {
        return;
    }

    $lock = app_write_lock_status();
    if ($lock === null || ($lock['enabled'] ?? true) === false) {
        return;
    }

    log_event('security', 'app_write_locked', [
        'level' => 'notice',
        'entry' => $entry,
        'reason' => $lock['reason'] ?? 'maintenance',
        'run_id' => $lock['run_id'] ?? '',
    ]);

    if (!headers_sent()) {
        header('Retry-After: ' . (int)($lock['retry_after'] ?? 120));
    }

    \ShTools\http::response_http(503, [
        'status' => false,
        'msg' => 'System is temporarily read-only for maintenance.',
        'request_id' => request_id(),
    ], true);
    exit;
}

function apply_security_headers(): void
{
    if (headers_sent()) return;

    $security = security_config();
    $headers = is_array($security['headers'] ?? null) ? $security['headers'] : [];
    if (($headers['enabled'] ?? true) === false) return;

    header('X-Request-ID: ' . request_id());
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');

    $hsts = is_array($headers['hsts'] ?? null) ? $headers['hsts'] : [];
    if (($hsts['enabled'] ?? false) === true
        && function_exists(__NAMESPACE__ . '\\is_https_request')
        && is_https_request()
    ) {
        $maxAge = max(300, (int)($hsts['max_age'] ?? 31536000));
        $value = 'max-age=' . $maxAge;
        if (($hsts['include_subdomains'] ?? false) === true) {
            $value .= '; includeSubDomains';
        }
        if (($hsts['preload'] ?? false) === true) {
            $value .= '; preload';
        }
        header('Strict-Transport-Security: ' . $value);
    }

    $csp = "default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'";
    if (($headers['csp_report_only'] ?? true) === true) {
        header('Content-Security-Policy-Report-Only: ' . $csp);
    } else {
        header('Content-Security-Policy: ' . $csp);
    }
}

function init_request_context(string $entry): void
{
    static $registered = false;

    request_id();
    apply_security_headers();

    $warnings = validate_security_config(security_config());
    foreach ($warnings as $warning) {
        log_event('security', 'security_config_warning', [
            'level' => 'warning',
            'entry' => $entry,
            'warning' => $warning,
        ]);
    }

    if (function_exists(__NAMESPACE__ . '\\enforce_hard_abuse_gate')) {
        enforce_hard_abuse_gate();
    }

    enforce_app_write_lock($entry);

    if ($registered) return;
    $registered = true;
    $start = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);

    register_shutdown_function(static function() use ($entry, $start): void {
        $config = config();
        $logging = is_array($config['logging'] ?? null) ? $config['logging'] : [];
        if (($logging['request_log'] ?? true) === false) {
            return;
        }

        $durationMs = round((microtime(true) - (float)$start) * 1000, 3);
        log_event('request', 'request_finished', [
            'entry' => $entry,
            'status' => http_response_code(),
            'duration_ms' => $durationMs,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ]);
    });
}

function sql_state_path(): string
{
    return root_path() . "backend/logs/sql_state.json";
}

function read_sql_state(): array
{
    $path = sql_state_path();
    $json = is_file($path) ? @file_get_contents($path) : false;
    if ($json === false || trim($json) === '') {
        return [];
    }

    $state = json_decode($json, true);
    return is_array($state) ? $state : [];
}

function write_sql_state(array $state): void
{
    $path = sql_state_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    @file_put_contents($path, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function clear_sql_state(): void
{
    $path = sql_state_path();
    if (is_file($path)) {
        @unlink($path);
    }
}

final class SqlUnavailableException extends \RuntimeException
{
}


function path_is_absolute(string $path): bool
{
    if ($path === '') {
        return false;
    }

    if (str_starts_with($path, '/')) {
        return true;
    }

    return strlen($path) >= 3
        && ctype_alpha($path[0])
        && $path[1] === ':'
        && in_array($path[2], ['/', '\\'], true);
}

function resolve_app_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }

    if (path_is_absolute($path)) {
        return $path;
    }

    return root_path() . ltrim($path, '/\\');
}

function sql_enabled(array $config): bool
{
    $sql = is_array($config['sql'] ?? null) ? $config['sql'] : [];
    return (bool)($sql['enabled'] ?? true);
}

function sql_protection_config(array $config): array
{
    $cfg = is_array($config['sql_protection'] ?? null) ? $config['sql_protection'] : [];

    return [
        'enabled' => (bool)($cfg['enabled'] ?? false),
        'mode' => (string)($cfg['mode'] ?? 'enforce'),
        'age_path' => trim((string)($cfg['age_path'] ?? 'age')),
        'public_key_file' => trim((string)($cfg['public_key_file'] ?? '/etc/testing-web/age/restore_recipient.txt')),
        'checkpoint_dir' => trim((string)($cfg['checkpoint_dir'] ?? '/var/backups/testing_web/checkpoints')),
        'journal_dir' => trim((string)($cfg['journal_dir'] ?? '/var/lib/testing_web/replay_journal')),
        'checkpoint_tmp_dir' => trim((string)($cfg['checkpoint_tmp_dir'] ?? '/var/backups/testing_web/tmp')),
        'log_dir' => trim((string)($cfg['log_dir'] ?? 'backend/logs/sql_protection')),
        'require_public_key' => (bool)($cfg['require_public_key'] ?? true),
        'require_age_binary' => (bool)($cfg['require_age_binary'] ?? false),
        'journal_enabled' => (bool)($cfg['journal_enabled'] ?? true),
        'journal_fail_closed' => (bool)($cfg['journal_fail_closed'] ?? true),
        'journal_record_select' => (bool)($cfg['journal_record_select'] ?? ($cfg['log_select'] ?? false)),
        'journal_store_params' => (bool)($cfg['journal_store_params'] ?? true),
        'encrypt_checkpoints' => (bool)($cfg['encrypt_checkpoints'] ?? true),
        'archive_plaintext_cleanup' => (bool)($cfg['archive_plaintext_cleanup'] ?? true),
        'block_sql_when_invalid' => (bool)($cfg['block_sql_when_invalid'] ?? true),
    ];
}
function sql_statement_type(?string $sql): string
{
    $trimmed = ltrim((string)$sql);
    if ($trimmed === '') {
        return 'UNKNOWN';
    }

    if (preg_match('/^([A-Za-z]+)/', $trimmed, $m) !== 1) {
        return 'UNKNOWN';
    }

    return strtoupper($m[1]);
}

function age_public_key_is_valid(string $path): bool
{
    if (!is_file($path) || !is_readable($path) || filesize($path) <= 0) {
        return false;
    }

    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return false;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (preg_match('/^age1[ac-hj-np-z02-9]{20,}$/', $line) === 1) {
            return true;
        }
    }

    return false;
}

function age_binary_status(string $agePath): array
{
    if ($agePath === '') {
        return ['ok' => false, 'message' => 'age_path is empty'];
    }

    if (str_contains($agePath, '/') || str_contains($agePath, '\\')) {
        if (!is_file($agePath) || !is_executable($agePath)) {
            return ['ok' => false, 'message' => 'age binary is not executable: ' . $agePath];
        }
    }

    if (!function_exists('proc_open')) {
        return ['ok' => false, 'message' => 'proc_open is disabled; cannot verify age'];
    }

    $cmd = escapeshellarg($agePath) . ' --version';
    $process = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, root_path());
    if (!is_resource($process)) {
        return ['ok' => false, 'message' => 'failed to start age'];
    }

    fclose($pipes[0]);
    $stdout = trim((string)stream_get_contents($pipes[1]));
    $stderr = trim((string)stream_get_contents($pipes[2]));
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        return ['ok' => false, 'message' => 'age --version failed: ' . ($stderr !== '' ? $stderr : $stdout)];
    }

    return ['ok' => true, 'message' => $stdout !== '' ? $stdout : 'age available'];
}

function sql_protection_preflight(array $config, bool $allowCreate = true): array
{
    static $cache = [];

    $protection = sql_protection_config($config);
    if (!$protection['enabled']) {
        return ['ok' => true, 'enabled' => false, 'errors' => [], 'warnings' => [], 'config' => $protection];
    }

    $publicKeyPath = resolve_app_path($protection['public_key_file']);
    $cacheKey = sha1(json_encode([
        'age_path' => $protection['age_path'],
        'public_key_file' => $publicKeyPath,
        'public_key_mtime' => is_file($publicKeyPath) ? @filemtime($publicKeyPath) : 0,
        'require_public_key' => $protection['require_public_key'],
        'require_age_binary' => $protection['require_age_binary'],
        'checkpoint_dir' => $protection['checkpoint_dir'],
        'journal_dir' => $protection['journal_dir'],
        'checkpoint_tmp_dir' => $protection['checkpoint_tmp_dir'],
        'journal_enabled' => $protection['journal_enabled'],
        'journal_fail_closed' => $protection['journal_fail_closed'],
        'allow_create' => $allowCreate,
    ], JSON_UNESCAPED_SLASHES));

    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $errors = [];
    $warnings = [];

    if ($protection['require_public_key'] && !age_public_key_is_valid($publicKeyPath)) {
        $errors[] = 'age public key file is missing, unreadable, empty, or invalid: ' . $publicKeyPath;
    }

    if ($protection['require_age_binary']) {
        $age = age_binary_status($protection['age_path']);
        if (!$age['ok']) {
            $errors[] = $age['message'];
        }
    }

    foreach (['checkpoint_dir', 'journal_dir', 'checkpoint_tmp_dir'] as $dirKey) {
        $dir = resolve_app_path($protection[$dirKey]);
        if ($dir === '') {
            $errors[] = $dirKey . ' is empty';
            continue;
        }
        if (str_starts_with($dir, root_path())) {
            $warnings[] = $dirKey . ' is inside web root: ' . $dir;
        }
    }

    if ($protection['journal_enabled']) {
        try {
            sql_replay_journal_prepare($config, $allowCreate);
        } catch (\Throwable $e) {
            if ($protection['journal_fail_closed']) {
                $errors[] = $e->getMessage();
            } else {
                $warnings[] = $e->getMessage();
            }
        }
    }

    return $cache[$cacheKey] = [
        'ok' => empty($errors),
        'enabled' => true,
        'errors' => $errors,
        'warnings' => $warnings,
        'config' => $protection,
    ];
}

function write_sql_protection_log(array $config, string $event, array $context = []): void
{
    $protection = sql_protection_config($config);
    $dir = resolve_app_path($protection['log_dir']);
    if ($dir === '') {
        $dir = root_path() . 'backend/logs/sql_protection';
    }
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $record = [
        'time' => date('c'),
        'level' => $context['level'] ?? 'error',
        'event' => $event,
        'request_id' => request_id(),
        'method' => $_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : 'GET'),
        'path' => request_path(),
        'context' => sanitize_context($context),
    ];

    $file = $dir . '/sql_protection_' . date('Ymd') . '.log';
    $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
        @error_log('[SQL_PROTECTION_LOG_WRITE_FAILED] ' . $line);
    }
}

function ensure_sql_execution_allowed(array $config, string $source, ?string $sql = null): void
{
    if (!sql_enabled($config)) {
        write_sql_protection_log($config, 'sql_disabled_blocked', [
            'source' => $source,
            'statement_type' => sql_statement_type($sql),
        ]);
        throw new SqlUnavailableException('SQL disabled by config.');
    }

    $protection = sql_protection_config($config);
    if (!$protection['enabled']) {
        return;
    }

    $status = sql_protection_preflight($config);
    if ($status['ok']) {
        return;
    }

    write_sql_protection_log($config, 'sql_protection_blocked', [
        'source' => $source,
        'statement_type' => sql_statement_type($sql),
        'errors' => $status['errors'],
        'warnings' => $status['warnings'],
    ]);

    if ($protection['block_sql_when_invalid']) {
        throw new SqlUnavailableException('SQL protection enabled but preflight failed: ' . implode('; ', $status['errors']));
    }
}


function sql_replay_journal_enabled(array $config): bool
{
    $protection = sql_protection_config($config);
    return $protection['enabled'] && $protection['journal_enabled'];
}

function sql_replay_journal_dir(array $config): string
{
    return resolve_app_path(sql_protection_config($config)['journal_dir']);
}

function sql_replay_journal_lock_path(array $config): string
{
    return sql_replay_journal_dir($config) . '/journal.lock';
}

function sql_replay_journal_state_path(array $config): string
{
    return sql_replay_journal_dir($config) . '/journal_state.json';
}

function sql_replay_journal_new_segment_id(string $prefix = 'seg'): string
{
    try {
        $suffix = bin2hex(random_bytes(4));
    } catch (\Throwable $e) {
        $suffix = str_replace('.', '', uniqid('', true));
    }
    return $prefix . '_' . date('Ymd_His') . '_' . $suffix;
}

function sql_replay_journal_default_state(): array
{
    $now = date('c');
    return [
        'active_segment_id' => sql_replay_journal_new_segment_id(),
        'seq' => 0,
        'opened_at' => $now,
        'updated_at' => $now,
    ];
}

function sql_replay_journal_read_state(array $config): array
{
    $path = sql_replay_journal_state_path($config);
    if (!is_file($path)) {
        return sql_replay_journal_default_state();
    }

    $json = @file_get_contents($path);
    $state = is_string($json) && trim($json) !== '' ? json_decode($json, true) : null;
    if (!is_array($state) || empty($state['active_segment_id'])) {
        return sql_replay_journal_default_state();
    }

    $state['seq'] = max(0, (int)($state['seq'] ?? 0));
    return $state;
}

function sql_replay_journal_write_state(array $config, array $state): void
{
    $state['updated_at'] = date('c');
    $path = sql_replay_journal_state_path($config);
    if (@file_put_contents($path, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
        throw new \RuntimeException('Failed to write replay journal state: ' . $path);
    }
}

function sql_replay_journal_segment_path(array $config, string $segmentId): string
{
    return sql_replay_journal_dir($config) . '/' . $segmentId . '.log';
}

function sql_replay_journal_prepare(array $config, bool $create = true): void
{
    if (!sql_replay_journal_enabled($config)) {
        return;
    }

    $dir = sql_replay_journal_dir($config);
    if ($dir === '') {
        throw new \RuntimeException('Replay journal dir is empty.');
    }
    if (str_starts_with($dir, root_path())) {
        throw new \RuntimeException('Replay journal dir must be outside web root: ' . $dir);
    }
    if (!is_dir($dir) && !$create) {
        throw new \RuntimeException('Replay journal dir does not exist: ' . $dir);
    }
    if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
        throw new \RuntimeException('Failed to create replay journal dir: ' . $dir);
    }
    if (!is_writable($dir)) {
        throw new \RuntimeException('Replay journal dir is not writable: ' . $dir);
    }
}

function sql_replay_journal_recordable_statement(string $statementType, array $config): bool
{
    $statementType = strtoupper($statementType);
    $readTypes = ['SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'];
    if (in_array($statementType, $readTypes, true)) {
        return sql_protection_config($config)['journal_record_select'];
    }

    return in_array($statementType, [
        'INSERT', 'UPDATE', 'DELETE', 'REPLACE', 'CREATE', 'ALTER', 'DROP', 'TRUNCATE',
        'RENAME', 'GRANT', 'REVOKE', 'CALL', 'LOAD', 'ANALYZE', 'OPTIMIZE', 'REPAIR',
    ], true);
}

function sql_replay_journal_append(array $config, array $record): array
{
    sql_replay_journal_prepare($config);

    $dir = sql_replay_journal_dir($config);
    $lockPath = sql_replay_journal_lock_path($config);
    $lock = @fopen($lockPath, 'c+');
    if (!$lock) {
        throw new \RuntimeException('Failed to open replay journal lock: ' . $lockPath);
    }

    try {
        if (!@flock($lock, LOCK_EX)) {
            throw new \RuntimeException('Failed to lock replay journal: ' . $lockPath);
        }

        $state = sql_replay_journal_read_state($config);
        $state['seq'] = (int)($state['seq'] ?? 0) + 1;
        $state['updated_at'] = date('c');

        $record = array_merge([
            'time' => date('c'),
            'segment_id' => (string)$state['active_segment_id'],
            'seq' => $state['seq'],
            'request_id' => request_id(),
            'pid' => getmypid(),
        ], $record);

        $path = sql_replay_journal_segment_path($config, (string)$state['active_segment_id']);
        $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false) {
            throw new \RuntimeException('Failed to encode replay journal record.');
        }
        if (@file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Failed to append replay journal: ' . $path);
        }

        sql_replay_journal_write_state($config, $state);
        @flock($lock, LOCK_UN);
        return ['segment_id' => $state['active_segment_id'], 'seq' => $state['seq'], 'path' => $path];
    } finally {
        @fclose($lock);
    }
}

function sql_replay_journal_rotate(array $config, string $reason = 'manual'): array
{
    sql_replay_journal_prepare($config);

    $lockPath = sql_replay_journal_lock_path($config);
    $lock = @fopen($lockPath, 'c+');
    if (!$lock) {
        throw new \RuntimeException('Failed to open replay journal lock: ' . $lockPath);
    }

    try {
        if (!@flock($lock, LOCK_EX)) {
            throw new \RuntimeException('Failed to lock replay journal: ' . $lockPath);
        }

        $state = sql_replay_journal_read_state($config);
        $oldSegmentId = (string)$state['active_segment_id'];
        $oldPath = sql_replay_journal_segment_path($config, $oldSegmentId);
        $state['seq'] = (int)($state['seq'] ?? 0) + 1;
        $closeRecord = [
            'time' => date('c'),
            'event' => 'SEGMENT_CLOSE',
            'segment_id' => $oldSegmentId,
            'seq' => $state['seq'],
            'reason' => $reason,
            'request_id' => request_id(),
            'pid' => getmypid(),
        ];
        $line = json_encode($closeRecord, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false || @file_put_contents($oldPath, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Failed to close replay journal segment: ' . $oldPath);
        }

        $newState = sql_replay_journal_default_state();
        sql_replay_journal_write_state($config, $newState);
        $newPath = sql_replay_journal_segment_path($config, (string)$newState['active_segment_id']);
        $openRecord = [
            'time' => date('c'),
            'event' => 'SEGMENT_OPEN',
            'segment_id' => $newState['active_segment_id'],
            'seq' => 1,
            'reason' => $reason,
            'request_id' => request_id(),
            'pid' => getmypid(),
        ];
        if (@file_put_contents($newPath, json_encode($openRecord, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Failed to open replay journal segment: ' . $newPath);
        }
        $newState['seq'] = 1;
        sql_replay_journal_write_state($config, $newState);

        @flock($lock, LOCK_UN);
        return [
            'closed_segment_id' => $oldSegmentId,
            'closed_segment_path' => $oldPath,
            'closed_segment_checksum' => is_file($oldPath) ? 'sha256:' . hash_file('sha256', $oldPath) : null,
            'active_segment_id' => $newState['active_segment_id'],
            'active_segment_path' => $newPath,
        ];
    } finally {
        @fclose($lock);
    }
}

function sql_replay_journal_result_summary(mixed $result): array
{
    if (is_array($result)) {
        return ['type' => 'rows', 'count' => count($result)];
    }

    return ['type' => gettype($result), 'value' => is_bool($result) ? $result : null];
}

function sql_replay_journal_operation(array $config, string $source, string $method, array $args): ?array
{
    if (!sql_replay_journal_enabled($config)) {
        return null;
    }

    $methodLower = strtolower($method);
    $sql = null;
    $params = [];
    $types = null;
    $statementType = 'CONTROL';
    $category = 'TX';

    if (in_array($methodLower, ['begin', 'commit', 'rollback'], true)) {
        $category = 'TX';
    } elseif ($methodLower === 'execute_sql') {
        $sql = isset($args[0]) ? (string)$args[0] : '';
        $params = is_array($args[1] ?? null) ? $args[1] : [];
        $types = isset($args[2]) ? (string)$args[2] : null;
        $statementType = sql_statement_type($sql);
        if (!sql_replay_journal_recordable_statement($statementType, $config)) {
            return null;
        }
        $category = 'SQL';
    } elseif (in_array($methodLower, ['select', 'selectforupdate', 'selectshared'], true)) {
        if (!sql_protection_config($config)['journal_record_select']) {
            return null;
        }
        $sql = isset($args[0]) ? (string)$args[0] : '';
        $params = is_array($args[1] ?? null) ? $args[1] : [];
        $types = isset($args[2]) ? (string)$args[2] : null;
        $statementType = 'SELECT';
        $category = 'SQL';
    } else {
        return null;
    }

    $sessionUserId = isset($_SESSION) && is_array($_SESSION)
        ? ($_SESSION['user_id'] ?? $_SESSION['uid'] ?? null)
        : null;

    return [
        'operation_id' => sql_replay_journal_new_segment_id('op'),
        'category' => $category,
        'source' => $source,
        'operation' => $method,
        'statement_type' => $statementType,
        'sql' => $sql,
        'params' => sql_protection_config($config)['journal_store_params'] ? $params : '[params disabled]',
        'types' => $types,
        'http_method' => $_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : 'GET'),
        'path' => request_path(),
        'user_id' => $sessionUserId,
    ];
}

function sql_replay_journal_record_sql_attempt(array $config, string $source, string $method, array $args): ?array
{
    $operation = sql_replay_journal_operation($config, $source, $method, $args);
    if ($operation === null) {
        return null;
    }

    $record = $operation + [
        'event' => $operation['category'] . '_ATTEMPT',
        'success' => null,
        'committed' => false,
    ];

    try {
        sql_replay_journal_append($config, $record);
        return $operation;
    } catch (\Throwable $e) {
        write_sql_protection_log($config, 'replay_journal_write_failed', [
            'level' => 'error',
            'source' => $source,
            'operation' => $method,
            'statement_type' => $operation['statement_type'],
            'message' => $e->getMessage(),
        ]);
        if (sql_protection_config($config)['journal_fail_closed']) {
            throw $e;
        }
    }

    return null;
}

function sql_replay_journal_record_sql_result(array $config, ?array $operation, bool $success, mixed $result = null, ?\Throwable $error = null): void
{
    if ($operation === null || !sql_replay_journal_enabled($config)) {
        return;
    }

    $record = [
        'event' => $operation['category'] . '_RESULT',
        'operation_id' => $operation['operation_id'],
        'category' => $operation['category'],
        'source' => $operation['source'],
        'operation' => $operation['operation'],
        'statement_type' => $operation['statement_type'],
        'success' => $success,
        'committed' => $success,
        'result_summary' => sql_replay_journal_result_summary($result),
    ];
    if ($error !== null) {
        $record['error'] = [
            'class' => $error::class,
            'message' => $error->getMessage(),
        ];
    }

    try {
        sql_replay_journal_append($config, $record);
    } catch (\Throwable $e) {
        write_sql_protection_log($config, 'replay_journal_result_write_failed', [
            'level' => 'error',
            'source' => $operation['source'],
            'operation' => $operation['operation'],
            'statement_type' => $operation['statement_type'],
            'message' => $e->getMessage(),
        ]);
    }
}

function sql_replay_journal_record_sql(array $config, string $source, string $method, array $args, mixed $result): void
{
    $operation = sql_replay_journal_record_sql_attempt($config, $source, $method, $args);
    sql_replay_journal_record_sql_result($config, $operation, true, $result);
}

final class ManagedSql
{
    private array $sqlConfig;
    private string $dnsCacheDir;
    private int $retryIntervalSec;
    private ?\ShTools\sql $inner = null;

    public function __construct(array $sqlConfig, string $dnsCacheDir, int $retryIntervalSec = SQL_RETRY_INTERVAL_SEC)
    {
        $this->sqlConfig = $sqlConfig;
        $this->dnsCacheDir = $dnsCacheDir;
        $this->retryIntervalSec = max(60, $retryIntervalSec);

        $missing = $this->missing_required_fields();
        if (!empty($missing)) {
            $this->record_failure(
                'config',
                'SQL config incomplete: ' . implode(',', $missing),
                ['missing' => implode(',', $missing)],
                false
            );
        }
    }

    public function is_available(): bool
    {
        if (!$this->is_enabled()) {
            return false;
        }

        $protection = sql_protection_preflight(config());
        return empty($this->missing_required_fields()) && !$this->is_in_cooldown() && $protection['ok'];
    }

    public function last_error(): ?string
    {
        $state = read_sql_state();
        return isset($state['reason']) ? (string)$state['reason'] : null;
    }

    public function __call(string $method, array $args): mixed
    {
        if (!method_exists(\ShTools\sql::class, $method)) {
            throw new \BadMethodCallException("Unknown SQL method: {$method}");
        }

        $journalOperation = null;
        try {
            $sqlText = is_string($args[0] ?? null) ? (string)$args[0] : null;
            $sql = $this->get_sql($sqlText);
            $journalOperation = sql_replay_journal_record_sql_attempt(config(), 'managed_sql', $method, $args);
            $result = $sql->{$method}(...$args);
            sql_replay_journal_record_sql_result(config(), $journalOperation, true, $result);
            $this->record_recovered_if_needed();
            return $result;
        } catch (\Throwable $e) {
            sql_replay_journal_record_sql_result(config(), $journalOperation, false, null, $e);
            $message = $e->getMessage();
            if (str_starts_with($message, 'SQL connection is in cooldown until')) {
                $this->record_cooldown_skip($method, $message);
                return $this->fallback_return($method, $args);
            }

            $isConfigFailure = str_starts_with($message, 'SQL config incomplete:');
            $isDisabledFailure = str_starts_with($message, 'SQL disabled by config.');
            $isProtectionFailure = str_starts_with($message, 'SQL protection enabled but preflight failed:');
            if ($isDisabledFailure || $isProtectionFailure) {
                return $this->fallback_return($method, $args);
            }

            $isInitFailure = str_starts_with($message, 'SQL init failed:');
            $isConnectionFailure = !$isConfigFailure && ($isInitFailure || $this->looks_like_connection_failure($e));
            if ($isConnectionFailure) {
                $this->inner = null;
            }

            $this->record_failure(
                $isConfigFailure ? 'config' : ($isInitFailure ? 'init' : ($isConnectionFailure ? 'connection' : 'operation')),
                $message,
                ['method' => $method, 'exception' => $e::class],
                $isConnectionFailure
            );

            return $this->fallback_return($method, $args);
        }
    }

    private function get_sql(?string $sql = null): \ShTools\sql
    {
        ensure_sql_execution_allowed(config(), 'managed_sql', $sql);

        $missing = $this->missing_required_fields();
        if (!empty($missing)) {
            throw new SqlUnavailableException('SQL config incomplete: ' . implode(',', $missing));
        }

        $cooldown = $this->cooldown_until();
        if ($cooldown > time()) {
            throw new SqlUnavailableException('SQL connection is in cooldown until ' . date('c', $cooldown));
        }

        if ($this->inner instanceof \ShTools\sql) {
            return $this->inner;
        }

        try {
            $this->inner = $this->build_sql();
            return $this->inner;
        } catch (\Throwable $e) {
            throw new SqlUnavailableException('SQL init failed: ' . $e->getMessage(), 0, $e);
        }
    }

    private function build_sql(): \ShTools\sql
    {
        $opt = $this->normalized_options();
        $args = [
            $opt['ip'],
            $opt['account'],
            $opt['password'],
            $opt['db_name'],
            $opt['password_can_blank'],
            $opt['port'],
            $opt['allow_use_domain_in_ip'],
            $opt['dns_check_interval_sec'],
            $opt['connect_max_attempts'],
            $this->dnsCacheDir,
        ];

        $ctor = new \ReflectionMethod(\ShTools\sql::class, '__construct');
        if ($ctor->getNumberOfParameters() >= 11) {
            $args[] = $opt['driver'];
            $args[] = $opt['schema'];
        }

        return new \ShTools\sql(...$args);
    }

    private function is_enabled(): bool
    {
        return (bool)($this->sqlConfig['enabled'] ?? true);
    }

    private function normalized_options(): array
    {
        $cfg = $this->sqlConfig;

        return [
            'enabled' => (bool)($cfg['enabled'] ?? true),
            'ip' => trim((string)($cfg['ip'] ?? '')),
            'account' => trim((string)($cfg['account'] ?? '')),
            'password' => trim((string)($cfg['password'] ?? '')),
            'db_name' => trim((string)($cfg['db_name'] ?? '')),
            'password_can_blank' => (bool)($cfg['password_can_blank'] ?? false),
            'port' => (int)($cfg['port'] ?? 3306),
            'allow_use_domain_in_ip' => (bool)($cfg['allow_use_domain_in_ip'] ?? true),
            'dns_check_interval_sec' => (int)($cfg['dns_check_interval_sec'] ?? 60),
            'connect_max_attempts' => (int)($cfg['connect_max_attempts'] ?? 5),
            'driver' => (string)($cfg['driver'] ?? 'mysql'),
            'schema' => isset($cfg['schema']) ? (string)$cfg['schema'] : null,
        ];
    }

    private function missing_required_fields(): array
    {
        if (!$this->is_enabled()) {
            return [];
        }

        $opt = $this->normalized_options();
        $missing = [];

        foreach (['ip', 'account', 'db_name'] as $field) {
            if ($opt[$field] === '') {
                $missing[] = $field;
            }
        }

        if (!$opt['password_can_blank'] && $opt['password'] === '') {
            $missing[] = 'password';
        }

        return $missing;
    }

    private function cooldown_until(): int
    {
        $state = read_sql_state();
        if (($state['status'] ?? '') !== 'failed') {
            return 0;
        }

        if (($state['stage'] ?? '') === 'config') {
            return 0;
        }

        return (int)($state['next_retry_at'] ?? 0);
    }

    private function is_in_cooldown(): bool
    {
        return $this->cooldown_until() > time();
    }

    private function record_failure(string $stage, string $reason, array $context, bool $cooldown): void
    {
        $now = time();
        $state = read_sql_state();
        $sameFailure = ($state['stage'] ?? '') === $stage && ($state['reason'] ?? '') === $reason;
        $lastLogged = (int)($state['logged_at'] ?? 0);
        $shouldLog = !$sameFailure || ($now - $lastLogged) >= $this->retryIntervalSec;

        if ($shouldLog) {
            append_sql_log($stage, $reason, $context);
        }

        $nextRetryAt = $cooldown ? ($now + $this->retryIntervalSec) : 0;
        write_sql_state([
            'status' => 'failed',
            'stage' => $stage,
            'reason' => $reason,
            'failed_at' => $sameFailure ? (int)($state['failed_at'] ?? $now) : $now,
            'next_retry_at' => $nextRetryAt,
            'logged_at' => $shouldLog ? $now : $lastLogged,
        ]);
    }

    private function record_recovered_if_needed(): void
    {
        $state = read_sql_state();
        if (($state['status'] ?? '') !== 'failed') {
            return;
        }

        append_sql_log('recovered', 'SQL available after previous failure');
        clear_sql_state();
    }

    private function record_cooldown_skip(string $method, string $reason): void
    {
        $state = read_sql_state();
        $now = time();
        $lastLogged = (int)($state['cooldown_logged_at'] ?? 0);

        if (($now - $lastLogged) >= $this->retryIntervalSec) {
            append_sql_log('cooldown', $reason, ['method' => $method]);
            $state['cooldown_logged_at'] = $now;
            write_sql_state($state);
        }
    }

    private function looks_like_connection_failure(\Throwable $e): bool
    {
        $message = strtolower($e->getMessage());
        $needles = [
            '連線錯誤',
            'sql init failed',
            'sqlstate[hy000] [2002]',
            'sqlstate[hy000] [2003]',
            'access denied',
            'connection refused',
            'server has gone away',
            'lost connection',
            'could not find driver',
            'php_network_getaddresses',
            'dns 解析失敗',
        ];

        foreach ($needles as $needle) {
            if (str_contains($message, strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    private function fallback_return(string $method, array $args): mixed
    {
        $method = strtolower($method);
        if ($method === 'get_last_insert_id') {
            return 0;
        }

        if (in_array($method, ['select', 'selectforupdate', 'selectshared', 'get_db_tables_name', 'get_tables_index_name', 'get_enum_list'], true)) {
            return [];
        }

        if ($method === 'execute_sql') {
            $sql = ltrim((string)($args[0] ?? ''));
            return preg_match('/^(select|show|describe|desc|explain|with)\b/i', $sql) === 1 ? [] : false;
        }

        return false;
    }
}

// 取得專案根路徑（結尾帶斜線）
function root_path(): string
{
    static $root = null;
    if ($root !== null) return $root;
    $root = rtrim(\dirname(__DIR__, 2), '/\\') . '/';
    return $root;
}

function config_is_list_array(array $value): bool
{
    if ($value === []) {
        return true;
    }

    return array_keys($value) === range(0, count($value) - 1);
}

function merge_config_defaults(array $defaults, array $override): array
{
    foreach ($override as $key => $value) {
        if (is_array($value)
            && isset($defaults[$key])
            && is_array($defaults[$key])
            && !config_is_list_array($value)
            && !config_is_list_array($defaults[$key])
        ) {
            $defaults[$key] = merge_config_defaults($defaults[$key], $value);
            continue;
        }

        $defaults[$key] = $value;
    }

    return $defaults;
}

// 取得專案設定（只讀 config，不做 SQL/MAILER 初始化）
function config(): array
{
    static $cached = null;
    if ($cached !== null) return $cached;

    $root = root_path();
    $mainPath = $root . "backend/config/config.json";
    $defPath  = $root . "backend/config/def_config.json";

    $defaults = [];
    try {
        $loadedDefaults = \ShTools\file::read_json_file($defPath);
        $defaults = is_array($loadedDefaults) ? $loadedDefaults : [];
    } catch (\Throwable $e) {
        $defaults = [];
    }

    try {
        $main = \ShTools\file::read_json_file($mainPath);
        $cached = merge_config_defaults($defaults, is_array($main) ? $main : []);
    } catch (\Throwable $e) {
        $cached = $defaults;
    }

    return $cached;
}


function is_https_request(): bool
{
    if (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }

    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }

    $cfVisitor = (string)($_SERVER['HTTP_CF_VISITOR'] ?? '');
    return $cfVisitor !== '' && str_contains(strtolower($cfVisitor), '"scheme":"https"');
}

function random_url_token(int $bytes = 32): string
{
    try {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    } catch (\Throwable $e) {
        return hash('sha256', uniqid('', true) . '|' . microtime(true));
    }
}

function app_secret(): string
{
    $key = trim((string)(config()['app_key'] ?? ''));
    if ($key !== '') {
        return $key;
    }

    return hash('sha256', root_path() . '|' . php_uname('n'));
}

function runtime_subdir(string $name): string
{
    $safe = preg_replace('/[^a-z0-9_-]/i', '_', $name) ?: 'app';
    return runtime_dir() . '/' . $safe;
}

function ensure_runtime_subdir(string $name): string
{
    $dir = runtime_subdir($name);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function runtime_state_key(string $value): string
{
    return hash('sha256', $value);
}

function runtime_state_path(string $dirName, string $prefix, string $key): string
{
    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '_', $prefix) ?: 'state';
    return ensure_runtime_subdir($dirName) . '/' . $safePrefix . '_' . runtime_state_key($key) . '.json';
}

function read_json_state(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $json = @file_get_contents($path);
    if (!is_string($json) || trim($json) === '') {
        return [];
    }

    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function update_json_state(string $path, array $default, callable $callback): mixed
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $fh = @fopen($path, 'c+');
    if (!$fh) {
        throw new \RuntimeException('failed to open runtime state: ' . $path);
    }

    try {
        if (!@flock($fh, LOCK_EX)) {
            throw new \RuntimeException('failed to lock runtime state: ' . $path);
        }

        rewind($fh);
        $raw = stream_get_contents($fh);
        $state = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
        if (!is_array($state)) {
            $state = $default;
        }

        $result = $callback($state);

        rewind($fh);
        ftruncate($fh, 0);
        fwrite($fh, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        fflush($fh);
        @flock($fh, LOCK_UN);
        return $result;
    } finally {
        @fclose($fh);
    }
}

function request_header_value(string $name): string
{
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return trim((string)($_SERVER[$key] ?? ''));
}

function client_ip(): string
{
    $rate = is_array(config()['rate_limit'] ?? null) ? config()['rate_limit'] : [];
    $identity = is_array($rate['identity'] ?? null) ? $rate['identity'] : [];
    if (($identity['trust_cf_connecting_ip'] ?? false) === true) {
        $cfIp = request_header_value('CF-Connecting-IP');
        if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
    }

    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function rate_limit_config(): array
{
    $cfg = config()['rate_limit'] ?? [];
    return is_array($cfg) ? $cfg : [];
}

function rate_limit_enabled(): bool
{
    return (bool)(rate_limit_config()['enabled'] ?? false);
}

function turnstile_config(): array
{
    $cfg = config()['turnstile'] ?? [];
    return is_array($cfg) ? $cfg : [];
}

function turnstile_enabled(): bool
{
    $cfg = turnstile_config();
    return (bool)($cfg['enabled'] ?? false) && trim((string)($cfg['private_token'] ?? '')) !== '';
}

function anonymous_client_id(): string
{
    $rate = rate_limit_config();
    $identity = is_array($rate['identity'] ?? null) ? $rate['identity'] : [];
    $cookieName = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($identity['client_cookie'] ?? 'tw_client_id'));
    if ($cookieName === '') {
        $cookieName = 'tw_client_id';
    }

    $existing = (string)($_COOKIE[$cookieName] ?? '');
    if (preg_match('/^[A-Za-z0-9_-]{24,128}$/', $existing) === 1) {
        return $existing;
    }

    $id = random_url_token(24);
    $_COOKIE[$cookieName] = $id;
    if (!headers_sent()) {
        setcookie($cookieName, $id, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => is_https_request(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    return $id;
}

function rate_identifier(string $type): string
{
    $type = strtolower(trim($type));
    if ($type === '') {
        $type = 'client';
    }

    if ($type === 'ip') {
        return 'ip:' . client_ip();
    }

    if ($type === 'session') {
        if (session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
            return 'session:' . hash_hmac('sha256', session_id(), app_secret());
        }
        return 'client:' . anonymous_client_id();
    }

    if ($type === 'user') {
        $userId = session_status() === PHP_SESSION_ACTIVE && is_array($_SESSION)
            ? ($_SESSION['user_id'] ?? $_SESSION['uid'] ?? null)
            : null;
        if ($userId !== null && (string)$userId !== '') {
            return 'user:' . (string)$userId;
        }
        return rate_identifier('client');
    }

    if ($type === 'api_key') {
        $apiKey = request_header_value('X-API-Key');
        $auth = request_header_value('Authorization');
        $raw = $apiKey !== '' ? $apiKey : $auth;
        if ($raw !== '') {
            return 'api_key:' . hash_hmac('sha256', $raw, app_secret());
        }
        return rate_identifier('client');
    }

    if ($type === 'client') {
        if (session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
            return 'session:' . hash_hmac('sha256', session_id(), app_secret());
        }
        return 'client:' . anonymous_client_id();
    }

    return $type . ':' . client_ip();
}

function rate_policy(?string $policyName): ?array
{
    $rate = rate_limit_config();
    $policies = is_array($rate['policies'] ?? null) ? $rate['policies'] : [];
    $name = $policyName;
    if ($name === null || trim($name) === '') {
        $name = (string)($rate['default_policy'] ?? 'default');
    }
    if ($name === 'none') {
        return null;
    }

    $policy = is_array($policies[$name] ?? null) ? $policies[$name] : null;
    if ($policy === null) {
        return null;
    }

    $policy['_name'] = $name;
    return $policy;
}

function rate_limit_check_token_bucket(array $policy, string $identifier): array
{
    $name = (string)($policy['_name'] ?? 'default');
    $capacity = max(1.0, (float)($policy['capacity'] ?? 60));
    $refillPerSec = max(0.001, (float)($policy['refill_per_sec'] ?? 1));
    $cost = max(0.001, (float)($policy['cost'] ?? 1));
    $now = microtime(true);
    $path = runtime_state_path('rate_limit', 'bucket', $name . '|' . $identifier);

    try {
        return update_json_state($path, [
            'tokens' => $capacity,
            'updated_at' => $now,
        ], static function(array &$state) use ($capacity, $refillPerSec, $cost, $now): array {
            $last = (float)($state['updated_at'] ?? $now);
            $tokens = min($capacity, (float)($state['tokens'] ?? $capacity) + max(0, $now - $last) * $refillPerSec);
            $allowed = $tokens >= $cost;
            if ($allowed) {
                $tokens -= $cost;
            }

            $state['tokens'] = $tokens;
            $state['updated_at'] = $now;

            return [
                'allowed' => $allowed,
                'limit' => (int)ceil($capacity),
                'remaining' => (int)floor(max(0, $tokens)),
                'retry_after' => $allowed ? 0 : (int)ceil(($cost - $tokens) / $refillPerSec),
                'reset' => (int)ceil($now + max(0, ($cost - $tokens) / $refillPerSec)),
            ];
        });
    } catch (\Throwable $e) {
        log_event('rate_limit', 'rate_limit_storage_failed', [
            'level' => 'error',
            'policy' => $name,
            'message' => $e->getMessage(),
        ]);
        return ['allowed' => true, 'limit' => (int)ceil($capacity), 'remaining' => (int)ceil($capacity), 'retry_after' => 0, 'reset' => time()];
    }
}

function rate_limit_check_fixed_window(array $policy, string $identifier): array
{
    $name = (string)($policy['_name'] ?? 'default');
    $windowSec = max(1, (int)($policy['window_sec'] ?? 60));
    $maxRequests = max(1, (int)($policy['max_requests'] ?? 60));
    $now = time();
    $windowStart = intdiv($now, $windowSec) * $windowSec;
    $path = runtime_state_path('rate_limit', 'window', $name . '|' . $identifier);

    try {
        return update_json_state($path, [
            'window_start' => $windowStart,
            'count' => 0,
        ], static function(array &$state) use ($windowStart, $windowSec, $maxRequests, $now): array {
            if ((int)($state['window_start'] ?? 0) !== $windowStart) {
                $state['window_start'] = $windowStart;
                $state['count'] = 0;
            }

            $state['count'] = (int)($state['count'] ?? 0) + 1;
            $allowed = $state['count'] <= $maxRequests;
            $reset = $windowStart + $windowSec;

            return [
                'allowed' => $allowed,
                'limit' => $maxRequests,
                'remaining' => max(0, $maxRequests - (int)$state['count']),
                'retry_after' => $allowed ? 0 : max(1, $reset - $now),
                'reset' => $reset,
            ];
        });
    } catch (\Throwable $e) {
        log_event('rate_limit', 'rate_limit_storage_failed', [
            'level' => 'error',
            'policy' => $name,
            'message' => $e->getMessage(),
        ]);
        return ['allowed' => true, 'limit' => $maxRequests, 'remaining' => $maxRequests, 'retry_after' => 0, 'reset' => $now + $windowSec];
    }
}

function turnstile_clearance_valid(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE || !is_array($_SESSION)) {
        return false;
    }

    $clearance = is_array($_SESSION['_turnstile_clearance'] ?? null) ? $_SESSION['_turnstile_clearance'] : [];
    $until = (int)($clearance['until'] ?? 0);
    if ($until < time()) {
        return false;
    }

    return (string)($clearance['identity'] ?? '') === rate_identifier('client');
}

function grant_turnstile_clearance(?int $ttl = null): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    if (session_status() !== PHP_SESSION_ACTIVE || !is_array($_SESSION)) {
        return;
    }

    $cfg = turnstile_config();
    $ttl = $ttl ?? (int)($cfg['clearance_ttl'] ?? 3600);
    $_SESSION['_turnstile_clearance'] = [
        'identity' => rate_identifier('client'),
        'until' => time() + max(60, $ttl),
    ];
}

function verify_turnstile_token(string $token, ?string $ip = null, bool $grantClearance = true): array
{
    $cfg = turnstile_config();
    $secret = trim((string)($cfg['private_token'] ?? ''));
    $token = trim($token);
    if ($secret === '' || $token === '') {
        return ['status' => false, 'msg' => ['error-codes' => ['missing-input']]];
    }

    $verifyUrl = trim((string)($cfg['verify_url'] ?? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'));
    if ($verifyUrl === '') {
        $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    }

    $postBody = http_build_query(array_filter([
        'secret' => $secret,
        'response' => $token,
        'remoteip' => $ip ?? client_ip(),
    ], static fn($v) => $v !== null && $v !== ''), '', '&');

    $timeout = max(1, (int)($cfg['timeout_sec'] ?? 5));
    $raw = false;
    $error = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($verifyUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $error = curl_error($ch);
        }
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postBody,
                'timeout' => $timeout,
            ],
        ]);
        $raw = @file_get_contents($verifyUrl, false, $ctx);
        if ($raw === false) {
            $error = 'http-error';
        }
    }

    if ($raw === false || $raw === null) {
        log_event('security', 'turnstile_verify_failed', ['level' => 'warning', 'reason' => 'transport']);
        return ['status' => false, 'msg' => ['error-codes' => ['transport-error', $error]]];
    }

    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        log_event('security', 'turnstile_verify_failed', ['level' => 'warning', 'reason' => 'bad_json']);
        return ['status' => false, 'msg' => ['error-codes' => ['bad-json']]];
    }

    $ok = !empty($data['success']);
    if ($ok && $grantClearance) {
        grant_turnstile_clearance();
    }

    log_event('security', $ok ? 'turnstile_verified' : 'turnstile_rejected', [
        'level' => $ok ? 'info' : 'notice',
        'error_codes' => $data['error-codes'] ?? [],
    ]);

    return ['status' => $ok, 'msg' => $data];
}

function rate_limit_headers(array $result): array
{
    return [
        'Retry-After' => (string)max(1, (int)($result['retry_after'] ?? 1)),
        'X-RateLimit-Limit' => (string)($result['limit'] ?? 0),
        'X-RateLimit-Remaining' => (string)($result['remaining'] ?? 0),
        'X-RateLimit-Reset' => (string)($result['reset'] ?? time()),
    ];
}

function respond_turnstile_required(array $policy, array $result, string $identifier): void
{
    $cfg = turnstile_config();
    log_event('rate_limit', 'turnstile_required', [
        'level' => 'notice',
        'policy' => $policy['_name'] ?? '',
        'identifier' => $identifier,
        'retry_after' => $result['retry_after'] ?? 0,
    ]);

    \ShTools\http::response_http(403, [
        'status' => false,
        'code' => 'TURNSTILE_REQUIRED',
        'msg' => 'Human verification required',
        'sitekey' => (string)($cfg['public_token'] ?? ''),
        'retry_after' => (int)($result['retry_after'] ?? 0),
        'request_id' => request_id(),
    ], true, rate_limit_headers($result));
    exit;
}

function respond_rate_limited(array $policy, array $result, string $identifier): void
{
    log_event('rate_limit', 'rate_limited', [
        'level' => 'notice',
        'policy' => $policy['_name'] ?? '',
        'identifier' => $identifier,
        'retry_after' => $result['retry_after'] ?? 0,
    ]);

    \ShTools\http::response_http(429, [
        'status' => false,
        'code' => 'RATE_LIMITED',
        'msg' => 'Too Many Requests',
        'retry_after' => (int)($result['retry_after'] ?? 1),
        'request_id' => request_id(),
    ], true, rate_limit_headers($result));
    exit;
}

function enforce_rate_limit_policy(string|false|null $policyName = null): void
{
    if (!rate_limit_enabled() || $policyName === false || $policyName === 'none') {
        return;
    }

    $policy = rate_policy(is_string($policyName) ? $policyName : null);
    if ($policy === null || ($policy['enabled'] ?? true) === false) {
        return;
    }

    $identifier = rate_identifier((string)($policy['identifier'] ?? 'client'));
    $type = strtolower((string)($policy['type'] ?? 'token_bucket'));
    $result = $type === 'fixed_window'
        ? rate_limit_check_fixed_window($policy, $identifier)
        : rate_limit_check_token_bucket($policy, $identifier);

    if (($result['allowed'] ?? true) === true) {
        return;
    }

    $onLimit = strtolower((string)($policy['on_limit'] ?? 'reject'));
    if ($onLimit === 'turnstile' && turnstile_enabled()) {
        if (turnstile_clearance_valid()) {
            return;
        }
        respond_turnstile_required($policy, $result, $identifier);
    }

    respond_rate_limited($policy, $result, $identifier);
}

function rate_protected(string|false|null $policyName, callable $handler): \Closure
{
    $wrapped = function() use ($policyName, $handler): void {
        enforce_rate_limit_policy($policyName);

        if ($handler instanceof \Closure) {
            $ref = new \ReflectionFunction($handler);
            if (!$ref->isStatic() && isset($this)) {
                $handler->call($this);
                return;
            }
        }

        $handler();
    };

    $GLOBALS['ApiBootstrap_rate_protected'][spl_object_id($wrapped)] = true;
    return $wrapped;
}

function is_rate_protected_callable(callable $handler): bool
{
    return $handler instanceof \Closure
        && (bool)($GLOBALS['ApiBootstrap_rate_protected'][spl_object_id($handler)] ?? false);
}

final class ApiRateRouter
{
    private \ShTools\Router $inner;
    private string|false|null $defaultPolicy;

    public function __construct(\ShTools\Router $inner, string|false|null $defaultPolicy = null)
    {
        $this->inner = $inner;
        $this->defaultPolicy = $defaultPolicy;
    }

    public function get(string $path, callable $fn): self { $this->inner->get($path, $this->wrap($fn)); return $this; }
    public function post(string $path, callable $fn): self { $this->inner->post($path, $this->wrap($fn)); return $this; }
    public function put(string $path, callable $fn): self { $this->inner->put($path, $this->wrap($fn)); return $this; }
    public function patch(string $path, callable $fn): self { $this->inner->patch($path, $this->wrap($fn)); return $this; }
    public function delete(string $path, callable $fn): self { $this->inner->delete($path, $this->wrap($fn)); return $this; }
    public function options(string $path, callable $fn): self { $this->inner->options($path, $this->wrap($fn)); return $this; }
    public function head(string $path, callable $fn): self { $this->inner->head($path, $this->wrap($fn)); return $this; }
    public function any(string $path, callable $fn): self { $this->inner->any($path, $this->wrap($fn)); return $this; }

    public function setNotFound(callable $fn): self { $this->inner->setNotFound($fn); return $this; }
    public function setMethodNotAllowed(callable $fn): self { $this->inner->setMethodNotAllowed($fn); return $this; }
    public function setError(callable $fn): self { $this->inner->setError($fn); return $this; }
    public function dispatch(): void { $this->inner->dispatch(); }
    public function inner(): \ShTools\Router { return $this->inner; }

    public function __call(string $name, array $args): mixed
    {
        $result = $this->inner->{$name}(...$args);
        return $result === $this->inner ? $this : $result;
    }

    private function wrap(callable $fn): callable
    {
        if (is_rate_protected_callable($fn)) {
            return $fn;
        }
        return rate_protected($this->defaultPolicy, $fn);
    }
}

function make_api_router(string $errorLog, array $opt = []): ApiRateRouter
{
    $router = make_router($errorLog, $opt);
    $rate = rate_limit_config();
    $defaultPolicy = (string)($rate['default_policy'] ?? 'default');
    return new ApiRateRouter($router, $defaultPolicy !== '' ? $defaultPolicy : 'default');
}

function ban_state_path(string $identifier): string
{
    return runtime_state_path('abuse', 'ban', $identifier);
}

function ban_status(string $identifier): ?array
{
    $state = read_json_state(ban_state_path($identifier));
    if (empty($state)) {
        return null;
    }

    $until = (int)($state['until'] ?? 0);
    if ($until > 0 && $until < time()) {
        return null;
    }

    return $state;
}

function ban_identifier(string $identifier, int $seconds, string $reason = 'manual'): void
{
    $seconds = max(60, $seconds);
    $path = ban_state_path($identifier);
    try {
        update_json_state($path, [], static function(array &$state) use ($identifier, $seconds, $reason): array {
            $state = [
                'identifier' => $identifier,
                'reason' => $reason,
                'created_at' => date('c'),
                'until' => time() + $seconds,
            ];
            return $state;
        });
    } catch (\Throwable $e) {
        log_event('security', 'ban_write_failed', ['level' => 'error', 'message' => $e->getMessage()]);
        return;
    }

    log_event('security', 'identifier_banned', [
        'level' => 'warning',
        'identifier' => $identifier,
        'seconds' => $seconds,
        'reason' => $reason,
    ]);
}

function ban_ip(string $ip, int $seconds, string $reason = 'manual'): void
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        throw new \InvalidArgumentException('invalid IP address');
    }
    ban_identifier('ip:' . $ip, $seconds, $reason);
}

function add_abuse_score(string $identifier, int $score, string $reason): array
{
    $rate = rate_limit_config();
    $abuse = is_array($rate['hard_abuse'] ?? null) ? $rate['hard_abuse'] : [];
    $halfLife = max(60, (int)($abuse['score_decay_half_life_sec'] ?? 900));
    $threshold = max(1, (int)($abuse['ban_score_threshold'] ?? 100));
    $path = runtime_state_path('abuse', 'score', $identifier);

    try {
        $state = update_json_state($path, [], static function(array &$state) use ($score, $reason, $halfLife): array {
            $now = time();
            $last = (int)($state['updated_at'] ?? $now);
            $current = (float)($state['score'] ?? 0);
            $elapsed = max(0, $now - $last);
            $decay = $elapsed > 0 ? pow(0.5, $elapsed / $halfLife) : 1.0;
            $current = $current * $decay + max(0, $score);

            $state['score'] = $current;
            $state['reason'] = $reason;
            $state['updated_at'] = $now;
            return $state;
        });
    } catch (\Throwable $e) {
        log_event('security', 'abuse_score_write_failed', ['level' => 'error', 'message' => $e->getMessage()]);
        return ['score' => 0, 'blocked' => false];
    }

    log_event('security', 'abuse_score_added', [
        'level' => 'notice',
        'identifier' => $identifier,
        'score' => $state['score'] ?? 0,
        'reason' => $reason,
    ]);

    if (($abuse['auto_ban'] ?? true) === true && (float)($state['score'] ?? 0) >= $threshold) {
        ban_identifier($identifier, (int)($abuse['ban_seconds'] ?? 86400), $reason);
        $state['blocked'] = true;
    }

    return $state;
}

function respond_banned(array $ban): void
{
    $retry = max(1, (int)($ban['until'] ?? time()) - time());
    if (!headers_sent()) {
        header('Retry-After: ' . $retry);
    }

    \ShTools\http::response_http(403, [
        'status' => false,
        'code' => 'TEMPORARILY_BLOCKED',
        'msg' => 'Request blocked temporarily.',
        'retry_after' => $retry,
        'request_id' => request_id(),
    ], true);
    exit;
}

function enforce_hard_abuse_gate(): void
{
    if (!rate_limit_enabled()) {
        return;
    }

    $rate = rate_limit_config();
    $abuse = is_array($rate['hard_abuse'] ?? null) ? $rate['hard_abuse'] : [];
    if (($abuse['enabled'] ?? true) === false) {
        return;
    }

    $identifier = 'ip:' . client_ip();
    $ban = ban_status($identifier);
    if ($ban !== null) {
        respond_banned($ban);
    }

    $path = strtolower(rawurldecode(request_path()));
    $needles = is_array($abuse['suspicious_path_needles'] ?? null) ? $abuse['suspicious_path_needles'] : [];
    foreach ($needles as $needle) {
        $needle = strtolower((string)$needle);
        if ($needle === '' || !str_contains($path, $needle)) {
            continue;
        }

        $score = max(1, (int)($abuse['suspicious_path_score'] ?? 100));
        $state = add_abuse_score($identifier, $score, 'suspicious_path:' . $needle);
        log_event('security', 'suspicious_path_blocked', [
            'level' => 'warning',
            'path' => request_path(),
            'needle' => $needle,
            'score' => $state['score'] ?? 0,
        ]);

        if (($abuse['block_suspicious_paths'] ?? true) === true) {
            $ban = ban_status($identifier);
            if ($ban !== null) {
                respond_banned($ban);
            }
            \ShTools\http::response_http((int)($abuse['block_status'] ?? 403), [
                'status' => false,
                'code' => 'SUSPICIOUS_REQUEST',
                'msg' => 'Forbidden',
                'request_id' => request_id(),
            ], true);
            exit;
        }
    }
}

function upload_token_hash(string $token): string
{
    return hash_hmac('sha256', $token, app_secret());
}

function upload_session_path(string $uploadId): string
{
    if (preg_match('/^[A-Za-z0-9_-]{16,128}$/', $uploadId) !== 1) {
        throw new \InvalidArgumentException('invalid upload_id');
    }
    return ensure_runtime_subdir('upload_sessions') . '/upload_' . $uploadId . '.json';
}

function create_upload_session(string $ownerId, array $meta, int $ttl = 3600): array
{
    $uploadId = random_url_token(18);
    $token = random_url_token(32);
    $expiresAt = time() + max(60, $ttl);
    $state = [
        'upload_id' => $uploadId,
        'token_hash' => upload_token_hash($token),
        'owner_id' => $ownerId,
        'status' => 'active',
        'meta' => sanitize_context($meta),
        'created_at' => date('c'),
        'expires_at' => $expiresAt,
    ];

    $path = upload_session_path($uploadId);
    if (@file_put_contents($path, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
        throw new \RuntimeException('failed to create upload session');
    }

    log_event('upload', 'upload_session_created', [
        'upload_id' => $uploadId,
        'owner_id' => $ownerId,
        'expires_at' => $expiresAt,
    ]);

    return [
        'upload_id' => $uploadId,
        'upload_token' => $token,
        'expires_at' => $expiresAt,
    ];
}

function verify_upload_session(string $uploadId, string $uploadToken, ?string $ownerId = null): ?array
{
    try {
        $state = read_json_state(upload_session_path($uploadId));
    } catch (\Throwable $e) {
        return null;
    }

    if (($state['status'] ?? '') !== 'active') {
        return null;
    }
    if ((int)($state['expires_at'] ?? 0) < time()) {
        return null;
    }
    if ($ownerId !== null && (string)($state['owner_id'] ?? '') !== $ownerId) {
        return null;
    }
    if (!hash_equals((string)($state['token_hash'] ?? ''), upload_token_hash($uploadToken))) {
        log_event('upload', 'upload_token_rejected', ['level' => 'notice', 'upload_id' => $uploadId]);
        return null;
    }

    return $state;
}

function close_upload_session(string $uploadId, string $status = 'completed'): void
{
    $allowed = ['completed', 'aborted', 'expired', 'failed'];
    if (!in_array($status, $allowed, true)) {
        $status = 'completed';
    }

    $path = upload_session_path($uploadId);
    try {
        update_json_state($path, [], static function(array &$state) use ($status): array {
            $state['status'] = $status;
            $state['closed_at'] = date('c');
            return $state;
        });
    } catch (\Throwable $e) {
        log_event('upload', 'upload_session_close_failed', ['level' => 'error', 'upload_id' => $uploadId, 'message' => $e->getMessage()]);
        return;
    }

    log_event('upload', 'upload_session_closed', ['upload_id' => $uploadId, 'status' => $status]);
}

// 建立共用 Router 預設設定，讓 api.php / view.php 只保留各自的路由內容。
function make_router(string $errorLog, array $opt = []): \ShTools\Router
{
    /*
        CORS / CSRF 啟動範例（先留註解，之後需要時可直接貼到 make_router 第二參數）：

        $rt = \ApiBootstrap\make_router($root_path . 'backend/logs/php-error.log', [
            'enable_cors' => true,
            'cors_policy' => [
                'allow_origins' => ['https://app.example.com'],
                'allow_methods' => ['GET','POST','PUT','PATCH','DELETE','OPTIONS'],
                'allow_headers' => ['Content-Type','Authorization','X-CSRF-Token'],
                'allow_credentials' => true,
            ],
            'enable_csrf' => true,
            'csrf_policy' => [
                'methods' => ['POST','PUT','PATCH','DELETE'],
                'header' => 'x-csrf-token',
                'field' => '_csrf',
                'session_key' => 'csrf_token',
                'ttl' => 7200,
                'max_tokens' => 10,
                'consume' => false,
                'fail_status' => 419,
            ],
        ]);
    */

    // 允許局部覆寫預設值；未提供時使用專案統一設定。
    $strictTypes = (bool)($opt['strict_types'] ?? true);
    $timezone = (string)($opt['timezone'] ?? 'Asia/Taipei');
    $session = (bool)($opt['session'] ?? true);
    $sessionLifetime = (int)($opt['session_lifetime'] ?? 7200);
    $displayLog = (bool)($opt['display_log'] ?? false);
    $installGlobalHandler = (bool)($opt['install_global_exception_handler'] ?? true);
    $enableCors = (bool)($opt['enable_cors'] ?? false);
    $corsPolicy = is_array($opt['cors_policy'] ?? null) ? $opt['cors_policy'] : [];
    $enableCsrf = (bool)($opt['enable_csrf'] ?? false);
    $csrfPolicy = is_array($opt['csrf_policy'] ?? null) ? $opt['csrf_policy'] : [];

    $rt = new \ShTools\Router([
        'strict_types' => $strictTypes,
        'error_log' => $errorLog,
        'timezone' => $timezone,
        'session' => $session,
        'session_lifetime' => $sessionLifetime,
    ]);

    // 保持原本入口檔既有的初始化流程，但集中在同一個地方維護。
    $rt->configureSessionLifetime($sessionLifetime);

    if ($installGlobalHandler) {
        $rt->installGlobalExceptionHandler();
    }

    // 可在共用初始化階段統一啟用 CORS middleware（預設關閉）。
    if ($enableCors) {
        if (method_exists($rt, 'enable_cors')) {
            $rt->enable_cors($corsPolicy);
        } else {
            @error_log('[BOOTSTRAP] enable_cors requested but Router does not support it');
        }
    }

    // 可在共用初始化階段統一啟用 CSRF middleware（預設關閉）。
    if ($enableCsrf) {
        if (method_exists($rt, 'enable_csrf')) {
            $rt->enable_csrf($csrfPolicy);
        } else {
            @error_log('[BOOTSTRAP] enable_csrf requested but Router does not support it');
        }
    }

    $rt->display_log($displayLog);

    return $rt;
}

//資料庫、工作根目錄、config初始化
function app(): array
{
    // 用 static 緩存，確保 require_once + 多次呼叫都只初始化一次
    static $cached = null;
    if ($cached !== null) return $cached;

    //取得網頁根路徑(絕對路徑)ex: "/var/www/testing/"
    $root_path = root_path();

    //取得config（與 config() 共用快取來源）
    $config = config();
    $sqlConfig = is_array($config["sql"] ?? null) ? $config["sql"] : [];
    $sql = new ManagedSql($sqlConfig, __DIR__ . "/dns_cache");

    $mailer = new PHPMailer(true);

    return $cached = [$root_path, $config, $sql, $mailer];
}
