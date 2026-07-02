-- TOEIC App daily task schema.
-- The migration CLI wraps migrations in a transaction; do not add START TRANSACTION or COMMIT here.

CREATE TABLE daily_task_level_rules (
    level_key VARCHAR(20) NOT NULL COMMENT '每日任務難度代碼，例如 simple、standard、advanced、challenge',
    sort_order TINYINT UNSIGNED NOT NULL COMMENT '任務難度排序，數字越大代表難度越高',
    title VARCHAR(50) NOT NULL COMMENT '任務難度顯示名稱；目前 seed 使用英文，前端可依 level_key 顯示中文',
    estimated_minutes_min SMALLINT UNSIGNED NOT NULL COMMENT '此難度任務預估最短完成時間，單位為分鐘',
    estimated_minutes_max SMALLINT UNSIGNED NOT NULL COMMENT '此難度任務預估最長完成時間，單位為分鐘',
    target_vocabulary_total SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日單字任務目標總數',
    target_vocabulary_review SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日複習單字目標數',
    target_practice_filling SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日 Part 5 或 filling 題目目標數',
    target_practice_reading SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日 practice reading 題目目標數',
    target_reading_articles SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日雙語閱讀文章目標篇數',
    target_listening_items SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日聽力練習目標段數',
    target_wrong_questions_min SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日錯題複習最少目標題數',
    target_wrong_questions_max SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日錯題複習最多建議題數',
    active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '此任務難度規則是否啟用',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '任務難度規則建立時間',
    updated_at DATETIME NULL COMMENT '任務難度規則最後更新時間',
    PRIMARY KEY (level_key) COMMENT '每日任務難度規則主鍵',
    UNIQUE KEY uq_daily_task_level_rules_sort_order (sort_order) COMMENT '確保任務難度排序不重複，支援升降難度查詢'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='每日任務難度規則表，定義各難度的目標練習量與預估時間';

INSERT INTO daily_task_level_rules (
    level_key,
    sort_order,
    title,
    estimated_minutes_min,
    estimated_minutes_max,
    target_vocabulary_total,
    target_vocabulary_review,
    target_practice_filling,
    target_practice_reading,
    target_reading_articles,
    target_listening_items,
    target_wrong_questions_min,
    target_wrong_questions_max,
    active
)
VALUES
    ('simple', 1, 'Simple', 5, 10, 15, 6, 5, 0, 0, 0, 0, 0, 1),
    ('standard', 2, 'Standard', 15, 25, 15, 6, 5, 0, 1, 0, 0, 0, 1),
    ('advanced', 3, 'Advanced', 30, 45, 20, 8, 10, 0, 1, 1, 3, 5, 1),
    ('challenge', 4, 'Challenge', 45, 90, 20, 8, 15, 0, 4, 3, 3, 5, 1);

CREATE TABLE daily_task_user_profiles (
    user_id BIGINT UNSIGNED NOT NULL COMMENT '每日任務設定所屬使用者 ID',
    default_level VARCHAR(20) NOT NULL DEFAULT 'standard' COMMENT '使用者目前預設每日任務難度，新帳號預設為 standard',
    auto_adjust_enabled TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否允許系統依完成狀況自動升降任務難度',
    last_adjusted_on DATE NULL COMMENT '系統上次自動調整任務難度的日期',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '每日任務使用者設定建立時間',
    updated_at DATETIME NULL COMMENT '每日任務使用者設定最後更新時間',
    PRIMARY KEY (user_id) COMMENT '每日任務使用者設定主鍵，一位使用者一筆設定',
    CONSTRAINT fk_daily_task_user_profiles_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_daily_task_user_profiles_level
        FOREIGN KEY (default_level) REFERENCES daily_task_level_rules(level_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='使用者每日任務偏好與預設難度設定表';

INSERT INTO daily_task_user_profiles (user_id, default_level, auto_adjust_enabled, created_at)
SELECT id, 'standard', 1, NOW()
FROM app_users
WHERE NOT EXISTS (
    SELECT 1
    FROM daily_task_user_profiles p
    WHERE p.user_id = app_users.id
);

CREATE TABLE daily_task_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '每日任務計畫主鍵',
    user_id BIGINT UNSIGNED NOT NULL COMMENT '每日任務計畫所屬使用者 ID',
    task_date DATE NOT NULL COMMENT '每日任務日期，以伺服器時區日期為準',
    base_level VARCHAR(20) NOT NULL COMMENT '產生任務時使用者設定的基準難度',
    assigned_level VARCHAR(20) NOT NULL COMMENT '今日實際指派的任務難度',
    listening_level VARCHAR(20) NULL COMMENT '今日聽力任務使用的難度，可因完成率低而低於 assigned_level',
    target_vocabulary_total SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日單字任務目標總數快照',
    target_vocabulary_review SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日複習單字目標數快照',
    target_practice_filling SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日 Part 5 或 filling 題目目標數快照',
    target_practice_reading SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日 practice reading 題目目標數快照',
    target_reading_articles SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日雙語閱讀文章目標篇數快照',
    target_listening_items SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日聽力練習目標段數快照',
    target_wrong_questions_min SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日錯題複習最少目標題數快照',
    target_wrong_questions_max SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日錯題複習最多建議題數快照',
    adjustment_reasons TEXT NULL COMMENT '今日任務調整原因，建議儲存 JSON 字串',
    status VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT '每日任務狀態，例如 active、completed、expired',
    generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '每日任務產生時間',
    completed_at DATETIME NULL COMMENT '每日任務完成時間，未完成時為 NULL',
    PRIMARY KEY (id) COMMENT '每日任務計畫主鍵',
    UNIQUE KEY uq_daily_task_plans_user_date (user_id, task_date) COMMENT '確保每位使用者每日只有一份任務快照',
    KEY idx_daily_task_plans_user_status (user_id, status, task_date) COMMENT '支援依使用者、狀態與日期查詢每日任務',
    KEY idx_daily_task_plans_date_level (task_date, assigned_level) COMMENT '支援依日期與任務難度統計每日任務',
    CONSTRAINT fk_daily_task_plans_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_daily_task_plans_base_level
        FOREIGN KEY (base_level) REFERENCES daily_task_level_rules(level_key),
    CONSTRAINT fk_daily_task_plans_assigned_level
        FOREIGN KEY (assigned_level) REFERENCES daily_task_level_rules(level_key),
    CONSTRAINT fk_daily_task_plans_listening_level
        FOREIGN KEY (listening_level) REFERENCES daily_task_level_rules(level_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='每日任務計畫快照表，保存使用者每天被指派的任務目標';

CREATE TABLE daily_task_progress (
    plan_id BIGINT UNSIGNED NOT NULL COMMENT '對應的每日任務計畫 ID',
    user_id BIGINT UNSIGNED NOT NULL COMMENT '每日任務進度所屬使用者 ID',
    task_date DATE NOT NULL COMMENT '每日任務進度日期',
    vocabulary_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成單字數',
    vocabulary_review_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成複習單字數',
    vocabulary_correct_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日單字答對數',
    vocabulary_answered_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日單字作答總數',
    practice_filling_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成 Part 5 或 filling 題數',
    practice_reading_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成 practice reading 題數',
    reading_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成雙語閱讀文章篇數',
    listening_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成聽力練習段數',
    wrong_review_completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '今日已完成錯題複習題數',
    achieved_level VARCHAR(20) NOT NULL DEFAULT 'none' COMMENT '依目前完成量推算已達成的任務難度，未達任一難度時為 none',
    progress_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT '今日任務完成百分比，範圍 0.00 到 100.00',
    updated_at DATETIME NULL COMMENT '每日任務進度最後更新時間',
    PRIMARY KEY (plan_id) COMMENT '每日任務進度主鍵，與每日任務計畫一對一',
    UNIQUE KEY uq_daily_task_progress_user_date (user_id, task_date) COMMENT '確保每位使用者每日只有一筆任務進度',
    KEY idx_daily_task_progress_date_level (task_date, achieved_level) COMMENT '支援依日期與達成難度統計每日任務進度',
    CONSTRAINT fk_daily_task_progress_plan
        FOREIGN KEY (plan_id) REFERENCES daily_task_plans(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_daily_task_progress_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='每日任務完成進度表，保存各項任務的當日完成量';

CREATE TABLE daily_task_activity_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '每日任務完成事件主鍵',
    plan_id BIGINT UNSIGNED NOT NULL COMMENT '事件所屬每日任務計畫 ID',
    user_id BIGINT UNSIGNED NOT NULL COMMENT '事件所屬使用者 ID',
    task_date DATE NOT NULL COMMENT '事件計入的每日任務日期',
    activity_type VARCHAR(32) NOT NULL COMMENT '任務活動類型，例如 vocabulary、practice_filling、reading、listening、wrong_review',
    source_type VARCHAR(32) NOT NULL COMMENT '事件來源類型，例如 vocabulary_attempt、practice_attempt、reading_article',
    source_ref VARCHAR(128) NOT NULL COMMENT '事件來源識別值，例如 attempt_id 或 article_id',
    completed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '此事件貢獻的完成數量',
    review_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '此事件貢獻的複習數量，主要用於單字複習任務',
    correct_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '此事件答對數量，用於近期正確率計算',
    total_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '此事件作答總數，用於近期正確率計算',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '每日任務完成事件建立時間',
    PRIMARY KEY (id) COMMENT '每日任務完成事件主鍵',
    UNIQUE KEY uq_daily_task_activity_events_source (user_id, task_date, source_type, source_ref) COMMENT '避免同一來源事件於同一天重複計入每日任務',
    KEY idx_daily_task_activity_events_plan_type (plan_id, activity_type) COMMENT '支援依每日任務與活動類型彙總完成事件',
    KEY idx_daily_task_activity_events_user_date (user_id, task_date) COMMENT '支援依使用者與日期查詢完成事件',
    CONSTRAINT fk_daily_task_activity_events_plan
        FOREIGN KEY (plan_id) REFERENCES daily_task_plans(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_daily_task_activity_events_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='每日任務完成事件表，用於防止同一 attempt 或文章重複計入';

ALTER TABLE practice_attempts
    ADD COLUMN source_type VARCHAR(32) NOT NULL DEFAULT 'regular' COMMENT '練習 attempt 來源類型，例如 regular 或 wrong_review' AFTER type,
    ADD COLUMN source_ref VARCHAR(128) NULL COMMENT '練習 attempt 來源識別值，例如錯題複習批次或其他來源 ID' AFTER source_type,
    ADD KEY idx_practice_attempts_source (user_id, source_type, started_at) COMMENT '支援依使用者與 attempt 來源查詢練習紀錄';
