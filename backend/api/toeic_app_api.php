<?php
declare(strict_types=1);

namespace toeic_app_api;

function body(): array
{
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''));
    $expectsJson = str_contains($contentType, 'application/json') || str_contains($contentType, '+json');
    $json = \ShTools\request::json();
    if ($expectsJson || !empty($json)) {
        return $json;
    }

    $post = \ShTools\request::post();
    return is_array($post) ? $post : [];
}

function respond(int $code, array $payload): void
{
    if (!isset($payload['request_id'])) {
        $payload['request_id'] = \ApiBootstrap\request_id();
    }
    \ShTools\http::response_http($code, $payload, true);
}

function ok(array $data = [], string $msg = 'success'): void
{
    respond(200, ['status' => true, 'msg' => $msg, 'data' => $data]);
}

function fail(int $code, string $msg, string $errorCode = ''): void
{
    $payload = ['status' => false, 'msg' => $msg];
    if ($errorCode !== '') {
        $payload['code'] = $errorCode;
    }
    respond($code, $payload);
}

function str_value(array $data, string $key, string $default = ''): string
{
    $value = $data[$key] ?? $default;
    if (is_array($value) || is_object($value)) {
        return $default;
    }
    return trim((string)$value);
}

function nullable_str(array $data, string $key, int $max = 255): ?string
{
    if (!array_key_exists($key, $data)) {
        return null;
    }
    $value = trim((string)$data[$key]);
    if ($value === '') {
        return null;
    }
    return mb_substr($value, 0, $max);
}

function int_value(mixed $value, int $default, int $min, int $max): int
{
    if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
        return $default;
    }
    return min($max, max($min, (int)$value));
}

function required_positive_int(mixed $value, string $field, string $errorCode): int
{
    if (!is_scalar($value)) {
        fail(400, "Invalid {$field}", $errorCode);
    }
    $raw = trim((string)$value);
    $max = (string)PHP_INT_MAX;
    if (
        !preg_match('/^[1-9]\d*$/', $raw)
        || strlen($raw) > strlen($max)
        || (strlen($raw) === strlen($max) && strcmp($raw, $max) > 0)
    ) {
        fail(400, "Invalid {$field}", $errorCode);
    }
    $id = (int)$raw;
    if ($id <= 0) {
        fail(400, "Invalid {$field}", $errorCode);
    }
    return $id;
}

function resolve_insert_id(
    \ApiBootstrap\ManagedSql $sql,
    string $fallbackSql,
    array $params,
    ?string $types,
    string $errorMessage
): int {
    $id = (int)$sql->get_last_insert_id();
    if ($id <= 0) {
        $rows = $sql->select($fallbackSql, $params, $types);
        $id = (int)($rows[0]['id'] ?? 0);
    }
    if ($id <= 0) {
        throw new \RuntimeException($errorMessage);
    }
    return $id;
}

function bool_value(mixed $value, bool $default = false): bool
{
    if (is_bool($value)) return $value;
    if (is_int($value)) return $value !== 0;
    if (!is_string($value)) return $default;
    $v = strtolower(trim($value));
    if (in_array($v, ['1', 'true', 'yes', 'on'], true)) return true;
    if (in_array($v, ['0', 'false', 'no', 'off'], true)) return false;
    return $default;
}

function current_sql(): \ApiBootstrap\ManagedSql
{
    [, , $sql] = \ApiBootstrap\app();
    return $sql;
}

function require_sql(): \ApiBootstrap\ManagedSql
{
    $sql = current_sql();
    if (!$sql->is_available()) {
        fail(503, 'Database is unavailable', 'DB_UNAVAILABLE');
    }
    return $sql;
}

function token_hash(string $token): string
{
    return hash_hmac('sha256', $token, \ApiBootstrap\app_secret());
}

function session_ttl_seconds(): int
{
    $config = \ApiBootstrap\config();
    $auth = is_array($config['auth'] ?? null) ? $config['auth'] : [];
    return max(3600, (int)($auth['access_token_ttl'] ?? 2592000));
}

function public_user(array $row): array
{
    return [
        'id' => (int)$row['id'],
        'account' => (string)$row['account'],
        'email' => (string)$row['email'],
        'name' => (string)$row['name'],
        'email_verified_at' => $row['email_verified_at'] ?? null,
        'status' => (string)$row['status'],
        'created_at' => $row['created_at'] ?? null,
        'updated_at' => $row['updated_at'] ?? null,
    ];
}

function create_session_with_sql(\ApiBootstrap\ManagedSql $sql, int $userId, ?string $deviceId, ?string $deviceName): array
{
    $token = \ApiBootstrap\random_url_token(32);
    $ttl = session_ttl_seconds();
    $hash = token_hash($token);
    $ip = \ApiBootstrap\client_ip();
    $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $ok = $sql->execute_sql(
        "INSERT INTO app_user_sessions
            (user_id, token_hash, device_id, device_name, ip_address, user_agent, created_at, last_seen_at, expires_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), DATE_ADD(NOW(), INTERVAL {$ttl} SECOND))",
        [$userId, $hash, $deviceId, $deviceName, $ip, $ua]
    );
    if ($ok !== true) {
        throw new \RuntimeException('failed to create session');
    }

    $sessionId = resolve_insert_id(
        $sql,
        'SELECT id FROM app_user_sessions WHERE token_hash = ? LIMIT 1',
        [$hash],
        's',
        'failed to resolve session id'
    );

    return [
        'session_id' => $sessionId,
        'access_token' => $token,
        'expires_in' => $ttl,
        'expires_at' => date('c', time() + $ttl),
    ];
}

function create_session(int $userId, ?string $deviceId, ?string $deviceName): array
{
    try {
        return create_session_with_sql(require_sql(), $userId, $deviceId, $deviceName);
    } catch (\Throwable $e) {
        \ApiBootstrap\log_event('error', 'session_create_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        fail(500, 'Failed to create session', 'SESSION_CREATE_FAILED');
    }
}

function current_auth(): array
{
    $authorization = (string)(\ShTools\request::header('Authorization') ?? '');
    if (!preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $m)) {
        fail(401, 'Missing bearer token', 'AUTH_REQUIRED');
    }

    $hash = token_hash(trim($m[1]));
    $sql = require_sql();
    $rows = $sql->select(
        "SELECT
            s.id AS session_id, s.device_id, s.device_name, s.created_at AS session_created_at,
            s.last_seen_at, s.expires_at, u.*
         FROM app_user_sessions s
         INNER JOIN app_users u ON u.id = s.user_id
         WHERE s.token_hash = ?
           AND s.revoked_at IS NULL
           AND s.expires_at > NOW()
           AND u.status = 'active'
         LIMIT 1",
        [$hash],
        's'
    );

    if (empty($rows)) {
        fail(401, 'Invalid or expired token', 'AUTH_INVALID');
    }

    $row = $rows[0];
    $sql->execute_sql('UPDATE app_user_sessions SET last_seen_at = NOW() WHERE id = ?', [(int)$row['session_id']], 'i');
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['user_id'] = (int)$row['id'];
        $_SESSION['uid'] = (int)$row['id'];
    }

    return [
        'user' => public_user($row),
        'session' => [
            'id' => (int)$row['session_id'],
            'device_id' => $row['device_id'],
            'device_name' => $row['device_name'],
            'created_at' => $row['session_created_at'],
            'last_seen_at' => $row['last_seen_at'],
            'expires_at' => $row['expires_at'],
        ],
    ];
}

function auth_register(): void
{
    $config = \ApiBootstrap\config();
    if (($config['can_register_by_self'] ?? false) !== true) {
        fail(403, 'Self registration is disabled', 'REGISTER_DISABLED');
    }

    $data = body();
    $account = str_value($data, 'account');
    $password = (string)($data['password'] ?? '');
    $name = str_value($data, 'name');
    $email = strtolower(str_value($data, 'email'));
    $deviceId = nullable_str($data, 'device_id', 128);
    $deviceName = nullable_str($data, 'device_name', 128);

    if (!preg_match('/^[A-Za-z0-9_.-]{4,64}$/', $account)) {
        fail(400, 'Invalid account', 'INVALID_ACCOUNT');
    }
    if (strlen($password) < 8 || strlen($password) > 256) {
        fail(400, 'Password length must be 8-256', 'INVALID_PASSWORD');
    }
    if ($name === '' || mb_strlen($name) > 100) {
        fail(400, 'Invalid name', 'INVALID_NAME');
    }
    if (!\ShTools\validate::is_email_valid($email, true)) {
        fail(400, 'Invalid email', 'INVALID_EMAIL');
    }

    $sql = require_sql();
    $exists = $sql->select(
        'SELECT id FROM app_users WHERE account = ? OR email = ? LIMIT 1',
        [$account, $email],
        'ss'
    );
    if (!empty($exists)) {
        fail(409, 'Account or email already exists', 'USER_EXISTS');
    }

    $hash = \ShTools\secure::hash_password($password, \ApiBootstrap\app_secret());
    $sql->begin();
    try {
        $created = $sql->execute_sql(
            'INSERT INTO app_users (account, email, name, password_hash, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$account, $email, $name, $hash],
            'ssss'
        );
        if ($created !== true) {
            throw new \RuntimeException('failed to create user');
        }

        $user = $sql->select('SELECT * FROM app_users WHERE account = ? LIMIT 1', [$account], 's')[0] ?? null;
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            throw new \RuntimeException('created user not found');
        }
        $userId = (int)$user['id'];

        $preferencesCreated = $sql->execute_sql('INSERT INTO user_preferences (user_id, updated_at) VALUES (?, NOW())', [$userId], 'i');
        if ($preferencesCreated !== true) {
            throw new \RuntimeException('failed to create user preferences');
        }

        $session = create_session_with_sql($sql, $userId, $deviceId, $deviceName);
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        \ApiBootstrap\log_event('error', 'register_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        fail(500, 'Registration failed', 'REGISTER_FAILED');
    }

    ok(['user' => public_user($user), 'auth' => $session], 'registered');
}

function auth_login(): void
{
    $data = body();
    $account = str_value($data, 'account');
    $password = (string)($data['password'] ?? '');
    $deviceId = nullable_str($data, 'device_id', 128);
    $deviceName = nullable_str($data, 'device_name', 128);

    if ($account === '' || $password === '') {
        fail(400, 'Account and password are required', 'INVALID_LOGIN_INPUT');
    }

    $sql = require_sql();
    $rows = $sql->select(
        "SELECT * FROM app_users WHERE (account = ? OR email = ?) AND status = 'active' LIMIT 1",
        [$account, strtolower($account)],
        'ss'
    );
    if (empty($rows) || !\ShTools\secure::verify_password($password, (string)$rows[0]['password_hash'], \ApiBootstrap\app_secret())) {
        fail(401, 'Invalid account or password', 'LOGIN_FAILED');
    }

    $user = $rows[0];
    if (\ShTools\secure::needs_rehash((string)$user['password_hash'])) {
        $newHash = \ShTools\secure::hash_password($password, \ApiBootstrap\app_secret());
        $sql->execute_sql('UPDATE app_users SET password_hash = ?, updated_at = NOW() WHERE id = ?', [$newHash, (int)$user['id']], 'si');
    }

    $session = create_session((int)$user['id'], $deviceId, $deviceName);
    ok(['user' => public_user($user), 'auth' => $session], 'logged_in');
}

function auth_status(): void
{
    ok(['logged_in' => true] + current_auth());
}

function auth_logout(): void
{
    $auth = current_auth();
    require_sql()->execute_sql('UPDATE app_user_sessions SET revoked_at = NOW() WHERE id = ?', [(int)$auth['session']['id']], 'i');
    ok([], 'logged_out');
}

function auth_logout_all(): void
{
    $auth = current_auth();
    $data = body();
    $keepCurrent = bool_value($data['keep_current'] ?? false);
    if ($keepCurrent) {
        require_sql()->execute_sql(
            'UPDATE app_user_sessions SET revoked_at = NOW() WHERE user_id = ? AND id <> ? AND revoked_at IS NULL',
            [(int)$auth['user']['id'], (int)$auth['session']['id']],
            'ii'
        );
    } else {
        require_sql()->execute_sql(
            'UPDATE app_user_sessions SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL',
            [(int)$auth['user']['id']],
            'i'
        );
    }
    ok([], 'logged_out_all');
}

function user_me_get(): void
{
    ok(['user' => current_auth()['user']]);
}

function user_me_update(): void
{
    $auth = current_auth();
    $data = body();
    $name = nullable_str($data, 'name', 100);
    $email = array_key_exists('email', $data) ? strtolower(str_value($data, 'email')) : null;

    if ($name === null && $email === null) {
        fail(400, 'No fields to update', 'NO_UPDATE_FIELDS');
    }
    if ($email !== null && !\ShTools\validate::is_email_valid($email, true)) {
        fail(400, 'Invalid email', 'INVALID_EMAIL');
    }

    $sql = require_sql();
    if ($email !== null) {
        $exists = $sql->select('SELECT id FROM app_users WHERE email = ? AND id <> ? LIMIT 1', [$email, (int)$auth['user']['id']], 'si');
        if (!empty($exists)) {
            fail(409, 'Email already exists', 'EMAIL_EXISTS');
        }
    }

    $sets = [];
    $params = [];
    $types = '';
    if ($name !== null) {
        $sets[] = 'name = ?';
        $params[] = $name;
        $types .= 's';
    }
    if ($email !== null) {
        $sets[] = 'email = ?';
        $sets[] = 'email_verified_at = NULL';
        $params[] = $email;
        $types .= 's';
    }
    $params[] = (int)$auth['user']['id'];
    $types .= 'i';
    $sql->execute_sql('UPDATE app_users SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = ?', $params, $types);
    $user = $sql->select('SELECT * FROM app_users WHERE id = ?', [(int)$auth['user']['id']], 'i')[0] ?? [];
    ok(['user' => public_user($user)], 'updated');
}

function user_password_update(): void
{
    $auth = current_auth();
    $data = body();
    $current = (string)($data['current_password'] ?? '');
    $new = (string)($data['new_password'] ?? '');
    if ($current === '' || strlen($new) < 8 || strlen($new) > 256) {
        fail(400, 'Invalid password input', 'INVALID_PASSWORD_INPUT');
    }

    $sql = require_sql();
    $user = $sql->select('SELECT * FROM app_users WHERE id = ?', [(int)$auth['user']['id']], 'i')[0] ?? null;
    if (!$user || !\ShTools\secure::verify_password($current, (string)$user['password_hash'], \ApiBootstrap\app_secret())) {
        fail(401, 'Current password is incorrect', 'PASSWORD_VERIFY_FAILED');
    }

    $hash = \ShTools\secure::hash_password($new, \ApiBootstrap\app_secret());
    $sql->execute_sql('UPDATE app_users SET password_hash = ?, updated_at = NOW() WHERE id = ?', [$hash, (int)$auth['user']['id']], 'si');
    if (bool_value($data['logout_other_devices'] ?? false)) {
        $sql->execute_sql(
            'UPDATE app_user_sessions SET revoked_at = NOW() WHERE user_id = ? AND id <> ? AND revoked_at IS NULL',
            [(int)$auth['user']['id'], (int)$auth['session']['id']],
            'ii'
        );
    }
    ok([], 'password_updated');
}

function preferences_get(): void
{
    $auth = current_auth();
    $rows = require_sql()->select('SELECT * FROM user_preferences WHERE user_id = ?', [(int)$auth['user']['id']], 'i');
    ok(['preferences' => $rows[0] ?? null]);
}

function preferences_update(): void
{
    $auth = current_auth();
    $data = body();
    $dailyGoal = int_value($data['daily_goal_minutes'] ?? 30, 30, 1, 1440);
    $notify = bool_value($data['notification_enabled'] ?? true, true) ? 1 : 0;
    $type = nullable_str($data, 'preferred_practice_type', 32);
    $level = nullable_str($data, 'learning_level', 32);
    $language = nullable_str($data, 'ui_language', 16) ?? 'zh-TW';

    $sql = require_sql();
    $sql->execute_sql(
        "INSERT INTO user_preferences
            (user_id, daily_goal_minutes, notification_enabled, preferred_practice_type, learning_level, ui_language, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
            daily_goal_minutes = VALUES(daily_goal_minutes),
            notification_enabled = VALUES(notification_enabled),
            preferred_practice_type = VALUES(preferred_practice_type),
            learning_level = VALUES(learning_level),
            ui_language = VALUES(ui_language),
            updated_at = NOW()",
        [(int)$auth['user']['id'], $dailyGoal, $notify, $type, $level, $language],
        null
    );
    preferences_get();
}

function user_devices_get(): void
{
    $auth = current_auth();
    $rows = require_sql()->select(
        "SELECT id, device_id, device_name, ip_address, user_agent, created_at, last_seen_at, expires_at,
                CASE WHEN id = ? THEN 1 ELSE 0 END AS is_current
         FROM app_user_sessions
         WHERE user_id = ? AND revoked_at IS NULL AND expires_at > NOW()
         ORDER BY last_seen_at DESC, created_at DESC",
        [(int)$auth['session']['id'], (int)$auth['user']['id']],
        'ii'
    );
    ok(['devices' => $rows]);
}

function user_device_revoke(): void
{
    $auth = current_auth();
    $data = body();
    $sessionId = required_positive_int($data['session_id'] ?? null, 'session_id', 'INVALID_SESSION_ID');
    $sql = require_sql();
    $rows = $sql->select(
        'SELECT id FROM app_user_sessions WHERE id = ? AND user_id = ? AND revoked_at IS NULL LIMIT 1',
        [$sessionId, (int)$auth['user']['id']],
        'ii'
    );
    if (empty($rows)) {
        fail(404, 'Device session not found', 'DEVICE_SESSION_NOT_FOUND');
    }
    $sql->execute_sql(
        'UPDATE app_user_sessions SET revoked_at = NOW() WHERE id = ? AND user_id = ?',
        [$sessionId, (int)$auth['user']['id']],
        'ii'
    );
    ok([], 'device_revoked');
}

function home_summary(): void
{
    $auth = current_auth();
    $sql = require_sql();
    $userId = (int)$auth['user']['id'];
    $week = $sql->select(
        'SELECT COALESCE(SUM(spent_seconds), 0) AS spent_seconds FROM study_time_logs WHERE user_id = ? AND logged_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)',
        [$userId],
        'i'
    )[0] ?? ['spent_seconds' => 0];
    $practice = $sql->select(
        "SELECT COALESCE(SUM(correct_count), 0) AS correct_count, COALESCE(SUM(total_count), 0) AS total_count
         FROM practice_attempts WHERE user_id = ? AND status = 'submitted' AND submitted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$userId],
        'i'
    )[0] ?? ['correct_count' => 0, 'total_count' => 0];
    $total = (int)$practice['total_count'];
    ok([
        'weekly_study_seconds' => (int)$week['spent_seconds'],
        'recent_accuracy' => $total > 0 ? round(((int)$practice['correct_count'] / $total) * 100, 2) : null,
        'today_task_progress' => null,
        'estimated_toeic_score' => null,
        'next_activity' => null,
    ]);
}

function study_heartbeat(): void
{
    $auth = current_auth();
    $data = body();
    $spent = int_value($data['spent_seconds'] ?? 0, 0, 1, 86400);
    $activity = nullable_str($data, 'activity_type', 32) ?? 'general';
    $startedAt = nullable_str($data, 'started_at', 32);
    require_sql()->execute_sql(
        'INSERT INTO study_time_logs (user_id, activity_type, spent_seconds, started_at, logged_at) VALUES (?, ?, ?, ?, NOW())',
        [(int)$auth['user']['id'], $activity, $spent, $startedAt]
    );
    ok([], 'study_time_recorded');
}

function vocabulary_set_payload(int $setId): array
{
    $rows = require_sql()->select(
        "SELECT w.id, w.word_en, w.word_zh, w.part_of_speech, w.difficulty
         FROM user_vocabulary_set_items i
         INNER JOIN vocabulary_words w ON w.id = i.word_id
         WHERE i.set_id = ?
         ORDER BY i.id",
        [$setId],
        'i'
    );
    return ['set_id' => $setId, 'words' => $rows];
}

function vocabulary_sets_create(): void
{
    $auth = current_auth();
    $data = body();
    $count = int_value($data['count'] ?? 10, 10, 1, 50);
    $force = bool_value($data['force_refresh'] ?? false);
    $sql = require_sql();
    $userId = (int)$auth['user']['id'];
    $sessionId = (int)$auth['session']['id'];

    if (!$force) {
        $current = $sql->select(
            "SELECT id FROM user_vocabulary_sets
             WHERE user_id = ? AND user_session_id = ? AND status = 'current'
             ORDER BY id DESC LIMIT 1",
            [$userId, $sessionId],
            'ii'
        );
        if (!empty($current)) {
            ok(vocabulary_set_payload((int)$current[0]['id']));
        }
    }

    $sql->execute_sql(
        "UPDATE user_vocabulary_sets SET status = 'archived' WHERE user_id = ? AND user_session_id = ? AND status = 'current'",
        [$userId, $sessionId],
        'ii'
    );
    $words = $sql->select(
        "SELECT w.id, w.word_en, w.word_zh, w.part_of_speech, w.difficulty
         FROM vocabulary_words w
         LEFT JOIN user_vocabulary_exposures e ON e.user_id = {$userId} AND e.word_id = w.id
         ORDER BY CASE WHEN e.word_id IS NULL THEN 0 ELSE 1 END, COALESCE(e.seen_count, 0), RAND()
         LIMIT {$count}"
    );
    if (empty($words)) {
        ok(['set_id' => null, 'words' => []], 'no_vocabulary_words');
    }

    $sql->begin();
    try {
        $sql->execute_sql(
            'INSERT INTO user_vocabulary_sets (user_id, user_session_id, status, created_at) VALUES (?, ?, ?, NOW())',
            [$userId, $sessionId, 'current'],
            'iis'
        );
        $setId = resolve_insert_id(
            $sql,
            "SELECT id FROM user_vocabulary_sets
             WHERE user_id = ? AND user_session_id = ? AND status = 'current'
             ORDER BY id DESC LIMIT 1",
            [$userId, $sessionId],
            'ii',
            'failed to resolve vocabulary set id'
        );
        foreach ($words as $word) {
            $wordId = (int)$word['id'];
            $sql->execute_sql('INSERT INTO user_vocabulary_set_items (set_id, word_id) VALUES (?, ?)', [$setId, $wordId], 'ii');
            $sql->execute_sql(
                "INSERT INTO user_vocabulary_exposures (user_id, word_id, first_seen_at, last_seen_at, seen_count)
                 VALUES (?, ?, NOW(), NOW(), 1)
                 ON DUPLICATE KEY UPDATE last_seen_at = NOW(), seen_count = seen_count + 1",
                [$userId, $wordId],
                'ii'
            );
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        fail(500, 'Failed to create vocabulary set', 'VOCAB_SET_FAILED');
    }

    ok(vocabulary_set_payload($setId));
}

function vocabulary_current(): void
{
    $auth = current_auth();
    $rows = require_sql()->select(
        "SELECT id FROM user_vocabulary_sets
         WHERE user_id = ? AND user_session_id = ? AND status = 'current'
         ORDER BY id DESC LIMIT 1",
        [(int)$auth['user']['id'], (int)$auth['session']['id']],
        'ii'
    );
    if (empty($rows)) {
        ok(['set_id' => null, 'words' => []]);
    }
    ok(vocabulary_set_payload((int)$rows[0]['id']));
}

function vocabulary_attempt_create(): void
{
    $auth = current_auth();
    $data = body();
    $count = int_value($data['count'] ?? 10, 10, 1, 50);
    $mode = nullable_str($data, 'mode', 32) ?? 'zh_to_en';
    $userId = (int)$auth['user']['id'];
    $sql = require_sql();
    $words = $sql->select(
        "SELECT w.id, w.word_en, w.word_zh
         FROM vocabulary_words w
         INNER JOIN user_vocabulary_exposures e ON e.word_id = w.id AND e.user_id = {$userId}
         ORDER BY RAND() LIMIT {$count}"
    );
    if (empty($words)) {
        $words = $sql->select("SELECT id, word_en, word_zh FROM vocabulary_words ORDER BY RAND() LIMIT {$count}");
    }
    if (empty($words)) {
        ok(['attempt_id' => null, 'questions' => []], 'no_vocabulary_words');
    }

    $sql->begin();
    try {
        $sql->execute_sql(
            'INSERT INTO vocabulary_attempts (user_id, mode, status, started_at, total_count) VALUES (?, ?, ?, NOW(), ?)',
            [$userId, $mode, 'in_progress', count($words)],
            'issi'
        );
        $attemptId = resolve_insert_id(
            $sql,
            "SELECT id FROM vocabulary_attempts
             WHERE user_id = ? AND mode = ? AND status = 'in_progress' AND total_count = ?
             ORDER BY id DESC LIMIT 1",
            [$userId, $mode, count($words)],
            'isi',
            'failed to resolve vocabulary attempt id'
        );
        foreach ($words as $word) {
            $sql->execute_sql(
                'INSERT INTO vocabulary_attempt_items (attempt_id, word_id, prompt, correct_answer) VALUES (?, ?, ?, ?)',
                [$attemptId, (int)$word['id'], (string)$word['word_zh'], (string)$word['word_en']],
                'iiss'
            );
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        fail(500, 'Failed to create vocabulary attempt', 'VOCAB_ATTEMPT_FAILED');
    }

    $questions = array_map(static fn(array $w): array => [
        'word_id' => (int)$w['id'],
        'prompt' => (string)$w['word_zh'],
        'mode' => $mode,
    ], $words);
    ok(['attempt_id' => $attemptId, 'questions' => $questions]);
}

function vocabulary_attempt_submit(): void
{
    $auth = current_auth();
    $data = body();
    $attemptId = required_positive_int($data['attempt_id'] ?? null, 'attempt_id', 'INVALID_ATTEMPT_ID');
    $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
    $sql = require_sql();
    $attempt = $sql->select(
        "SELECT * FROM vocabulary_attempts WHERE id = ? AND user_id = ? AND status = 'in_progress'",
        [$attemptId, (int)$auth['user']['id']],
        'ii'
    );
    if (empty($attempt)) {
        fail(404, 'Attempt not found', 'ATTEMPT_NOT_FOUND');
    }

    $answerMap = [];
    foreach ($answers as $answer) {
        if (is_array($answer)) {
            $answerMap[(int)($answer['word_id'] ?? 0)] = trim((string)($answer['answer'] ?? ''));
        }
    }

    $items = $sql->select('SELECT * FROM vocabulary_attempt_items WHERE attempt_id = ?', [$attemptId], 'i');
    $results = [];
    $correct = 0;
    foreach ($items as $item) {
        $wordId = (int)$item['word_id'];
        $userAnswer = $answerMap[$wordId] ?? '';
        $isCorrect = strtolower(trim($userAnswer)) === strtolower(trim((string)$item['correct_answer']));
        if ($isCorrect) $correct++;
        $sql->execute_sql(
            'UPDATE vocabulary_attempt_items SET user_answer = ?, is_correct = ?, answered_at = NOW() WHERE id = ?',
            [$userAnswer, $isCorrect ? 1 : 0, (int)$item['id']],
            'sii'
        );
        $results[] = [
            'word_id' => $wordId,
            'is_correct' => $isCorrect,
            'user_answer' => $userAnswer,
            'correct_answer' => (string)$item['correct_answer'],
        ];
    }
    $sql->execute_sql(
        "UPDATE vocabulary_attempts SET status = 'submitted', submitted_at = NOW(), correct_count = ?, total_count = ? WHERE id = ?",
        [$correct, count($items), $attemptId],
        'iii'
    );
    $review = $sql->select(
        "SELECT COUNT(*) AS review_count
         FROM vocabulary_attempt_items i
         INNER JOIN user_vocabulary_exposures e ON e.word_id = i.word_id AND e.user_id = ?
         WHERE i.attempt_id = ?
           AND (DATE(e.first_seen_at) < CURRENT_DATE OR e.seen_count > 1)",
        [(int)$auth['user']['id'], $attemptId],
        'ii'
    )[0]['review_count'] ?? 0;
    \toeic_daily_task_api\record_activity_safe(
        (int)$auth['user']['id'],
        'vocabulary',
        'vocabulary_attempt',
        (string)$attemptId,
        count($items),
        (int)$review,
        $correct,
        count($items)
    );
    ok(['attempt_id' => $attemptId, 'correct_count' => $correct, 'total_count' => count($items), 'results' => $results], 'submitted');
}

function reading_articles(): void
{
    current_auth();
    $page = int_value(\ShTools\request::get('page', 1), 1, 1, 9999);
    $perPage = int_value(\ShTools\request::get('per_page', 20), 20, 1, 100);
    $offset = ($page - 1) * $perPage;
    $difficulty = trim((string)\ShTools\request::get('difficulty', ''));
    $category = trim((string)\ShTools\request::get('category', ''));
    $where = [];
    $params = [];
    $types = '';
    if ($difficulty !== '') {
        $where[] = 'difficulty = ?';
        $params[] = $difficulty;
        $types .= 's';
    }
    if ($category !== '') {
        $where[] = 'category = ?';
        $params[] = $category;
        $types .= 's';
    }
    $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
    $rows = require_sql()->select(
        "SELECT id, title, image_path, difficulty, category, created_at FROM reading_articles {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}",
        $params,
        $types
    );
    $rows = array_map(static fn(array $row): array => decorate_reading_article($row), $rows);
    ok(['page' => $page, 'per_page' => $perPage, 'items' => $rows]);
}

function reading_article(array $tail = []): void
{
    current_auth();
    $articleId = required_positive_int($tail[0] ?? \ShTools\request::get('article_id', null), 'article_id', 'INVALID_ARTICLE_ID');
    $sql = require_sql();
    $rows = $sql->select('SELECT * FROM reading_articles WHERE id = ?', [$articleId], 'i');
    if (empty($rows)) {
        fail(404, 'Article not found', 'ARTICLE_NOT_FOUND');
    }
    $vocab = $sql->select(
        "SELECT w.id, w.word_en, w.word_zh
         FROM reading_article_vocab rv
         INNER JOIN vocabulary_words w ON w.id = rv.word_id
         WHERE rv.article_id = ?",
        [$articleId],
        'i'
    );
    ok(['article' => decorate_reading_article($rows[0]), 'vocabulary' => $vocab]);
}

function reading_progress_save(): void
{
    $auth = current_auth();
    $data = body();
    $articleId = required_positive_int($data['article_id'] ?? null, 'article_id', 'INVALID_ARTICLE_ID');
    $spent = int_value($data['spent_seconds'] ?? 0, 0, 0, 86400);
    $completed = bool_value($data['completed'] ?? false) ? 1 : 0;
    $sql = require_sql();
    $exists = $sql->select(
        'SELECT id FROM reading_articles WHERE id = ? LIMIT 1',
        [$articleId],
        'i'
    );
    if (empty($exists)) {
        fail(404, 'Article not found', 'ARTICLE_NOT_FOUND');
    }
    $sql->execute_sql(
        "INSERT INTO reading_progress
            (user_id, article_id, spent_seconds, completed, first_read_at, last_read_at, completed_at)
         VALUES (?, ?, ?, ?, NOW(), NOW(), IF(? = 1, NOW(), NULL))
         ON DUPLICATE KEY UPDATE
            spent_seconds = spent_seconds + VALUES(spent_seconds),
            completed = GREATEST(completed, VALUES(completed)),
            last_read_at = NOW(),
            completed_at = IF(VALUES(completed) = 1, COALESCE(completed_at, NOW()), completed_at)",
        [(int)$auth['user']['id'], $articleId, $spent, $completed, $completed],
        'iiiii'
    );
    if ($completed === 1) {
        \toeic_daily_task_api\record_activity_safe(
            (int)$auth['user']['id'],
            'reading',
            'reading_article',
            (string)$articleId,
            1
        );
    }
    ok([], 'reading_progress_saved');
}

function question_options(string $table, int $questionId): array
{
    return require_sql()->select(
        "SELECT id, option_text, sort_order FROM {$table} WHERE question_id = ? ORDER BY sort_order, id",
        [$questionId],
        'i'
    );
}

function listening_asset_expires(): int
{
    return time() + 3600;
}

function listening_asset_token(int $itemId, string $type, int $expires): string
{
    return hash_hmac('sha256', "{$type}|{$itemId}|{$expires}", \ApiBootstrap\app_secret());
}

function listening_asset_url(int $itemId, ?string $path, string $type): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }
    $expires = listening_asset_expires();
    $token = listening_asset_token($itemId, $type, $expires);
    return "/api/v1/listening/assets/{$type}/{$itemId}?expires={$expires}&token={$token}";
}

function reading_asset_token(int $articleId, int $expires): string
{
    return hash_hmac('sha256', "reading|image|{$articleId}|{$expires}", \ApiBootstrap\app_secret());
}

function reading_asset_url(int $articleId, ?string $path): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }
    $expires = listening_asset_expires();
    $token = reading_asset_token($articleId, $expires);
    return "/api/v1/reading/assets/image?article_id={$articleId}&expires={$expires}&token={$token}";
}

function decorate_reading_article(array $article): array
{
    $articleId = (int)($article['id'] ?? 0);
    $article['image_url'] = $articleId > 0
        ? reading_asset_url($articleId, isset($article['image_path']) ? (string)$article['image_path'] : null)
        : null;
    return $article;
}

function practice_asset_token(string $scope, int $id, int $expires): string
{
    return hash_hmac('sha256', "practice|{$scope}|{$id}|{$expires}", \ApiBootstrap\app_secret());
}

function practice_asset_url(string $scope, ?int $id, ?string $path): ?string
{
    if ($id === null || $path === null || trim($path) === '') {
        return null;
    }
    $expires = listening_asset_expires();
    $token = practice_asset_token($scope, $id, $expires);
    return "/api/v1/practice/assets/image?type={$scope}&id={$id}&expires={$expires}&token={$token}";
}

function decorate_listening_item(array $item): array
{
    $itemId = (int)$item['id'];
    $item['audio_url'] = listening_asset_url($itemId, isset($item['audio_path']) ? (string)$item['audio_path'] : null, 'audio');
    $item['image_url'] = listening_asset_url($itemId, isset($item['image_path']) ? (string)$item['image_path'] : null, 'image');
    return $item;
}

function listening_item_questions(int $itemId, ?int $attemptId = null): array
{
    $sql = require_sql();
    if ($attemptId !== null) {
        $questions = $sql->select(
            "SELECT q.id, q.question_text, q.sort_order
             FROM listening_attempt_answers a
             INNER JOIN listening_questions q ON q.id = a.question_id
             WHERE a.attempt_id = ? AND q.item_id = ?
             ORDER BY q.sort_order, q.id",
            [$attemptId, $itemId],
            'ii'
        );
    } else {
        $questions = $sql->select(
            'SELECT id, question_text, sort_order FROM listening_questions WHERE item_id = ? ORDER BY sort_order, id',
            [$itemId],
            'i'
        );
    }
    foreach ($questions as &$question) {
        $question['options'] = question_options('listening_question_options', (int)$question['id']);
    }
    unset($question);
    return $questions;
}

function listening_items_payload(array $items, ?int $attemptId = null): array
{
    foreach ($items as &$item) {
        $item = decorate_listening_item($item);
        $item['questions'] = listening_item_questions((int)$item['id'], $attemptId);
    }
    unset($item);
    return $items;
}

function listening_attempt_items_payload(int $attemptId): array
{
    $items = require_sql()->select(
        "SELECT i.*, picked.first_answer_id
         FROM listening_items i
         INNER JOIN (
            SELECT q.item_id, MIN(a.id) AS first_answer_id
            FROM listening_attempt_answers a
            INNER JOIN listening_questions q ON q.id = a.question_id
            WHERE a.attempt_id = ?
            GROUP BY q.item_id
         ) picked ON picked.item_id = i.id
         ORDER BY picked.first_answer_id",
        [$attemptId],
        'i'
    );
    foreach ($items as &$item) {
        unset($item['first_answer_id']);
    }
    unset($item);
    return listening_items_payload($items, $attemptId);
}

function listening_items_get(): void
{
    current_auth();
    $part = int_value(\ShTools\request::get('part', 1), 1, 1, 4);
    $count = int_value(\ShTools\request::get('count', 5), 5, 1, 50);
    $sql = require_sql();
    $items = $sql->select("SELECT * FROM listening_items WHERE part = ? ORDER BY RAND() LIMIT {$count}", [$part], 'i');
    ok(['items' => listening_items_payload($items)]);
}

function listening_attempt_create(): void
{
    $auth = current_auth();
    $data = body();
    $part = int_value($data['part'] ?? 1, 1, 1, 4);
    $count = int_value($data['count'] ?? 5, 5, 1, 50);
    $sql = require_sql();
    $items = $sql->select("SELECT id FROM listening_items WHERE part = ? ORDER BY RAND() LIMIT {$count}", [$part], 'i');
    if (empty($items)) {
        ok(['attempt_id' => null, 'items' => []], 'no_listening_items');
    }

    $sql->begin();
    try {
        $sql->execute_sql(
            'INSERT INTO listening_attempts (user_id, part, status, started_at) VALUES (?, ?, ?, NOW())',
            [(int)$auth['user']['id'], $part, 'in_progress'],
            'iis'
        );
        $attemptId = resolve_insert_id(
            $sql,
            "SELECT id FROM listening_attempts
             WHERE user_id = ? AND part = ? AND status = 'in_progress'
             ORDER BY id DESC LIMIT 1",
            [(int)$auth['user']['id'], $part],
            'ii',
            'failed to resolve listening attempt id'
        );
        foreach ($items as $item) {
            $questions = $sql->select('SELECT id FROM listening_questions WHERE item_id = ?', [(int)$item['id']], 'i');
            foreach ($questions as $question) {
                $correct = $sql->select(
                    'SELECT id FROM listening_question_options WHERE question_id = ? AND is_correct = 1 ORDER BY id LIMIT 1',
                    [(int)$question['id']],
                    'i'
                );
                if (!empty($correct)) {
                    $sql->execute_sql(
                        'INSERT INTO listening_attempt_answers (attempt_id, question_id, correct_option_id) VALUES (?, ?, ?)',
                        [$attemptId, (int)$question['id'], (int)$correct[0]['id']],
                        'iii'
                    );
                }
            }
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        fail(500, 'Failed to create listening attempt', 'LISTENING_ATTEMPT_FAILED');
    }

    ok(['attempt_id' => $attemptId, 'items' => listening_attempt_items_payload($attemptId)]);
}

function listening_attempt_get(array $tail = []): void
{
    $auth = current_auth();
    $attemptId = required_positive_int($tail[0] ?? \ShTools\request::get('attempt_id', null), 'attempt_id', 'INVALID_ATTEMPT_ID');
    $sql = require_sql();
    $attempt = $sql->select(
        'SELECT * FROM listening_attempts WHERE id = ? AND user_id = ? LIMIT 1',
        [$attemptId, (int)$auth['user']['id']],
        'ii'
    );
    if (empty($attempt)) {
        fail(404, 'Attempt not found', 'ATTEMPT_NOT_FOUND');
    }
    ok(['attempt' => $attempt[0], 'items' => listening_attempt_items_payload($attemptId)]);
}

function listening_asset_stream(string $type, array $tail = []): void
{
    $itemId = required_positive_int($tail[0] ?? \ShTools\request::get('item_id', null), 'item_id', 'INVALID_ITEM_ID');
    $expires = required_positive_int(\ShTools\request::get('expires', null), 'expires', 'INVALID_ASSET_TOKEN');
    $token = trim((string)(\ShTools\request::get('token', '') ?? ''));
    if ($expires < time() || !hash_equals(listening_asset_token($itemId, $type, $expires), $token)) {
        fail(403, 'Invalid asset token', 'INVALID_ASSET_TOKEN');
    }

    $column = $type === 'image' ? 'image_path' : 'audio_path';
    $row = require_sql()->select("SELECT {$column} AS asset_path FROM listening_items WHERE id = ? LIMIT 1", [$itemId], 'i')[0] ?? null;
    $assetPath = is_array($row) ? trim((string)($row['asset_path'] ?? '')) : '';
    if ($assetPath === '') {
        fail(404, 'Listening asset not found', 'LISTENING_ASSET_NOT_FOUND');
    }
    if (preg_match('/^https?:\/\//i', $assetPath) === 1) {
        header('Location: ' . $assetPath, true, 302);
        exit;
    }

    $file = resolve_listening_asset_file($assetPath);
    if ($file === null) {
        fail(404, 'Listening asset not found', 'LISTENING_ASSET_NOT_FOUND');
    }

    $mime = listening_asset_mime($file, $type);
    if ($mime === null) {
        fail(415, 'Unsupported listening asset type', 'UNSUPPORTED_LISTENING_ASSET_TYPE');
    }
    stream_file_response($file, $mime);
}

function reading_asset_stream(array $tail = []): void
{
    $articleId = required_positive_int($tail[0] ?? \ShTools\request::get('article_id', null), 'article_id', 'INVALID_ARTICLE_ID');
    $expires = required_positive_int(\ShTools\request::get('expires', null), 'expires', 'INVALID_ASSET_TOKEN');
    $token = trim((string)(\ShTools\request::get('token', '') ?? ''));
    if ($expires < time() || !hash_equals(reading_asset_token($articleId, $expires), $token)) {
        fail(403, 'Invalid asset token', 'INVALID_ASSET_TOKEN');
    }

    $row = require_sql()->select('SELECT image_path AS asset_path FROM reading_articles WHERE id = ? LIMIT 1', [$articleId], 'i')[0] ?? null;
    $assetPath = is_array($row) ? trim((string)($row['asset_path'] ?? '')) : '';
    if ($assetPath === '') {
        fail(404, 'Reading asset not found', 'READING_ASSET_NOT_FOUND');
    }
    if (preg_match('/^https?:\/\//i', $assetPath) === 1) {
        header('Location: ' . $assetPath, true, 302);
        exit;
    }

    $file = resolve_listening_asset_file($assetPath);
    if ($file === null) {
        fail(404, 'Reading asset not found', 'READING_ASSET_NOT_FOUND');
    }

    $mime = listening_asset_mime($file, 'image');
    if ($mime === null) {
        fail(415, 'Unsupported reading asset type', 'UNSUPPORTED_READING_ASSET_TYPE');
    }
    stream_file_response($file, $mime);
}

function resolve_listening_asset_file(string $path): ?string
{
    $root = rtrim(\ApiBootstrap\root_path(), "/\\") . DIRECTORY_SEPARATOR;
    $normalized = str_replace('\\', '/', trim($path));
    $relative = ltrim($normalized, '/');
    $candidates = [];
    if ($relative !== '') {
        $candidates[] = $root . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!str_starts_with($relative, 'public/')) {
            $candidates[] = $root . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        }
    }

    $allowedRoots = array_filter([
        realpath($root . 'backend' . DIRECTORY_SEPARATOR . 'data'),
        realpath($root . 'public'),
    ]);
    foreach ($candidates as $candidate) {
        $real = realpath($candidate);
        if ($real === false || !is_file($real)) {
            continue;
        }
        foreach ($allowedRoots as $allowedRoot) {
            if (str_starts_with($real, rtrim((string)$allowedRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                return $real;
            }
        }
    }
    return null;
}

function listening_asset_mime(string $file, string $type): ?string
{
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $map = [
        'audio' => [
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'm4a' => 'audio/mp4',
            'ogg' => 'audio/ogg',
        ],
        'image' => [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ],
    ];
    return $map[$type][$ext] ?? null;
}

function stream_file_response(string $file, string $mime): void
{
    $size = filesize($file);
    if ($size === false) {
        fail(404, 'Listening asset not found', 'LISTENING_ASSET_NOT_FOUND');
    }
    $start = 0;
    $end = $size - 1;
    $status = 200;
    $range = (string)($_SERVER['HTTP_RANGE'] ?? '');
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $range, $m) === 1) {
        if ($m[1] !== '') {
            $start = min((int)$m[1], $end);
        }
        if ($m[2] !== '') {
            $end = min((int)$m[2], $end);
        }
        if ($start <= $end) {
            $status = 206;
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        }
    }

    http_response_code($status);
    header('Content-Type: ' . $mime);
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . (($end - $start) + 1));
    header('Cache-Control: private, max-age=300');

    $handle = fopen($file, 'rb');
    if ($handle === false) {
        fail(404, 'Listening asset not found', 'LISTENING_ASSET_NOT_FOUND');
    }
    fseek($handle, $start);
    $remaining = ($end - $start) + 1;
    while ($remaining > 0 && !feof($handle)) {
        $chunk = fread($handle, min(8192, $remaining));
        if ($chunk === false) {
            break;
        }
        echo $chunk;
        $remaining -= strlen($chunk);
    }
    fclose($handle);
    exit;
}

function listening_attempt_submit(): void
{
    $auth = current_auth();
    $data = body();
    $attemptId = required_positive_int($data['attempt_id'] ?? null, 'attempt_id', 'INVALID_ATTEMPT_ID');
    $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
    submit_option_attempt('listening', $attemptId, (int)$auth['user']['id'], $answers);
}

function listening_progress_summary(): void
{
    $auth = current_auth();
    $row = require_sql()->select(
        "SELECT COUNT(*) AS attempt_count, COALESCE(SUM(correct_count), 0) AS correct_count, COALESCE(SUM(total_count), 0) AS total_count
         FROM listening_attempts WHERE user_id = ? AND status = 'submitted'",
        [(int)$auth['user']['id']],
        'i'
    )[0] ?? ['attempt_count' => 0, 'correct_count' => 0, 'total_count' => 0];
    $total = (int)$row['total_count'];
    ok(['summary' => [
        'attempt_count' => (int)$row['attempt_count'],
        'correct_count' => (int)$row['correct_count'],
        'total_count' => $total,
        'accuracy' => $total > 0 ? round(((int)$row['correct_count'] / $total) * 100, 2) : null,
    ]]);
}

function practice_question_payload(array $question, array $options, bool $includeExplanation = false): array
{
    $passageId = $question['passage_id'] !== null ? (int)$question['passage_id'] : null;
    $payload = [
        'question_id' => (int)($question['id'] ?? $question['question_id']),
        'passage_id' => $passageId,
        'question_text' => $question['question_text'],
        'image_path' => $question['image_path'] ?? null,
        'image_url' => practice_asset_url('question', (int)($question['id'] ?? $question['question_id']), $question['image_path'] ?? null),
        'options' => $options,
    ];
    if (array_key_exists('sort_order', $question)) {
        $payload['sort_order'] = (int)$question['sort_order'];
    }
    if ($includeExplanation && array_key_exists('explanation', $question)) {
        $payload['explanation'] = $question['explanation'];
    }
    if ($passageId !== null) {
        $payload['passage'] = [
            'id' => $passageId,
            'title' => $question['passage_title'] ?? null,
            'content' => $question['passage_content'] ?? null,
            'image_path' => $question['passage_image_path'] ?? null,
            'image_url' => practice_asset_url('passage', $passageId, $question['passage_image_path'] ?? null),
        ];
        if ($includeExplanation) {
            $payload['passage']['explanation'] = $question['passage_explanation'] ?? null;
        }
    }
    return $payload;
}

function practice_asset_stream(array $tail = []): void
{
    $scope = trim((string)($tail[0] ?? \ShTools\request::get('type', '') ?? ''));
    if (!in_array($scope, ['question', 'passage'], true)) {
        fail(400, 'Invalid practice asset type', 'INVALID_PRACTICE_ASSET_TYPE');
    }
    $id = required_positive_int($tail[1] ?? \ShTools\request::get('id', null), 'id', 'INVALID_PRACTICE_ASSET_ID');
    $expires = required_positive_int(\ShTools\request::get('expires', null), 'expires', 'INVALID_ASSET_TOKEN');
    $token = trim((string)(\ShTools\request::get('token', '') ?? ''));
    if ($expires < time() || !hash_equals(practice_asset_token($scope, $id, $expires), $token)) {
        fail(403, 'Invalid asset token', 'INVALID_ASSET_TOKEN');
    }

    $table = $scope === 'question' ? 'practice_questions' : 'practice_passages';
    $row = require_sql()->select("SELECT image_path AS asset_path FROM {$table} WHERE id = ? LIMIT 1", [$id], 'i')[0] ?? null;
    $assetPath = is_array($row) ? trim((string)($row['asset_path'] ?? '')) : '';
    if ($assetPath === '') {
        fail(404, 'Practice asset not found', 'PRACTICE_ASSET_NOT_FOUND');
    }
    if (preg_match('/^https?:\/\//i', $assetPath) === 1) {
        header('Location: ' . $assetPath, true, 302);
        exit;
    }

    $file = resolve_listening_asset_file($assetPath);
    if ($file === null) {
        fail(404, 'Practice asset not found', 'PRACTICE_ASSET_NOT_FOUND');
    }

    $mime = listening_asset_mime($file, 'image');
    if ($mime === null) {
        fail(415, 'Unsupported practice asset type', 'UNSUPPORTED_PRACTICE_ASSET_TYPE');
    }
    stream_file_response($file, $mime);
}

function practice_attempt_create(?array $questionIds = null, string $sourceType = 'regular', ?string $sourceRef = null): void
{
    $auth = current_auth();
    $data = body();
    $type = nullable_str($data, 'type', 32) ?? 'reading';
    if (!in_array($type, ['reading', 'filling'], true)) {
        fail(400, 'Invalid practice type', 'INVALID_PRACTICE_TYPE');
    }
    $count = int_value($data['question_count'] ?? 5, 5, 1, 20);
    $sql = require_sql();
    if ($questionIds === null) {
        $questions = $sql->select(
            "SELECT q.*, p.title AS passage_title, p.content AS passage_content,
                    p.image_path AS passage_image_path, p.explanation AS passage_explanation
             FROM practice_questions q
             LEFT JOIN practice_passages p ON p.id = q.passage_id
             WHERE q.type = ?
               AND EXISTS (SELECT 1 FROM practice_options o WHERE o.question_id = q.id AND o.is_correct = 1)
             ORDER BY RAND() LIMIT {$count}",
            [$type],
            's'
        );
    } else {
        $ids = array_slice(array_values(array_filter(array_map('intval', $questionIds), static fn(int $v): bool => $v > 0)), 0, $count);
        if (empty($ids)) {
            ok(['attempt_id' => null, 'questions' => []], 'no_wrong_questions');
        }
        $questions = $sql->select(
            "SELECT q.*, p.title AS passage_title, p.content AS passage_content,
                    p.image_path AS passage_image_path, p.explanation AS passage_explanation
             FROM practice_questions q
             LEFT JOIN practice_passages p ON p.id = q.passage_id
             WHERE q.id IN (" . implode(',', $ids) . ") AND q.type = ?",
            [$type],
            's'
        );
    }
    if (empty($questions)) {
        ok(['attempt_id' => null, 'questions' => []], 'no_practice_questions');
    }

    $sql->begin();
    try {
        $sql->execute_sql(
            'INSERT INTO practice_attempts (user_id, type, source_type, source_ref, requested_question_count, status, started_at, total_count) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)',
            [(int)$auth['user']['id'], $type, $sourceType, $sourceRef, count($questions), 'in_progress', count($questions)],
            null
        );
        $attemptId = resolve_insert_id(
            $sql,
            "SELECT id FROM practice_attempts
             WHERE user_id = ? AND type = ? AND source_type = ? AND status = 'in_progress'
               AND requested_question_count = ? AND total_count = ?
             ORDER BY id DESC LIMIT 1",
            [(int)$auth['user']['id'], $type, $sourceType, count($questions), count($questions)],
            'issii',
            'failed to resolve practice attempt id'
        );
        $payloadQuestions = [];
        $sort = 1;
        foreach ($questions as $question) {
            $correct = $sql->select(
                'SELECT id, option_text FROM practice_options WHERE question_id = ? AND is_correct = 1 ORDER BY id LIMIT 1',
                [(int)$question['id']],
                'i'
            );
            if (empty($correct)) {
                continue;
            }
            $correctId = (int)$correct[0]['id'];
            $sql->execute_sql(
                'INSERT INTO practice_attempt_questions (attempt_id, question_id, passage_id, correct_option_id, sort_order) VALUES (?, ?, ?, ?, ?)',
                [$attemptId, (int)$question['id'], $question['passage_id'] !== null ? (int)$question['passage_id'] : null, $correctId, $sort]
            );
            $options = $sql->select(
                "SELECT id, option_text, sort_order FROM practice_options
                 WHERE question_id = ? ORDER BY RAND() LIMIT 4",
                [(int)$question['id']],
                'i'
            );
            $payloadQuestions[] = practice_question_payload($question, $options);
            $sort++;
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        fail(500, 'Failed to create practice attempt', 'PRACTICE_ATTEMPT_FAILED');
    }

    ok(['attempt_id' => $attemptId, 'type' => $type, 'questions' => $payloadQuestions]);
}

function practice_attempt_get(array $tail = []): void
{
    $auth = current_auth();
    $attemptId = required_positive_int($tail[0] ?? \ShTools\request::get('attempt_id', null), 'attempt_id', 'INVALID_ATTEMPT_ID');
    $sql = require_sql();
    $attempt = $sql->select('SELECT * FROM practice_attempts WHERE id = ? AND user_id = ?', [$attemptId, (int)$auth['user']['id']], 'ii');
    if (empty($attempt)) {
        fail(404, 'Attempt not found', 'ATTEMPT_NOT_FOUND');
    }
    $questions = $sql->select(
        "SELECT aq.question_id, aq.sort_order, q.passage_id, q.question_text, q.image_path, q.explanation,
                p.title AS passage_title, p.content AS passage_content,
                p.image_path AS passage_image_path, p.explanation AS passage_explanation
         FROM practice_attempt_questions aq
         INNER JOIN practice_questions q ON q.id = aq.question_id
         LEFT JOIN practice_passages p ON p.id = q.passage_id
         WHERE aq.attempt_id = ?
         ORDER BY aq.sort_order",
        [$attemptId],
        'i'
    );
    foreach ($questions as &$question) {
        $question = practice_question_payload($question, question_options('practice_options', (int)$question['question_id']), true);
    }
    unset($question);
    ok(['attempt' => $attempt[0], 'questions' => $questions]);
}

function practice_attempt_submit(): void
{
    $auth = current_auth();
    $data = body();
    $attemptId = required_positive_int($data['attempt_id'] ?? null, 'attempt_id', 'INVALID_ATTEMPT_ID');
    $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
    submit_option_attempt('practice', $attemptId, (int)$auth['user']['id'], $answers);
}

function submit_option_attempt(string $kind, int $attemptId, int $userId, array $answers): void
{
    $sql = require_sql();
    $attemptTable = $kind === 'listening' ? 'listening_attempts' : 'practice_attempts';
    $answerTable = $kind === 'listening' ? 'listening_attempt_answers' : 'practice_attempt_answers';
    $sourceTable = $kind === 'listening' ? 'listening_attempt_answers' : 'practice_attempt_questions';

    $attempt = $sql->select("SELECT * FROM {$attemptTable} WHERE id = ? AND user_id = ? AND status = 'in_progress'", [$attemptId, $userId], 'ii');
    if (empty($attempt)) {
        fail(404, 'Attempt not found', 'ATTEMPT_NOT_FOUND');
    }

    $answerMap = [];
    foreach ($answers as $answer) {
        if (is_array($answer)) {
            $answerMap[(int)($answer['question_id'] ?? 0)] = isset($answer['option_id']) ? (int)$answer['option_id'] : null;
        }
    }

    $items = $sql->select("SELECT question_id, correct_option_id FROM {$sourceTable} WHERE attempt_id = ?", [$attemptId], 'i');
    $correct = 0;
    $results = [];
    foreach ($items as $item) {
        $questionId = (int)$item['question_id'];
        $selected = $answerMap[$questionId] ?? null;
        $isCorrect = $selected !== null && $selected === (int)$item['correct_option_id'];
        if ($isCorrect) $correct++;
        $sql->execute_sql(
            "INSERT INTO {$answerTable} (attempt_id, question_id, selected_option_id, correct_option_id, is_correct, answered_at)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                selected_option_id = VALUES(selected_option_id),
                correct_option_id = VALUES(correct_option_id),
                is_correct = VALUES(is_correct),
                answered_at = NOW()",
            [$attemptId, $questionId, $selected, (int)$item['correct_option_id'], $isCorrect ? 1 : 0],
            null
        );
        if ($kind === 'practice') {
            update_wrong_question($userId, $questionId, $selected, (int)$item['correct_option_id'], $isCorrect);
        }
        $results[] = [
            'question_id' => $questionId,
            'selected_option_id' => $selected,
            'correct_option_id' => (int)$item['correct_option_id'],
            'is_correct' => $isCorrect,
        ];
    }
    $sql->execute_sql(
        "UPDATE {$attemptTable} SET status = 'submitted', submitted_at = NOW(), correct_count = ?, total_count = ? WHERE id = ?",
        [$correct, count($items), $attemptId],
        'iii'
    );
    if ($kind === 'listening') {
        $itemCount = $sql->select(
            "SELECT COUNT(DISTINCT q.item_id) AS item_count
             FROM listening_attempt_answers a
             INNER JOIN listening_questions q ON q.id = a.question_id
             WHERE a.attempt_id = ?",
            [$attemptId],
            'i'
        )[0]['item_count'] ?? 0;
        \toeic_daily_task_api\record_activity_safe(
            $userId,
            'listening',
            'listening_attempt',
            (string)$attemptId,
            max(0, (int)$itemCount),
            0,
            $correct,
            count($items)
        );
    } else {
        $attemptRow = $attempt[0];
        $sourceType = (string)($attemptRow['source_type'] ?? 'regular');
        if ($sourceType === 'wrong_review') {
            \toeic_daily_task_api\record_activity_safe(
                $userId,
                'wrong_review',
                'wrong_review_attempt',
                (string)$attemptId,
                count($items),
                0,
                $correct,
                count($items)
            );
        } else {
            $practiceType = (string)($attemptRow['type'] ?? 'reading');
            \toeic_daily_task_api\record_activity_safe(
                $userId,
                $practiceType === 'filling' ? 'practice_filling' : 'practice_reading',
                'practice_attempt',
                (string)$attemptId,
                count($items),
                0,
                $correct,
                count($items)
            );
        }
    }
    ok(['attempt_id' => $attemptId, 'correct_count' => $correct, 'total_count' => count($items), 'results' => $results], 'submitted');
}

function update_wrong_question(int $userId, int $questionId, ?int $selected, int $correctOptionId, bool $isCorrect): void
{
    $sql = require_sql();
    $question = $sql->select('SELECT type FROM practice_questions WHERE id = ?', [$questionId], 'i')[0] ?? ['type' => 'practice'];
    $selectedText = $selected !== null
        ? (($sql->select('SELECT option_text FROM practice_options WHERE id = ?', [$selected], 'i')[0]['option_text'] ?? null))
        : null;
    $correctText = $sql->select('SELECT option_text FROM practice_options WHERE id = ?', [$correctOptionId], 'i')[0]['option_text'] ?? '';
    $type = (string)$question['type'];
    if ($isCorrect) {
        $sql->execute_sql(
            "UPDATE wrong_questions
             SET consecutive_correct_count = consecutive_correct_count + 1, last_practiced_at = NOW(), updated_at = NOW()
             WHERE user_id = ? AND question_type = ? AND question_id = ?",
            [$userId, $type, $questionId],
            'isi'
        );
        $sql->execute_sql(
            'DELETE FROM wrong_questions WHERE user_id = ? AND question_type = ? AND question_id = ? AND consecutive_correct_count >= 3',
            [$userId, $type, $questionId],
            'isi'
        );
        return;
    }

    $sql->execute_sql(
        "INSERT INTO wrong_questions
            (user_id, question_type, question_id, wrong_count, consecutive_correct_count, last_user_answer, correct_answer, last_wrong_at, last_practiced_at, updated_at)
         VALUES (?, ?, ?, 1, 0, ?, ?, NOW(), NOW(), NOW())
         ON DUPLICATE KEY UPDATE
            wrong_count = wrong_count + 1,
            consecutive_correct_count = 0,
            last_user_answer = VALUES(last_user_answer),
            correct_answer = VALUES(correct_answer),
            last_wrong_at = NOW(),
            last_practiced_at = NOW(),
            updated_at = NOW()",
        [$userId, $type, $questionId, $selectedText, $correctText],
        null
    );
}

function practice_history(): void
{
    $auth = current_auth();
    $page = int_value(\ShTools\request::get('page', 1), 1, 1, 9999);
    $perPage = int_value(\ShTools\request::get('per_page', 20), 20, 1, 100);
    $offset = ($page - 1) * $perPage;
    $type = trim((string)\ShTools\request::get('type', ''));
    $params = [(int)$auth['user']['id']];
    $types = 'i';
    $where = 'WHERE user_id = ?';
    if ($type !== '') {
        $where .= ' AND type = ?';
        $params[] = $type;
        $types .= 's';
    }
    $rows = require_sql()->select(
        "SELECT * FROM practice_attempts {$where} ORDER BY started_at DESC LIMIT {$perPage} OFFSET {$offset}",
        $params,
        $types
    );
    ok(['page' => $page, 'per_page' => $perPage, 'items' => $rows]);
}

function wrong_questions(): void
{
    $auth = current_auth();
    $type = trim((string)\ShTools\request::get('type', ''));
    $params = [(int)$auth['user']['id']];
    $types = 'i';
    $where = 'WHERE w.user_id = ?';
    if ($type !== '') {
        $where .= ' AND w.question_type = ?';
        $params[] = $type;
        $types .= 's';
    }
    $rows = require_sql()->select(
        "SELECT w.*, q.question_text
         FROM wrong_questions w
         LEFT JOIN practice_questions q ON q.id = w.question_id
         {$where}
         ORDER BY w.updated_at DESC, w.created_at DESC",
        $params,
        $types
    );
    ok(['items' => $rows]);
}

function wrong_questions_practice(): void
{
    $auth = current_auth();
    $data = body();
    $type = nullable_str($data, 'type', 32) ?? 'reading';
    $count = int_value($data['count'] ?? 10, 10, 1, 20);
    $rows = require_sql()->select(
        "SELECT question_id FROM wrong_questions
         WHERE user_id = ? AND question_type = ?
         ORDER BY wrong_count DESC, updated_at DESC
         LIMIT {$count}",
        [(int)$auth['user']['id'], $type],
        'is'
    );
    practice_attempt_create(
        array_map(static fn(array $row): int => (int)$row['question_id'], $rows),
        'wrong_review',
        'wrong_questions:' . $type
    );
}

function progress_summary(): void
{
    $auth = current_auth();
    $sql = require_sql();
    $userId = (int)$auth['user']['id'];
    $days = $sql->select('SELECT DATEDIFF(CURRENT_DATE, DATE(created_at)) + 1 AS learning_days FROM app_users WHERE id = ?', [$userId], 'i')[0]['learning_days'] ?? 0;
    $daily = $sql->select(
        "SELECT DATE(logged_at) AS date, COALESCE(SUM(spent_seconds), 0) AS spent_seconds
         FROM study_time_logs
         WHERE user_id = ? AND logged_at >= DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY)
         GROUP BY DATE(logged_at)
         ORDER BY date",
        [$userId],
        'i'
    );
    $practice = $sql->select(
        "SELECT COALESCE(SUM(correct_count), 0) AS correct_count, COALESCE(SUM(total_count), 0) AS total_count
         FROM practice_attempts WHERE user_id = ? AND status = 'submitted'",
        [$userId],
        'i'
    )[0] ?? ['correct_count' => 0, 'total_count' => 0];
    $total = (int)$practice['total_count'];
    ok([
        'learning_days' => (int)$days,
        'last_7_days_study_time' => $daily,
        'answered_question_count' => $total,
        'overall_accuracy' => $total > 0 ? round(((int)$practice['correct_count'] / $total) * 100, 2) : null,
    ]);
}

function progress_question_stats(): void
{
    $auth = current_auth();
    $rows = require_sql()->select(
        "SELECT type, COUNT(*) AS attempt_count, COALESCE(SUM(correct_count), 0) AS correct_count, COALESCE(SUM(total_count), 0) AS total_count
         FROM practice_attempts
         WHERE user_id = ? AND status = 'submitted'
         GROUP BY type",
        [(int)$auth['user']['id']],
        'i'
    );
    foreach ($rows as &$row) {
        $total = (int)$row['total_count'];
        $row['accuracy'] = $total > 0 ? round(((int)$row['correct_count'] / $total) * 100, 2) : null;
    }
    unset($row);
    ok(['items' => $rows]);
}

?>
