<?php
declare(strict_types=1);

namespace toeic_daily_task_api;

function labels(): array
{
    return [
        'none' => '未達成',
        'simple' => '簡單任務',
        'standard' => '標準任務',
        'advanced' => '進階任務',
        'challenge' => '挑戰任務',
    ];
}

function label_for(?string $level): string
{
    $map = labels();
    return $map[$level ?? 'none'] ?? (string)$level;
}

function require_sql(): \ApiBootstrap\ManagedSql
{
    return \toeic_app_api\require_sql();
}

function current_auth(): array
{
    return \toeic_app_api\current_auth();
}

function body(): array
{
    return \toeic_app_api\body();
}

function today_string(\ApiBootstrap\ManagedSql $sql): string
{
    $row = $sql->select('SELECT CURRENT_DATE AS today')[0] ?? [];
    return (string)($row['today'] ?? date('Y-m-d'));
}

function valid_date_string(mixed $value, string $field): string
{
    if (!is_scalar($value)) {
        \toeic_app_api\fail(400, "Invalid {$field}", 'INVALID_TASK_DATE');
    }
    $raw = trim((string)$value);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
        \toeic_app_api\fail(400, "Invalid {$field}", 'INVALID_TASK_DATE');
    }
    $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
    if (!$dt || $dt->format('Y-m-d') !== $raw) {
        \toeic_app_api\fail(400, "Invalid {$field}", 'INVALID_TASK_DATE');
    }
    return $raw;
}

function active_rules(\ApiBootstrap\ManagedSql $sql): array
{
    return $sql->select(
        "SELECT * FROM daily_task_level_rules
         WHERE active = 1
         ORDER BY sort_order"
    );
}

function rule_by_level(\ApiBootstrap\ManagedSql $sql, string $level): ?array
{
    $rows = $sql->select(
        'SELECT * FROM daily_task_level_rules WHERE level_key = ? AND active = 1 LIMIT 1',
        [$level],
        's'
    );
    return $rows[0] ?? null;
}

function level_sort_map(\ApiBootstrap\ManagedSql $sql): array
{
    $out = ['none' => 0];
    foreach (active_rules($sql) as $row) {
        $out[(string)$row['level_key']] = (int)$row['sort_order'];
    }
    return $out;
}

function adjacent_level(\ApiBootstrap\ManagedSql $sql, string $level, int $direction): string
{
    $rules = active_rules($sql);
    if (empty($rules)) {
        return $level;
    }
    $currentIndex = null;
    foreach ($rules as $i => $row) {
        if ((string)$row['level_key'] === $level) {
            $currentIndex = $i;
            break;
        }
    }
    if ($currentIndex === null) {
        return 'standard';
    }
    $nextIndex = min(count($rules) - 1, max(0, $currentIndex + $direction));
    return (string)$rules[$nextIndex]['level_key'];
}

function ensure_profile(\ApiBootstrap\ManagedSql $sql, int $userId): array
{
    $sql->execute_sql(
        "INSERT IGNORE INTO daily_task_user_profiles (user_id, default_level, auto_adjust_enabled, created_at)
         VALUES (?, 'standard', 1, NOW())",
        [$userId],
        'i'
    );
    $row = $sql->select(
        'SELECT * FROM daily_task_user_profiles WHERE user_id = ? LIMIT 1',
        [$userId],
        'i'
    )[0] ?? null;
    if (!is_array($row)) {
        \toeic_app_api\fail(500, 'Failed to load daily task profile', 'DAILY_TASK_PROFILE_FAILED');
    }
    if (rule_by_level($sql, (string)$row['default_level']) === null) {
        $sql->execute_sql(
            "UPDATE daily_task_user_profiles SET default_level = 'standard', updated_at = NOW() WHERE user_id = ?",
            [$userId],
            'i'
        );
        $row['default_level'] = 'standard';
    }
    return $row;
}

function level_met_on_date(\ApiBootstrap\ManagedSql $sql, int $userId, string $date, string $level): bool
{
    $sorts = level_sort_map($sql);
    $targetSort = $sorts[$level] ?? PHP_INT_MAX;
    $row = $sql->select(
        "SELECT p.achieved_level
         FROM daily_task_progress p
         WHERE p.user_id = ? AND p.task_date = ?
         LIMIT 1",
        [$userId, $date],
        'is'
    )[0] ?? null;
    if (!is_array($row)) {
        return false;
    }
    $achieved = (string)($row['achieved_level'] ?? 'none');
    return ($sorts[$achieved] ?? 0) >= $targetSort;
}

function shifted_date(string $today, int $daysBack): string
{
    return (new \DateTimeImmutable($today))->modify("-{$daysBack} day")->format('Y-m-d');
}

function maybe_adjust_default_level(\ApiBootstrap\ManagedSql $sql, int $userId, array $profile, string $today): array
{
    if ((int)($profile['auto_adjust_enabled'] ?? 1) !== 1) {
        return $profile;
    }
    if (($profile['last_adjusted_on'] ?? null) === $today) {
        return $profile;
    }

    $current = (string)($profile['default_level'] ?? 'standard');
    $sorts = level_sort_map($sql);
    $standardSort = $sorts['standard'] ?? 2;
    $currentSort = $sorts[$current] ?? $standardSort;
    $newLevel = $current;

    if ($currentSort > $standardSort) {
        $metStandard = false;
        for ($i = 1; $i <= 3; $i++) {
            if (level_met_on_date($sql, $userId, shifted_date($today, $i), 'standard')) {
                $metStandard = true;
                break;
            }
        }
        if (!$metStandard) {
            $newLevel = max_level($sql, 'standard', adjacent_level($sql, $current, -1));
        }
    }

    if ($newLevel === $current) {
        $metCurrentForTwoDays = true;
        for ($i = 1; $i <= 2; $i++) {
            if (!level_met_on_date($sql, $userId, shifted_date($today, $i), $current)) {
                $metCurrentForTwoDays = false;
                break;
            }
        }
        if ($metCurrentForTwoDays) {
            $newLevel = adjacent_level($sql, $current, 1);
        }
    }

    if ($newLevel !== $current) {
        $sql->execute_sql(
            'UPDATE daily_task_user_profiles SET default_level = ?, last_adjusted_on = ?, updated_at = NOW() WHERE user_id = ?',
            [$newLevel, $today, $userId],
            'ssi'
        );
        $profile['default_level'] = $newLevel;
        $profile['last_adjusted_on'] = $today;
    }
    return $profile;
}

function max_level(\ApiBootstrap\ManagedSql $sql, string $a, string $b): string
{
    $sorts = level_sort_map($sql);
    return (($sorts[$a] ?? 0) >= ($sorts[$b] ?? 0)) ? $a : $b;
}

function recent_accuracy(\ApiBootstrap\ManagedSql $sql, int $userId, string $kind): ?float
{
    if ($kind === 'vocabulary') {
        $row = $sql->select(
            "SELECT COALESCE(SUM(correct_count), 0) AS correct_count, COALESCE(SUM(total_count), 0) AS total_count
             FROM vocabulary_attempts
             WHERE user_id = ? AND status = 'submitted' AND submitted_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)",
            [$userId],
            'i'
        )[0] ?? ['correct_count' => 0, 'total_count' => 0];
    } else {
        $row = $sql->select(
            "SELECT COALESCE(SUM(correct_count), 0) AS correct_count, COALESCE(SUM(total_count), 0) AS total_count
             FROM practice_attempts
             WHERE user_id = ? AND status = 'submitted' AND type = 'filling' AND submitted_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)",
            [$userId],
            'i'
        )[0] ?? ['correct_count' => 0, 'total_count' => 0];
    }
    $total = (int)$row['total_count'];
    if ($total <= 0) {
        return null;
    }
    return ((int)$row['correct_count']) / $total;
}

function recent_listening_completion_low(\ApiBootstrap\ManagedSql $sql, int $userId): bool
{
    $row = $sql->select(
        "SELECT COALESCE(SUM(p.target_listening_items), 0) AS target_count,
                COALESCE(SUM(g.listening_completed_count), 0) AS completed_count
         FROM daily_task_plans p
         LEFT JOIN daily_task_progress g ON g.plan_id = p.id
         WHERE p.user_id = ?
           AND p.task_date >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
           AND p.task_date < CURRENT_DATE
           AND p.target_listening_items > 0",
        [$userId],
        'i'
    )[0] ?? ['target_count' => 0, 'completed_count' => 0];
    $target = (int)$row['target_count'];
    if ($target <= 0) {
        return false;
    }
    return (((int)$row['completed_count']) / $target) < 0.6;
}

function targets_from_rule(array $rule): array
{
    return [
        'target_vocabulary_total' => (int)$rule['target_vocabulary_total'],
        'target_vocabulary_review' => (int)$rule['target_vocabulary_review'],
        'target_practice_filling' => (int)$rule['target_practice_filling'],
        'target_practice_reading' => (int)$rule['target_practice_reading'],
        'target_reading_articles' => (int)$rule['target_reading_articles'],
        'target_listening_items' => (int)$rule['target_listening_items'],
        'target_wrong_questions_min' => (int)$rule['target_wrong_questions_min'],
        'target_wrong_questions_max' => (int)$rule['target_wrong_questions_max'],
    ];
}

function create_today_plan(\ApiBootstrap\ManagedSql $sql, int $userId, string $taskDate): int
{
    $profile = maybe_adjust_default_level($sql, $userId, ensure_profile($sql, $userId), $taskDate);
    $baseLevel = (string)($profile['default_level'] ?? 'standard');
    $rule = rule_by_level($sql, $baseLevel) ?? rule_by_level($sql, 'standard');
    if ($rule === null) {
        \toeic_app_api\fail(500, 'Daily task rules are not configured', 'DAILY_TASK_RULES_MISSING');
    }

    $targets = targets_from_rule($rule);
    $assignedLevel = (string)$rule['level_key'];
    $listeningLevel = null;
    $reasons = [];

    $vocabAccuracy = recent_accuracy($sql, $userId, 'vocabulary');
    if ($vocabAccuracy !== null && $vocabAccuracy < 0.7) {
        $targets['target_vocabulary_review'] = (int)ceil($targets['target_vocabulary_total'] * 0.5);
        $reasons[] = ['code' => 'VOCABULARY_ACCURACY_LOW'];
    }

    $part5Accuracy = recent_accuracy($sql, $userId, 'practice_filling');
    if ($part5Accuracy !== null && $part5Accuracy < 0.7) {
        $targets['target_practice_filling'] += 2;
        $reasons[] = ['code' => 'PART5_ACCURACY_LOW'];
    }

    if ($targets['target_listening_items'] > 0 && recent_listening_completion_low($sql, $userId)) {
        $listeningLevel = adjacent_level($sql, $assignedLevel, -1);
        $reasons[] = ['code' => 'LISTENING_COMPLETION_LOW'];
    }

    $reasonsJson = empty($reasons)
        ? null
        : json_encode($reasons, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $sql->begin();
    try {
        $sql->execute_sql(
            "INSERT IGNORE INTO daily_task_plans
                (user_id, task_date, base_level, assigned_level, listening_level,
                 target_vocabulary_total, target_vocabulary_review, target_practice_filling, target_practice_reading,
                 target_reading_articles, target_listening_items, target_wrong_questions_min, target_wrong_questions_max,
                 adjustment_reasons, status, generated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())",
            [
                $userId,
                $taskDate,
                $baseLevel,
                $assignedLevel,
                $listeningLevel,
                $targets['target_vocabulary_total'],
                $targets['target_vocabulary_review'],
                $targets['target_practice_filling'],
                $targets['target_practice_reading'],
                $targets['target_reading_articles'],
                $targets['target_listening_items'],
                $targets['target_wrong_questions_min'],
                $targets['target_wrong_questions_max'],
                $reasonsJson,
            ],
            null
        );
        $planId = plan_id_for_date($sql, $userId, $taskDate);
        $sql->execute_sql(
            "INSERT IGNORE INTO daily_task_progress (plan_id, user_id, task_date, updated_at)
             VALUES (?, ?, ?, NOW())",
            [$planId, $userId, $taskDate],
            'iis'
        );
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        \ApiBootstrap\log_event('error', 'daily_task_create_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        \toeic_app_api\fail(500, 'Failed to create daily task', 'DAILY_TASK_CREATE_FAILED');
    }

    return $planId;
}

function plan_id_for_date(\ApiBootstrap\ManagedSql $sql, int $userId, string $date): int
{
    $row = $sql->select(
        'SELECT id FROM daily_task_plans WHERE user_id = ? AND task_date = ? LIMIT 1',
        [$userId, $date],
        'is'
    )[0] ?? null;
    $id = (int)($row['id'] ?? 0);
    if ($id <= 0) {
        \toeic_app_api\fail(404, 'Daily task not found', 'DAILY_TASK_NOT_FOUND');
    }
    return $id;
}

function ensure_today_plan(\ApiBootstrap\ManagedSql $sql, int $userId): int
{
    $today = today_string($sql);
    $row = $sql->select(
        'SELECT id FROM daily_task_plans WHERE user_id = ? AND task_date = ? LIMIT 1',
        [$userId, $today],
        'is'
    )[0] ?? null;
    $id = (int)($row['id'] ?? 0);
    return $id > 0 ? $id : create_today_plan($sql, $userId, $today);
}

function progress_values_for_plan(\ApiBootstrap\ManagedSql $sql, int $planId): array
{
    $rows = $sql->select(
        "SELECT activity_type,
                COALESCE(SUM(completed_count), 0) AS completed_count,
                COALESCE(SUM(review_count), 0) AS review_count,
                COALESCE(SUM(correct_count), 0) AS correct_count,
                COALESCE(SUM(total_count), 0) AS total_count
         FROM daily_task_activity_events
         WHERE plan_id = ?
         GROUP BY activity_type",
        [$planId],
        'i'
    );
    $progress = [
        'vocabulary_completed_count' => 0,
        'vocabulary_review_completed_count' => 0,
        'vocabulary_correct_count' => 0,
        'vocabulary_answered_count' => 0,
        'practice_filling_completed_count' => 0,
        'practice_reading_completed_count' => 0,
        'reading_completed_count' => 0,
        'listening_completed_count' => 0,
        'wrong_review_completed_count' => 0,
    ];
    foreach ($rows as $row) {
        $type = (string)$row['activity_type'];
        if ($type === 'vocabulary') {
            $progress['vocabulary_completed_count'] = (int)$row['completed_count'];
            $progress['vocabulary_review_completed_count'] = (int)$row['review_count'];
            $progress['vocabulary_correct_count'] = (int)$row['correct_count'];
            $progress['vocabulary_answered_count'] = (int)$row['total_count'];
        } elseif ($type === 'practice_filling') {
            $progress['practice_filling_completed_count'] = (int)$row['completed_count'];
        } elseif ($type === 'practice_reading') {
            $progress['practice_reading_completed_count'] = (int)$row['completed_count'];
        } elseif ($type === 'reading') {
            $progress['reading_completed_count'] = (int)$row['completed_count'];
        } elseif ($type === 'listening') {
            $progress['listening_completed_count'] = (int)$row['completed_count'];
        } elseif ($type === 'wrong_review') {
            $progress['wrong_review_completed_count'] = (int)$row['completed_count'];
        }
    }
    return $progress;
}

function met_target(int $done, int $target): bool
{
    return $target <= 0 || $done >= $target;
}

function achieved_level(\ApiBootstrap\ManagedSql $sql, array $progress): string
{
    $rules = array_reverse(active_rules($sql));
    foreach ($rules as $rule) {
        if (
            met_target($progress['vocabulary_completed_count'], (int)$rule['target_vocabulary_total'])
            && met_target($progress['vocabulary_review_completed_count'], (int)$rule['target_vocabulary_review'])
            && met_target($progress['practice_filling_completed_count'], (int)$rule['target_practice_filling'])
            && met_target($progress['practice_reading_completed_count'], (int)$rule['target_practice_reading'])
            && met_target($progress['reading_completed_count'], (int)$rule['target_reading_articles'])
            && met_target($progress['listening_completed_count'], (int)$rule['target_listening_items'])
            && met_target($progress['wrong_review_completed_count'], (int)$rule['target_wrong_questions_min'])
        ) {
            return (string)$rule['level_key'];
        }
    }
    return 'none';
}

function progress_percent(array $plan, array $progress): float
{
    $pairs = [
        ['done' => $progress['vocabulary_completed_count'], 'target' => (int)$plan['target_vocabulary_total']],
        ['done' => $progress['vocabulary_review_completed_count'], 'target' => (int)$plan['target_vocabulary_review']],
        ['done' => $progress['practice_filling_completed_count'], 'target' => (int)$plan['target_practice_filling']],
        ['done' => $progress['practice_reading_completed_count'], 'target' => (int)$plan['target_practice_reading']],
        ['done' => $progress['reading_completed_count'], 'target' => (int)$plan['target_reading_articles']],
        ['done' => $progress['listening_completed_count'], 'target' => (int)$plan['target_listening_items']],
        ['done' => $progress['wrong_review_completed_count'], 'target' => (int)$plan['target_wrong_questions_min']],
    ];
    $sum = 0.0;
    $count = 0;
    foreach ($pairs as $pair) {
        if ($pair['target'] <= 0) {
            continue;
        }
        $sum += min(1.0, $pair['done'] / $pair['target']);
        $count++;
    }
    return $count > 0 ? round(($sum / $count) * 100, 2) : 100.0;
}

function recalculate_plan(\ApiBootstrap\ManagedSql $sql, int $planId): array
{
    $plan = $sql->select('SELECT * FROM daily_task_plans WHERE id = ? LIMIT 1', [$planId], 'i')[0] ?? null;
    if (!is_array($plan)) {
        \toeic_app_api\fail(404, 'Daily task not found', 'DAILY_TASK_NOT_FOUND');
    }
    $progress = progress_values_for_plan($sql, $planId);
    $achieved = achieved_level($sql, $progress);
    $percent = progress_percent($plan, $progress);
    $sorts = level_sort_map($sql);
    $completed = ($sorts[$achieved] ?? 0) >= ($sorts[(string)$plan['assigned_level']] ?? PHP_INT_MAX);

    $sql->execute_sql(
        "INSERT IGNORE INTO daily_task_progress (plan_id, user_id, task_date, updated_at)
         VALUES (?, ?, ?, NOW())",
        [(int)$plan['id'], (int)$plan['user_id'], (string)$plan['task_date']],
        'iis'
    );
    $sql->execute_sql(
        "UPDATE daily_task_progress
         SET vocabulary_completed_count = ?,
             vocabulary_review_completed_count = ?,
             vocabulary_correct_count = ?,
             vocabulary_answered_count = ?,
             practice_filling_completed_count = ?,
             practice_reading_completed_count = ?,
             reading_completed_count = ?,
             listening_completed_count = ?,
             wrong_review_completed_count = ?,
             achieved_level = ?,
             progress_percent = ?,
             updated_at = NOW()
         WHERE plan_id = ?",
        [
            $progress['vocabulary_completed_count'],
            $progress['vocabulary_review_completed_count'],
            $progress['vocabulary_correct_count'],
            $progress['vocabulary_answered_count'],
            $progress['practice_filling_completed_count'],
            $progress['practice_reading_completed_count'],
            $progress['reading_completed_count'],
            $progress['listening_completed_count'],
            $progress['wrong_review_completed_count'],
            $achieved,
            $percent,
            $planId,
        ],
        null
    );
    $sql->execute_sql(
        "UPDATE daily_task_plans
         SET status = ?, completed_at = IF(? = 'completed', COALESCE(completed_at, NOW()), NULL)
         WHERE id = ?",
        [$completed ? 'completed' : 'active', $completed ? 'completed' : 'active', $planId],
        'ssi'
    );
    return payload_for_plan($sql, $planId);
}

function payload_for_plan(\ApiBootstrap\ManagedSql $sql, int $planId): array
{
    $row = $sql->select(
        "SELECT p.*, r.estimated_minutes_min, r.estimated_minutes_max,
                g.vocabulary_completed_count, g.vocabulary_review_completed_count,
                g.vocabulary_correct_count, g.vocabulary_answered_count,
                g.practice_filling_completed_count, g.practice_reading_completed_count,
                g.reading_completed_count, g.listening_completed_count, g.wrong_review_completed_count,
                g.achieved_level, g.progress_percent
         FROM daily_task_plans p
         INNER JOIN daily_task_level_rules r ON r.level_key = p.assigned_level
         LEFT JOIN daily_task_progress g ON g.plan_id = p.id
         WHERE p.id = ?
         LIMIT 1",
        [$planId],
        'i'
    )[0] ?? null;
    if (!is_array($row)) {
        \toeic_app_api\fail(404, 'Daily task not found', 'DAILY_TASK_NOT_FOUND');
    }

    $reasons = [];
    if (!empty($row['adjustment_reasons'])) {
        $decoded = json_decode((string)$row['adjustment_reasons'], true);
        $reasons = is_array($decoded) ? $decoded : [];
    }

    $completed = (string)($row['status'] ?? '') === 'completed';
    return [
        'plan_id' => (int)$row['id'],
        'task_date' => (string)$row['task_date'],
        'base_level' => (string)$row['base_level'],
        'base_level_label' => label_for((string)$row['base_level']),
        'assigned_level' => (string)$row['assigned_level'],
        'assigned_level_label' => label_for((string)$row['assigned_level']),
        'listening_level' => $row['listening_level'] ?? null,
        'listening_level_label' => $row['listening_level'] !== null ? label_for((string)$row['listening_level']) : null,
        'estimated_minutes' => [
            'min' => (int)$row['estimated_minutes_min'],
            'max' => (int)$row['estimated_minutes_max'],
        ],
        'targets' => [
            'vocabulary_total' => (int)$row['target_vocabulary_total'],
            'vocabulary_review' => (int)$row['target_vocabulary_review'],
            'practice_filling' => (int)$row['target_practice_filling'],
            'practice_reading' => (int)$row['target_practice_reading'],
            'reading_articles' => (int)$row['target_reading_articles'],
            'listening_items' => (int)$row['target_listening_items'],
            'wrong_questions_min' => (int)$row['target_wrong_questions_min'],
            'wrong_questions_max' => (int)$row['target_wrong_questions_max'],
        ],
        'progress' => [
            'vocabulary_completed_count' => (int)($row['vocabulary_completed_count'] ?? 0),
            'vocabulary_review_completed_count' => (int)($row['vocabulary_review_completed_count'] ?? 0),
            'vocabulary_correct_count' => (int)($row['vocabulary_correct_count'] ?? 0),
            'vocabulary_answered_count' => (int)($row['vocabulary_answered_count'] ?? 0),
            'practice_filling_completed_count' => (int)($row['practice_filling_completed_count'] ?? 0),
            'practice_reading_completed_count' => (int)($row['practice_reading_completed_count'] ?? 0),
            'reading_completed_count' => (int)($row['reading_completed_count'] ?? 0),
            'listening_completed_count' => (int)($row['listening_completed_count'] ?? 0),
            'wrong_review_completed_count' => (int)($row['wrong_review_completed_count'] ?? 0),
            'achieved_level' => (string)($row['achieved_level'] ?? 'none'),
            'achieved_level_label' => label_for((string)($row['achieved_level'] ?? 'none')),
            'progress_percent' => (float)($row['progress_percent'] ?? 0),
        ],
        'adjustment_reasons' => $reasons,
        'completed' => $completed,
        'completed_at' => $row['completed_at'] ?? null,
    ];
}

function rules(): void
{
    current_auth();
    $items = [];
    foreach (active_rules(require_sql()) as $row) {
        $items[] = [
            'level_key' => (string)$row['level_key'],
            'label' => label_for((string)$row['level_key']),
            'sort_order' => (int)$row['sort_order'],
            'estimated_minutes_min' => (int)$row['estimated_minutes_min'],
            'estimated_minutes_max' => (int)$row['estimated_minutes_max'],
            'targets' => [
                'vocabulary_total' => (int)$row['target_vocabulary_total'],
                'vocabulary_review' => (int)$row['target_vocabulary_review'],
                'practice_filling' => (int)$row['target_practice_filling'],
                'practice_reading' => (int)$row['target_practice_reading'],
                'reading_articles' => (int)$row['target_reading_articles'],
                'listening_items' => (int)$row['target_listening_items'],
                'wrong_questions_min' => (int)$row['target_wrong_questions_min'],
                'wrong_questions_max' => (int)$row['target_wrong_questions_max'],
            ],
        ];
    }
    \toeic_app_api\ok(['items' => $items]);
}

function today(): void
{
    $auth = current_auth();
    $sql = require_sql();
    $planId = ensure_today_plan($sql, (int)$auth['user']['id']);
    \toeic_app_api\ok(payload_for_plan($sql, $planId));
}

function history(): void
{
    $auth = current_auth();
    $sql = require_sql();
    $today = today_string($sql);
    $from = \ShTools\request::get('from', null);
    $to = \ShTools\request::get('to', null);
    $fromDate = $from === null ? (new \DateTimeImmutable($today))->modify('-29 day')->format('Y-m-d') : valid_date_string($from, 'from');
    $toDate = $to === null ? $today : valid_date_string($to, 'to');
    if ($fromDate > $toDate) {
        \toeic_app_api\fail(400, 'Invalid date range', 'INVALID_TASK_DATE');
    }
    $page = \toeic_app_api\int_value(\ShTools\request::get('page', 1), 1, 1, 9999);
    $perPage = \toeic_app_api\int_value(\ShTools\request::get('per_page', 30), 30, 1, 100);
    $offset = ($page - 1) * $perPage;
    $rows = $sql->select(
        "SELECT p.task_date, p.assigned_level, p.status, p.completed_at,
                g.achieved_level, g.progress_percent
         FROM daily_task_plans p
         LEFT JOIN daily_task_progress g ON g.plan_id = p.id
         WHERE p.user_id = ? AND p.task_date BETWEEN ? AND ?
         ORDER BY p.task_date DESC
         LIMIT {$perPage} OFFSET {$offset}",
        [(int)$auth['user']['id'], $fromDate, $toDate],
        'iss'
    );
    foreach ($rows as &$row) {
        $row['assigned_level_label'] = label_for((string)$row['assigned_level']);
        $row['achieved_level'] = (string)($row['achieved_level'] ?? 'none');
        $row['achieved_level_label'] = label_for((string)$row['achieved_level']);
        $row['progress_percent'] = (float)($row['progress_percent'] ?? 0);
        $row['completed'] = (string)($row['status'] ?? '') === 'completed';
    }
    unset($row);
    \toeic_app_api\ok(['page' => $page, 'per_page' => $perPage, 'items' => $rows]);
}

function preference(): void
{
    $auth = current_auth();
    $sql = require_sql();
    $userId = (int)$auth['user']['id'];
    $profile = ensure_profile($sql, $userId);
    $data = body();
    $updates = [];
    $params = [];
    $types = '';

    if (array_key_exists('default_level', $data)) {
        $level = \toeic_app_api\str_value($data, 'default_level');
        if (rule_by_level($sql, $level) === null) {
            \toeic_app_api\fail(400, 'Invalid daily task level', 'INVALID_DAILY_TASK_LEVEL');
        }
        $updates[] = 'default_level = ?';
        $params[] = $level;
        $types .= 's';
        $profile['default_level'] = $level;
    }
    if (array_key_exists('auto_adjust_enabled', $data)) {
        $enabled = \toeic_app_api\bool_value($data['auto_adjust_enabled'] ?? true) ? 1 : 0;
        $updates[] = 'auto_adjust_enabled = ?';
        $params[] = $enabled;
        $types .= 'i';
        $profile['auto_adjust_enabled'] = $enabled;
    }
    if (!empty($updates)) {
        $params[] = $userId;
        $types .= 'i';
        $sql->execute_sql(
            'UPDATE daily_task_user_profiles SET ' . implode(', ', $updates) . ', updated_at = NOW() WHERE user_id = ?',
            $params,
            $types
        );
    }

    \toeic_app_api\ok([
        'default_level' => (string)$profile['default_level'],
        'default_level_label' => label_for((string)$profile['default_level']),
        'auto_adjust_enabled' => (bool)((int)$profile['auto_adjust_enabled']),
    ], 'preference_updated');
}

function recalculate(): void
{
    $auth = current_auth();
    $sql = require_sql();
    $data = body();
    $date = array_key_exists('task_date', $data)
        ? valid_date_string($data['task_date'], 'task_date')
        : today_string($sql);
    $planId = plan_id_for_date($sql, (int)$auth['user']['id'], $date);
    $payload = recalculate_plan($sql, $planId);
    \toeic_app_api\ok([
        'task_date' => $payload['task_date'],
        'progress_percent' => $payload['progress']['progress_percent'],
        'achieved_level' => $payload['progress']['achieved_level'],
        'completed' => $payload['completed'],
    ], 'recalculated');
}

function record_activity_safe(
    int $userId,
    string $activityType,
    string $sourceType,
    string $sourceRef,
    int $completedCount,
    int $reviewCount = 0,
    int $correctCount = 0,
    int $totalCount = 0
): void {
    try {
        record_activity($userId, $activityType, $sourceType, $sourceRef, $completedCount, $reviewCount, $correctCount, $totalCount);
    } catch (\Throwable $e) {
        \ApiBootstrap\log_event('error', 'daily_task_event_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
    }
}

function record_activity(
    int $userId,
    string $activityType,
    string $sourceType,
    string $sourceRef,
    int $completedCount,
    int $reviewCount = 0,
    int $correctCount = 0,
    int $totalCount = 0
): void {
    $sql = require_sql();
    $planId = ensure_today_plan($sql, $userId);
    $taskDate = today_string($sql);
    $sql->execute_sql(
        "INSERT IGNORE INTO daily_task_activity_events
            (plan_id, user_id, task_date, activity_type, source_type, source_ref,
             completed_count, review_count, correct_count, total_count, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
        [$planId, $userId, $taskDate, $activityType, $sourceType, $sourceRef, $completedCount, $reviewCount, $correctCount, $totalCount],
        'iissssiiii'
    );
    recalculate_plan($sql, $planId);
}

?>
