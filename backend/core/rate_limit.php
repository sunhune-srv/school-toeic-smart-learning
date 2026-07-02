<?php
namespace ApiBootstrap;

function runtime_path(string $section, string $name = ''): string
{
    $safeSection = preg_replace('/[^a-z0-9_-]/i', '_', $section) ?: 'app';
    $dir = runtime_dir() . '/' . $safeSection;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    if ($name === '') {
        return $dir;
    }

    $safeName = preg_replace('/[^a-z0-9_.-]/i', '_', $name) ?: 'state';
    return $dir . '/' . $safeName;
}

function read_runtime_json(string $path): array
{
    $json = is_file($path) ? @file_get_contents($path) : false;
    if ($json === false || trim($json) === '') {
        return [];
    }

    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function write_runtime_json(string $path, array $data): bool
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    return @file_put_contents($path, $json, LOCK_EX) !== false;
}

function is_https_request(): bool
{
    if (strtolower((string)($_SERVER['HTTPS'] ?? '')) === 'on') {
        return true;
    }

    if ((string)($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }

    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }

    $cfVisitor = (string)($_SERVER['HTTP_CF_VISITOR'] ?? '');
    return str_contains(strtolower($cfVisitor), '"scheme":"https"');
}

function rate_limit_config(): array
{
    $config = config();
    $cfg = is_array($config['rate_limit'] ?? null) ? $config['rate_limit'] : [];

    return [
        'enabled' => (bool)($cfg['enabled'] ?? false),
        'default_policy' => (string)($cfg['default_policy'] ?? 'default'),
        'policies' => is_array($cfg['policies'] ?? null) ? $cfg['policies'] : [],
        'identity' => is_array($cfg['identity'] ?? null) ? $cfg['identity'] : [],
        'hard_abuse' => is_array($cfg['hard_abuse'] ?? null) ? $cfg['hard_abuse'] : [],
    ];
}

function client_ip(): string
{
    $rate = rate_limit_config();
    $identity = is_array($rate['identity'] ?? null) ? $rate['identity'] : [];

    if (($identity['trust_cf_connecting_ip'] ?? false) === true) {
        $cfIp = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
        if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
    }

    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : 'unknown';
}

function turnstile_config(): array
{
    $config = config();
    $cfg = is_array($config['turnstile'] ?? null) ? $config['turnstile'] : [];

    $publicToken = (string)($cfg['public_token'] ?? $cfg['site_key'] ?? '');
    $privateToken = (string)($cfg['private_token'] ?? $cfg['secret_key'] ?? '');

    return [
        'enabled' => (bool)($cfg['enabled'] ?? false),
        'public_token' => $publicToken,
        'private_token' => $privateToken,
        'verify_url' => (string)($cfg['verify_url'] ?? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
        'timeout_sec' => max(1, (int)($cfg['timeout_sec'] ?? 5)),
        'clearance_ttl' => max(60, (int)($cfg['clearance_ttl'] ?? 3600)),
    ];
}

function verify_turnstile_token(string $token, ?string $remoteIp = null, ?string $idempotencyKey = null): array
{
    $cfg = turnstile_config();
    $token = trim($token);
    if (!$cfg['enabled'] || $cfg['private_token'] === '' || $token === '') {
        return [
            'success' => false,
            'error' => 'turnstile_not_configured_or_empty_token',
        ];
    }

    $post = [
        'secret' => $cfg['private_token'],
        'response' => $token,
    ];
    if ($remoteIp !== null && $remoteIp !== '') {
        $post['remoteip'] = $remoteIp;
    }
    if ($idempotencyKey !== null && $idempotencyKey !== '') {
        $post['idempotency_key'] = $idempotencyKey;
    }

    $body = http_build_query($post);
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($cfg['verify_url']);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $cfg['timeout_sec'],
                CURLOPT_TIMEOUT => $cfg['timeout_sec'],
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $raw = curl_exec($ch);
            $curlError = curl_error($ch);
            curl_close($ch);
            if ($raw === false) {
                return [
                    'success' => false,
                    'error' => 'turnstile_request_failed',
                    'message' => $curlError,
                ];
            }
        }
    }

    if ($raw === false) {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $body,
                'timeout' => $cfg['timeout_sec'],
            ],
        ]);
        $raw = @file_get_contents($cfg['verify_url'], false, $context);
    }

    if ($raw === false || trim((string)$raw) === '') {
        return [
            'success' => false,
            'error' => 'turnstile_empty_response',
        ];
    }

    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        return [
            'success' => false,
            'error' => 'turnstile_invalid_json',
        ];
    }

    return $data;
}

function rate_identifier(string $mode): string
{
    $mode = strtolower(trim($mode));
    $ip = client_ip();

    if ($mode === 'ip') {
        return 'ip:' . $ip;
    }

    if ($mode === 'api_key') {
        $key = (string)($_SERVER['HTTP_X_API_KEY'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '');
        return $key !== '' ? 'api_key:' . hash('sha256', $key) : 'ip:' . $ip;
    }

    if ($mode === 'session' || $mode === 'client') {
        if (session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
            return 'session:' . hash('sha256', session_id());
        }

        $cookieName = (string)((rate_limit_config()['identity']['client_cookie'] ?? 'tw_client_id'));
        $clientId = is_string($_COOKIE[$cookieName] ?? null) ? (string)$_COOKIE[$cookieName] : '';
        if ($clientId !== '' && preg_match('/^[A-Za-z0-9._:-]{16,128}$/', $clientId) === 1) {
            return 'client:' . hash('sha256', $clientId);
        }
    }

    if ($mode === 'user') {
        $userId = $_SESSION['user_id'] ?? $_SESSION['uid'] ?? null;
        if (is_scalar($userId) && (string)$userId !== '') {
            return 'user:' . hash('sha256', (string)$userId);
        }
    }

    return 'ip:' . $ip;
}

function rate_policy_config(string|array $policy): array
{
    if (is_array($policy)) {
        $name = (string)($policy['name'] ?? 'custom');
        $cfg = $policy;
    } else {
        $rate = rate_limit_config();
        $name = $policy !== '' ? $policy : (string)$rate['default_policy'];
        $policies = is_array($rate['policies'] ?? null) ? $rate['policies'] : [];
        $cfg = is_array($policies[$name] ?? null) ? $policies[$name] : [];
    }

    return array_merge([
        'name' => $name,
        'enabled' => true,
        'type' => 'token_bucket',
        'identifier' => 'client',
        'capacity' => 120,
        'refill_per_sec' => 2.0,
        'cost' => 1,
        'window_sec' => 60,
        'max_requests' => 120,
        'on_limit' => 'reject',
    ], $cfg);
}

function rate_state_key(string $policyName, string $identifier, string $suffix = ''): string
{
    return hash('sha256', $policyName . '|' . $identifier . '|' . $suffix);
}

function rate_check_token_bucket(array $policy, string $identifier): array
{
    $capacity = max(1.0, (float)$policy['capacity']);
    $refillPerSec = max(0.0, (float)$policy['refill_per_sec']);
    $cost = max(0.001, (float)$policy['cost']);
    $now = microtime(true);
    $name = (string)$policy['name'];
    $path = runtime_path('rate_limit', 'bucket_' . rate_state_key($name, $identifier) . '.json');
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return [
            'allowed' => true,
            'remaining' => $capacity,
            'retry_after' => 0,
            'reset_at' => (int)$now,
            'limit' => $capacity,
            'storage_error' => true,
        ];
    }

    flock($fp, LOCK_EX);
    rewind($fp);
    $raw = stream_get_contents($fp);
    $state = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    if (!is_array($state)) {
        $state = [];
    }

    $tokens = isset($state['tokens']) ? (float)$state['tokens'] : $capacity;
    $updatedAt = isset($state['updated_at']) ? (float)$state['updated_at'] : $now;
    $elapsed = max(0.0, $now - $updatedAt);
    $tokens = min($capacity, $tokens + ($elapsed * $refillPerSec));
    $allowed = $tokens >= $cost;
    if ($allowed) {
        $tokens -= $cost;
    }

    $retryAfter = 0;
    if (!$allowed) {
        $missing = max(0.0, $cost - $tokens);
        $retryAfter = $refillPerSec > 0 ? max(1, (int)ceil($missing / $refillPerSec)) : (int)$policy['window_sec'];
    }

    $state = [
        'tokens' => $tokens,
        'updated_at' => $now,
        'policy' => $name,
        'identifier_hash' => hash('sha256', $identifier),
    ];
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return [
        'allowed' => $allowed,
        'remaining' => max(0, (int)floor($tokens)),
        'retry_after' => $retryAfter,
        'reset_at' => (int)ceil($now + ($refillPerSec > 0 ? (($capacity - $tokens) / $refillPerSec) : (int)$policy['window_sec'])),
        'limit' => (int)$capacity,
    ];
}

function rate_check_fixed_window(array $policy, string $identifier): array
{
    $windowSec = max(1, (int)$policy['window_sec']);
    $maxRequests = max(1, (int)$policy['max_requests']);
    $now = time();
    $windowStart = intdiv($now, $windowSec) * $windowSec;
    $name = (string)$policy['name'];
    $path = runtime_path('rate_limit', 'window_' . rate_state_key($name, $identifier, (string)$windowStart) . '.json');
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return [
            'allowed' => true,
            'remaining' => $maxRequests,
            'retry_after' => 0,
            'reset_at' => $windowStart + $windowSec,
            'limit' => $maxRequests,
            'storage_error' => true,
        ];
    }

    flock($fp, LOCK_EX);
    rewind($fp);
    $raw = stream_get_contents($fp);
    $state = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    if (!is_array($state) || (int)($state['window_start'] ?? 0) !== $windowStart) {
        $state = [
            'window_start' => $windowStart,
            'count' => 0,
            'policy' => $name,
            'identifier_hash' => hash('sha256', $identifier),
        ];
    }

    $state['count'] = (int)$state['count'] + 1;
    $allowed = $state['count'] <= $maxRequests;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return [
        'allowed' => $allowed,
        'remaining' => max(0, $maxRequests - (int)$state['count']),
        'retry_after' => $allowed ? 0 : max(1, ($windowStart + $windowSec) - $now),
        'reset_at' => $windowStart + $windowSec,
        'limit' => $maxRequests,
    ];
}

function rate_limit_check(array $policy): array
{
    $identifier = rate_identifier((string)$policy['identifier']);
    $type = strtolower((string)$policy['type']);
    $decision = $type === 'fixed_window'
        ? rate_check_fixed_window($policy, $identifier)
        : rate_check_token_bucket($policy, $identifier);

    $decision['policy'] = (string)$policy['name'];
    $decision['identifier_type'] = (string)$policy['identifier'];
    return $decision;
}

function respond_rate_limited(array $policy, array $decision): void
{
    $retryAfter = max(1, (int)($decision['retry_after'] ?? 1));
    $headers = [
        'Retry-After' => (string)$retryAfter,
        'X-RateLimit-Limit' => (string)($decision['limit'] ?? 0),
        'X-RateLimit-Remaining' => (string)($decision['remaining'] ?? 0),
        'X-RateLimit-Reset' => (string)($decision['reset_at'] ?? (time() + $retryAfter)),
    ];

    log_event('rate_limit', 'rate_limited', [
        'level' => 'notice',
        'policy' => $decision['policy'] ?? $policy['name'],
        'identifier_type' => $decision['identifier_type'] ?? $policy['identifier'],
        'retry_after' => $retryAfter,
        'path' => request_path(),
    ]);

    if (($policy['on_limit'] ?? 'reject') === 'turnstile') {
        $turnstile = turnstile_config();
        if ($turnstile['enabled'] && $turnstile['public_token'] !== '') {
            \ShTools\http::response_http(403, [
                'status' => false,
                'code' => 'TURNSTILE_REQUIRED',
                'msg' => 'Human verification required.',
                'sitekey' => $turnstile['public_token'],
                'request_id' => request_id(),
            ], true, $headers);
            exit;
        }
    }

    \ShTools\http::response_http(429, [
        'status' => false,
        'code' => 'RATE_LIMITED',
        'msg' => 'Too Many Requests',
        'retry_after' => $retryAfter,
        'request_id' => request_id(),
    ], true, $headers);
    exit;
}

function enforce_route_rate_limit(string|bool|array|null $policy = null): void
{
    $rate = rate_limit_config();
    if (!$rate['enabled']) {
        return;
    }

    if ($policy === false || $policy === null || $policy === 'none') {
        return;
    }

    $policyName = is_string($policy) && $policy !== '' ? $policy : (string)$rate['default_policy'];
    $policyConfig = rate_policy_config(is_array($policy) ? $policy : $policyName);
    if (($policyConfig['enabled'] ?? true) === false) {
        return;
    }

    $decision = rate_limit_check($policyConfig);
    if (!($decision['allowed'] ?? true)) {
        respond_rate_limited($policyConfig, $decision);
    }
}

final class RateProtectedCallable
{
    private mixed $policy;
    private mixed $handler;

    public function __construct(mixed $policy, callable $handler)
    {
        $this->policy = $policy;
        $this->handler = $handler;
    }

    public function policy(): mixed
    {
        return $this->policy;
    }

    public function handler(): callable
    {
        return $this->handler;
    }

    public function __invoke(): void
    {
        ($this->handler)();
    }
}

function rate_protected(mixed $policy, ?callable $handler = null): RateProtectedCallable
{
    if ($handler === null && is_callable($policy) && !is_string($policy)) {
        $handler = $policy;
        $policy = rate_limit_config()['default_policy'] ?? 'default';
    }

    if ($handler === null) {
        throw new \InvalidArgumentException('rate_protected() requires a callable handler.');
    }

    return new RateProtectedCallable($policy, $handler);
}

function invoke_route_handler(callable $handler, object $router): void
{
    if ($handler instanceof \Closure) {
        $bound = $handler->bindTo($router, $router::class);
        $bound();
        return;
    }

    $handler();
}

final class RateAwareRouter
{
    public function __construct(private \ShTools\Router $router)
    {
    }

    private function wrap(callable $handler): \Closure
    {
        $policy = rate_limit_config()['default_policy'] ?? 'default';
        if ($handler instanceof RateProtectedCallable) {
            $policy = $handler->policy();
            $handler = $handler->handler();
        }

        return function() use ($policy, $handler): void {
            enforce_route_rate_limit($policy);
            invoke_route_handler($handler, $this);
        };
    }

    public function get(string $path, callable $fn): self { $this->router->get($path, $this->wrap($fn)); return $this; }
    public function post(string $path, callable $fn): self { $this->router->post($path, $this->wrap($fn)); return $this; }
    public function put(string $path, callable $fn): self { $this->router->put($path, $this->wrap($fn)); return $this; }
    public function patch(string $path, callable $fn): self { $this->router->patch($path, $this->wrap($fn)); return $this; }
    public function delete(string $path, callable $fn): self { $this->router->delete($path, $this->wrap($fn)); return $this; }
    public function options(string $path, callable $fn): self { $this->router->options($path, $this->wrap($fn)); return $this; }
    public function head(string $path, callable $fn): self { $this->router->head($path, $this->wrap($fn)); return $this; }
    public function any(string $path, callable $fn): self { $this->router->any($path, $this->wrap($fn)); return $this; }
    public function dispatch(): void { $this->router->dispatch(); }
    public function raw_router(): \ShTools\Router { return $this->router; }

    public function __call(string $name, array $arguments): mixed
    {
        $result = $this->router->{$name}(...$arguments);
        return $result === $this->router ? $this : $result;
    }
}

function make_api_router(string $errorLog, array $opt = []): RateAwareRouter
{
    return new RateAwareRouter(make_router($errorLog, $opt));
}

function abuse_identifier(): string
{
    return 'ip:' . client_ip();
}

function abuse_state_path(string $prefix, string $identifier): string
{
    return runtime_path('abuse', $prefix . '_' . hash('sha256', $identifier) . '.json');
}

function ban_identifier(string $identifier, int $seconds, string $reason = 'manual'): void
{
    $seconds = max(1, $seconds);
    $path = abuse_state_path('ban', $identifier);
    write_runtime_json($path, [
        'identifier_hash' => hash('sha256', $identifier),
        'reason' => $reason,
        'until' => time() + $seconds,
        'created_at' => time(),
    ]);

    log_event('security', 'abuse_ban_created', [
        'level' => 'warning',
        'identifier_type' => str_contains($identifier, ':') ? strtok($identifier, ':') : 'custom',
        'reason' => $reason,
        'seconds' => $seconds,
    ]);
}

function ban_ip(string $ip, int $seconds, string $reason = 'manual'): void
{
    ban_identifier('ip:' . $ip, $seconds, $reason);
}

function current_ban_status(?string $identifier = null): ?array
{
    $identifier = $identifier ?? abuse_identifier();
    $path = abuse_state_path('ban', $identifier);
    $state = read_runtime_json($path);
    if (empty($state)) {
        return null;
    }

    $until = (int)($state['until'] ?? 0);
    if ($until <= time()) {
        return null;
    }

    $state['retry_after'] = max(1, $until - time());
    return $state;
}

function hard_abuse_config(): array
{
    $rate = rate_limit_config();
    $cfg = is_array($rate['hard_abuse'] ?? null) ? $rate['hard_abuse'] : [];

    return array_merge([
        'enabled' => true,
        'block_status' => 403,
        'auto_ban' => true,
        'ban_seconds' => 86400,
        'ban_score_threshold' => 100,
        'score_decay_half_life_sec' => 900,
        'suspicious_path_score' => 100,
        'block_suspicious_paths' => true,
        'suspicious_path_needles' => [
            '/.env',
            '/.git',
            '/wp-admin',
            '/phpmyadmin',
            '../',
            '%2e%2e',
        ],
    ], $cfg);
}

function record_abuse_event(string $event, int $score, array $context = []): array
{
    $cfg = hard_abuse_config();
    $identifier = abuse_identifier();
    $path = abuse_state_path('score', $identifier);
    $now = time();
    $state = read_runtime_json($path);
    $oldScore = (float)($state['score'] ?? 0);
    $lastAt = (int)($state['updated_at'] ?? $now);
    $halfLife = max(60, (int)$cfg['score_decay_half_life_sec']);
    $elapsed = max(0, $now - $lastAt);
    $decayed = $oldScore * (0.5 ** ($elapsed / $halfLife));
    $newScore = $decayed + max(0, $score);

    $state = [
        'identifier_hash' => hash('sha256', $identifier),
        'score' => $newScore,
        'updated_at' => $now,
        'last_event' => $event,
    ];
    write_runtime_json($path, $state);

    log_event('security', 'abuse_score_changed', array_merge([
        'level' => $newScore >= (float)$cfg['ban_score_threshold'] ? 'warning' : 'notice',
        'event_name' => $event,
        'score_added' => $score,
        'score' => round($newScore, 3),
    ], $context));

    if (($cfg['auto_ban'] ?? true) === true && $newScore >= (float)$cfg['ban_score_threshold']) {
        ban_identifier($identifier, (int)$cfg['ban_seconds'], $event);
    }

    return $state;
}

function enforce_hard_abuse_gate(): void
{
    $rate = rate_limit_config();
    if (!$rate['enabled']) {
        return;
    }

    $cfg = hard_abuse_config();
    if (!($cfg['enabled'] ?? true)) {
        return;
    }

    $ban = current_ban_status();
    if ($ban !== null) {
        $retryAfter = (int)$ban['retry_after'];
        \ShTools\http::response_http((int)$cfg['block_status'], [
            'status' => false,
            'code' => 'TEMPORARILY_BLOCKED',
            'msg' => 'Request temporarily blocked.',
            'retry_after' => $retryAfter,
            'request_id' => request_id(),
        ], true, ['Retry-After' => (string)$retryAfter]);
        exit;
    }

    $path = strtolower(rawurldecode(request_path()));
    $needles = is_array($cfg['suspicious_path_needles'] ?? null) ? $cfg['suspicious_path_needles'] : [];
    foreach ($needles as $needle) {
        $needle = strtolower((string)$needle);
        if ($needle !== '' && str_contains($path, $needle)) {
            record_abuse_event('suspicious_path', (int)$cfg['suspicious_path_score'], [
                'path' => request_path(),
                'needle' => $needle,
            ]);
            if (($cfg['block_suspicious_paths'] ?? true) === true) {
                \ShTools\http::response_http((int)$cfg['block_status'], [
                    'status' => false,
                    'code' => 'FORBIDDEN',
                    'msg' => 'Forbidden',
                    'request_id' => request_id(),
                ], true);
                exit;
            }
            return;
        }
    }
}

function create_upload_session(string $ownerId, array $meta = [], int $ttl = 3600): array
{
    $uploadId = date('Ymd') . '-' . bin2hex(random_bytes(16));
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $secret = (string)(config()['app_key'] ?? root_path());
    $tokenHash = hash_hmac('sha256', $token, $secret);
    $ttl = max(60, $ttl);

    $state = [
        'upload_id' => $uploadId,
        'token_hash' => $tokenHash,
        'owner_hash' => hash('sha256', $ownerId),
        'status' => 'active',
        'created_at' => time(),
        'expires_at' => time() + $ttl,
        'meta' => sanitize_context($meta),
    ];
    write_runtime_json(runtime_path('upload_sessions', $uploadId . '.json'), $state);

    log_event('upload', 'upload_session_created', [
        'upload_id' => $uploadId,
        'owner_hash' => $state['owner_hash'],
        'expires_at' => $state['expires_at'],
    ]);

    return [
        'upload_id' => $uploadId,
        'upload_token' => $token,
        'expires_at' => $state['expires_at'],
    ];
}

function verify_upload_session(string $uploadId, string $token, ?string $ownerId = null): ?array
{
    if (preg_match('/^[A-Za-z0-9._:-]{8,128}$/', $uploadId) !== 1 || $token === '') {
        return null;
    }

    $state = read_runtime_json(runtime_path('upload_sessions', $uploadId . '.json'));
    if (($state['status'] ?? '') !== 'active' || (int)($state['expires_at'] ?? 0) <= time()) {
        return null;
    }

    if ($ownerId !== null && hash('sha256', $ownerId) !== (string)($state['owner_hash'] ?? '')) {
        return null;
    }

    $secret = (string)(config()['app_key'] ?? root_path());
    $tokenHash = hash_hmac('sha256', $token, $secret);
    if (!hash_equals((string)($state['token_hash'] ?? ''), $tokenHash)) {
        record_abuse_event('invalid_upload_token', 20, ['upload_id' => $uploadId]);
        return null;
    }

    return $state;
}

function close_upload_session(string $uploadId, string $status = 'completed'): void
{
    $state = read_runtime_json(runtime_path('upload_sessions', $uploadId . '.json'));
    if (empty($state)) {
        return;
    }

    $state['status'] = in_array($status, ['completed', 'aborted', 'expired'], true) ? $status : 'closed';
    $state['closed_at'] = time();
    write_runtime_json(runtime_path('upload_sessions', $uploadId . '.json'), $state);
    log_event('upload', 'upload_session_closed', [
        'upload_id' => $uploadId,
        'status' => $state['status'],
    ]);
}
