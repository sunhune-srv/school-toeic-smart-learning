ALTER TABLE app_user_sessions DROP FOREIGN KEY fk_app_user_sessions_user;
ALTER TABLE user_preferences DROP FOREIGN KEY fk_user_preferences_user;
ALTER TABLE study_time_logs DROP FOREIGN KEY fk_study_time_logs_user;
ALTER TABLE user_vocabulary_sets DROP FOREIGN KEY fk_user_vocabulary_sets_user;
ALTER TABLE user_vocabulary_sets DROP FOREIGN KEY fk_user_vocabulary_sets_session;
ALTER TABLE user_vocabulary_set_items DROP FOREIGN KEY fk_user_vocabulary_set_items_set;
ALTER TABLE user_vocabulary_set_items DROP FOREIGN KEY fk_user_vocabulary_set_items_word;
ALTER TABLE user_vocabulary_exposures DROP FOREIGN KEY fk_user_vocabulary_exposures_user;
ALTER TABLE user_vocabulary_exposures DROP FOREIGN KEY fk_user_vocabulary_exposures_word;
ALTER TABLE vocabulary_attempts DROP FOREIGN KEY fk_vocabulary_attempts_user;
ALTER TABLE vocabulary_attempt_items DROP FOREIGN KEY fk_vocabulary_attempt_items_attempt;
ALTER TABLE vocabulary_attempt_items DROP FOREIGN KEY fk_vocabulary_attempt_items_word;
ALTER TABLE reading_article_vocab DROP FOREIGN KEY fk_reading_article_vocab_article;
ALTER TABLE reading_article_vocab DROP FOREIGN KEY fk_reading_article_vocab_word;
ALTER TABLE reading_progress DROP FOREIGN KEY fk_reading_progress_user;
ALTER TABLE reading_progress DROP FOREIGN KEY fk_reading_progress_article;
ALTER TABLE listening_questions DROP FOREIGN KEY fk_listening_questions_item;
ALTER TABLE listening_question_options DROP FOREIGN KEY fk_listening_question_options_question;
ALTER TABLE listening_attempts DROP FOREIGN KEY fk_listening_attempts_user;
ALTER TABLE listening_attempt_answers DROP FOREIGN KEY fk_listening_attempt_answers_attempt;
ALTER TABLE listening_attempt_answers DROP FOREIGN KEY fk_listening_attempt_answers_question;
ALTER TABLE practice_questions DROP FOREIGN KEY fk_practice_questions_passage;
ALTER TABLE practice_options DROP FOREIGN KEY fk_practice_options_question;
ALTER TABLE practice_attempts DROP FOREIGN KEY fk_practice_attempts_user;
ALTER TABLE practice_attempt_questions DROP FOREIGN KEY fk_practice_attempt_questions_attempt;
ALTER TABLE practice_attempt_questions DROP FOREIGN KEY fk_practice_attempt_questions_question;
ALTER TABLE practice_attempt_answers DROP FOREIGN KEY fk_practice_attempt_answers_attempt;
ALTER TABLE practice_attempt_answers DROP FOREIGN KEY fk_practice_attempt_answers_question;
ALTER TABLE wrong_questions DROP FOREIGN KEY fk_wrong_questions_user;

ALTER TABLE schema_migrations
    MODIFY COLUMN version VARCHAR(64) NOT NULL COMMENT 'Migration 版本號，對應 migration 檔名前綴',
    MODIFY COLUMN description VARCHAR(255) NOT NULL COMMENT 'Migration 說明，通常由檔名描述轉換而來',
    MODIFY COLUMN filename VARCHAR(255) NOT NULL COMMENT 'Migration 檔案名稱',
    MODIFY COLUMN checksum VARCHAR(128) NOT NULL COMMENT 'Migration 檔案 checksum，用於偵測已套用檔案是否被修改',
    MODIFY COLUMN executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Migration 成功套用時間',
    MODIFY COLUMN execution_ms INT NOT NULL DEFAULT 0 COMMENT 'Migration 執行耗時毫秒',
    MODIFY COLUMN installed_by VARCHAR(128) NOT NULL DEFAULT '' COMMENT '執行 migration 的系統使用者',
    MODIFY COLUMN app_env VARCHAR(64) NOT NULL DEFAULT '' COMMENT '執行 migration 時的應用環境',
    MODIFY COLUMN hostname VARCHAR(255) NOT NULL DEFAULT '' COMMENT '執行 migration 的主機名稱',
    MODIFY COLUMN baseline TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否為 baseline 標記而非實際執行';

ALTER TABLE schema_migration_attempts
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Migration attempt 主鍵',
    MODIFY COLUMN version VARCHAR(64) NOT NULL COMMENT '嘗試執行的 migration 版本號',
    MODIFY COLUMN filename VARCHAR(255) NOT NULL COMMENT '嘗試執行的 migration 檔案名稱',
    MODIFY COLUMN checksum VARCHAR(128) NOT NULL COMMENT '嘗試執行時的 migration 檔案 checksum',
    MODIFY COLUMN attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Migration 嘗試執行時間',
    MODIFY COLUMN execution_ms INT NOT NULL DEFAULT 0 COMMENT '本次嘗試執行耗時毫秒',
    MODIFY COLUMN success TINYINT(1) NOT NULL DEFAULT 0 COMMENT '本次嘗試是否成功',
    MODIFY COLUMN error_message TEXT NULL COMMENT '本次嘗試失敗時的錯誤訊息',
    MODIFY COLUMN run_id VARCHAR(128) NOT NULL COMMENT '本次 migration 執行批次識別碼';

ALTER TABLE app_users
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '使用者主鍵',
    MODIFY COLUMN account VARCHAR(64) NOT NULL COMMENT '使用者登入帳號，需唯一',
    MODIFY COLUMN email VARCHAR(255) NOT NULL COMMENT '使用者 Email，需唯一，可用於登入與通知',
    MODIFY COLUMN name VARCHAR(100) NOT NULL COMMENT '使用者顯示姓名',
    MODIFY COLUMN password_hash VARCHAR(255) NOT NULL COMMENT '密碼雜湊值，不保存明文密碼',
    MODIFY COLUMN email_verified_at DATETIME NULL COMMENT 'Email 驗證完成時間，NULL 代表尚未驗證',
    MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT '帳號狀態，例如 active 或 disabled',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '使用者建立時間',
    MODIFY COLUMN updated_at DATETIME NULL DEFAULT NULL COMMENT '使用者資料最後更新時間';

ALTER TABLE app_user_sessions
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '登入工作階段主鍵',
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '所屬使用者 ID',
    MODIFY COLUMN token_hash CHAR(64) NOT NULL COMMENT 'Access token 的 HMAC SHA-256 hash，用於驗證登入狀態',
    MODIFY COLUMN device_id VARCHAR(128) NULL COMMENT 'App 裝置 ID，由前端或 App 提供',
    MODIFY COLUMN device_name VARCHAR(128) NULL COMMENT '裝置名稱，例如 iPhone 或 Android 型號',
    MODIFY COLUMN ip_address VARCHAR(45) NULL COMMENT '建立或最近使用此 session 的 IP 位址',
    MODIFY COLUMN user_agent VARCHAR(255) NULL COMMENT '建立 session 時的 User-Agent 摘要',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登入工作階段建立時間',
    MODIFY COLUMN last_seen_at DATETIME NULL COMMENT '此 session 最近一次成功驗證時間',
    MODIFY COLUMN expires_at DATETIME NOT NULL COMMENT '此 session 到期時間',
    MODIFY COLUMN revoked_at DATETIME NULL COMMENT '此 session 被登出或撤銷時間，NULL 代表未撤銷';

ALTER TABLE user_preferences
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '偏好設定所屬使用者 ID',
    MODIFY COLUMN daily_goal_minutes INT UNSIGNED NOT NULL DEFAULT 30 COMMENT '每日學習目標分鐘數',
    MODIFY COLUMN notification_enabled TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否開啟通知',
    MODIFY COLUMN preferred_practice_type VARCHAR(32) NULL COMMENT '偏好練習類型，例如 reading 或 filling',
    MODIFY COLUMN learning_level VARCHAR(32) NULL COMMENT '使用者自訂或系統判斷的學習程度',
    MODIFY COLUMN ui_language VARCHAR(16) NOT NULL DEFAULT 'zh-TW' COMMENT '介面語言代碼',
    MODIFY COLUMN updated_at DATETIME NULL COMMENT '偏好設定最後更新時間';

ALTER TABLE study_time_logs
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '學習時間紀錄主鍵',
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '學習時間所屬使用者 ID',
    MODIFY COLUMN activity_type VARCHAR(32) NOT NULL DEFAULT 'general' COMMENT '學習活動類型，例如 vocabulary、reading、listening、practice',
    MODIFY COLUMN spent_seconds INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '本次回報學習秒數',
    MODIFY COLUMN started_at DATETIME NULL COMMENT '本次學習開始時間，由前端回報時可填',
    MODIFY COLUMN logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '後端寫入此筆學習時間紀錄的時間';

ALTER TABLE vocabulary_words
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '單字主鍵',
    MODIFY COLUMN word_en VARCHAR(100) NOT NULL COMMENT '英文單字或片語',
    MODIFY COLUMN word_zh VARCHAR(255) NOT NULL COMMENT '中文翻譯或說明',
    MODIFY COLUMN part_of_speech VARCHAR(32) NULL COMMENT '詞性，例如 noun、verb、adjective',
    MODIFY COLUMN difficulty VARCHAR(32) NULL COMMENT '單字難度標記',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '單字建立時間';

ALTER TABLE user_vocabulary_sets
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '使用者單字組主鍵',
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '取得此單字組的使用者 ID',
    MODIFY COLUMN user_session_id BIGINT UNSIGNED NULL COMMENT '取得此單字組時的登入工作階段 ID',
    MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'current' COMMENT '單字組狀態，例如 current 或 archived',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '單字組建立時間';

ALTER TABLE user_vocabulary_set_items
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '單字組明細主鍵',
    MODIFY COLUMN set_id BIGINT UNSIGNED NOT NULL COMMENT '所屬單字組 ID',
    MODIFY COLUMN word_id BIGINT UNSIGNED NOT NULL COMMENT '單字 ID',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '單字加入單字組的時間';

ALTER TABLE user_vocabulary_exposures
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '看過此單字的使用者 ID',
    MODIFY COLUMN word_id BIGINT UNSIGNED NOT NULL COMMENT '已派發或看過的單字 ID',
    MODIFY COLUMN first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '使用者第一次看過此單字的時間',
    MODIFY COLUMN last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '使用者最近一次看過此單字的時間',
    MODIFY COLUMN seen_count INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '此單字已派發或看過的累計次數';

ALTER TABLE vocabulary_attempts
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '單字練習 attempt 主鍵',
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '作答使用者 ID',
    MODIFY COLUMN mode VARCHAR(32) NOT NULL DEFAULT 'zh_to_en' COMMENT '單字練習模式，例如 zh_to_en',
    MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'in_progress' COMMENT '作答狀態，例如 in_progress 或 submitted',
    MODIFY COLUMN started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '單字練習開始時間',
    MODIFY COLUMN submitted_at DATETIME NULL COMMENT '單字練習提交時間',
    MODIFY COLUMN correct_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '答對題數',
    MODIFY COLUMN total_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '總題數';

ALTER TABLE vocabulary_attempt_items
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '單字練習明細主鍵',
    MODIFY COLUMN attempt_id BIGINT UNSIGNED NOT NULL COMMENT '所屬單字練習 attempt ID',
    MODIFY COLUMN word_id BIGINT UNSIGNED NOT NULL COMMENT '作答單字 ID',
    MODIFY COLUMN prompt VARCHAR(255) NOT NULL COMMENT '題目提示文字',
    MODIFY COLUMN correct_answer VARCHAR(100) NOT NULL COMMENT '正確答案快照',
    MODIFY COLUMN user_answer VARCHAR(255) NULL COMMENT '使用者輸入答案',
    MODIFY COLUMN is_correct TINYINT(1) NULL COMMENT '是否答對，NULL 代表尚未批改',
    MODIFY COLUMN answered_at DATETIME NULL COMMENT '此題作答或批改時間';

ALTER TABLE reading_articles
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '閱讀文章主鍵',
    MODIFY COLUMN title VARCHAR(255) NOT NULL COMMENT '文章標題',
    MODIFY COLUMN content_en MEDIUMTEXT NOT NULL COMMENT '英文原文內容',
    MODIFY COLUMN content_zh MEDIUMTEXT NOT NULL COMMENT '中文翻譯內容',
    MODIFY COLUMN image_path VARCHAR(255) NULL COMMENT '文章附圖路徑或 URL',
    MODIFY COLUMN difficulty VARCHAR(32) NULL COMMENT '文章難度',
    MODIFY COLUMN category VARCHAR(64) NULL COMMENT '文章分類',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '文章建立時間';

ALTER TABLE reading_article_vocab
    MODIFY COLUMN article_id BIGINT UNSIGNED NOT NULL COMMENT '閱讀文章 ID',
    MODIFY COLUMN word_id BIGINT UNSIGNED NOT NULL COMMENT '文章相關單字 ID';

ALTER TABLE reading_progress
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '閱讀進度所屬使用者 ID',
    MODIFY COLUMN article_id BIGINT UNSIGNED NOT NULL COMMENT '閱讀文章 ID',
    MODIFY COLUMN spent_seconds INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '此使用者在文章上的累計閱讀秒數',
    MODIFY COLUMN completed TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否已完成閱讀',
    MODIFY COLUMN first_read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '第一次閱讀時間',
    MODIFY COLUMN last_read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '最近一次閱讀時間',
    MODIFY COLUMN completed_at DATETIME NULL COMMENT '完成閱讀時間';

ALTER TABLE listening_items
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '聽力素材主鍵',
    MODIFY COLUMN part TINYINT UNSIGNED NOT NULL COMMENT 'TOEIC 聽力 Part，範圍 1 到 4',
    MODIFY COLUMN title VARCHAR(255) NULL COMMENT '聽力素材標題',
    MODIFY COLUMN description TEXT NULL COMMENT '聽力素材說明或題目描述',
    MODIFY COLUMN audio_path VARCHAR(255) NOT NULL COMMENT '音檔路徑或 URL',
    MODIFY COLUMN image_path VARCHAR(255) NULL COMMENT '圖片路徑或 URL，主要供 Part 1 使用',
    MODIFY COLUMN transcript_en MEDIUMTEXT NULL COMMENT '英文逐字稿',
    MODIFY COLUMN transcript_zh MEDIUMTEXT NULL COMMENT '中文翻譯或說明',
    MODIFY COLUMN difficulty VARCHAR(32) NULL COMMENT '聽力素材難度',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '聽力素材建立時間';

ALTER TABLE listening_questions
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '聽力題目主鍵',
    MODIFY COLUMN item_id BIGINT UNSIGNED NOT NULL COMMENT '所屬聽力素材 ID',
    MODIFY COLUMN question_text TEXT NOT NULL COMMENT '聽力題目文字',
    MODIFY COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '同一素材內的題目排序';

ALTER TABLE listening_question_options
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '聽力選項主鍵',
    MODIFY COLUMN question_id BIGINT UNSIGNED NOT NULL COMMENT '所屬聽力題目 ID',
    MODIFY COLUMN option_text TEXT NOT NULL COMMENT '選項文字',
    MODIFY COLUMN is_correct TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否為正確選項',
    MODIFY COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '同一題目內的選項排序';

ALTER TABLE listening_attempts
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '聽力練習 attempt 主鍵',
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '作答使用者 ID',
    MODIFY COLUMN part TINYINT UNSIGNED NOT NULL COMMENT '本次練習的 TOEIC 聽力 Part',
    MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'in_progress' COMMENT '作答狀態，例如 in_progress 或 submitted',
    MODIFY COLUMN started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '聽力練習開始時間',
    MODIFY COLUMN submitted_at DATETIME NULL COMMENT '聽力練習提交時間',
    MODIFY COLUMN correct_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '答對題數',
    MODIFY COLUMN total_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '總題數';

ALTER TABLE listening_attempt_answers
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '聽力答案明細主鍵',
    MODIFY COLUMN attempt_id BIGINT UNSIGNED NOT NULL COMMENT '所屬聽力練習 attempt ID',
    MODIFY COLUMN question_id BIGINT UNSIGNED NOT NULL COMMENT '聽力題目 ID',
    MODIFY COLUMN selected_option_id BIGINT UNSIGNED NULL COMMENT '使用者選擇的選項 ID，NULL 代表未作答',
    MODIFY COLUMN correct_option_id BIGINT UNSIGNED NOT NULL COMMENT '正確選項 ID 快照',
    MODIFY COLUMN is_correct TINYINT(1) NULL COMMENT '是否答對，NULL 代表尚未批改',
    MODIFY COLUMN answered_at DATETIME NULL COMMENT '此題作答或批改時間';

ALTER TABLE practice_passages
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '刷題文章或段落主鍵',
    MODIFY COLUMN type VARCHAR(32) NOT NULL COMMENT '題型，例如 reading 或 filling',
    MODIFY COLUMN title VARCHAR(255) NULL COMMENT '題組文章或段落標題',
    MODIFY COLUMN content TEXT NULL COMMENT '題組文章或段落內容',
    MODIFY COLUMN explanation TEXT NULL COMMENT '題組文章或段落解析或補充說明',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '題組文章或段落建立時間';

ALTER TABLE practice_questions
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '刷題題目主鍵',
    MODIFY COLUMN passage_id BIGINT UNSIGNED NULL COMMENT '所屬題組文章或段落 ID',
    MODIFY COLUMN type VARCHAR(32) NOT NULL COMMENT '題型，例如 reading 或 filling',
    MODIFY COLUMN part TINYINT UNSIGNED NULL COMMENT 'TOEIC Part 或內部分類',
    MODIFY COLUMN question_text TEXT NOT NULL COMMENT '題目文字',
    MODIFY COLUMN explanation TEXT NULL COMMENT '題目解析',
    MODIFY COLUMN difficulty VARCHAR(32) NULL COMMENT '題目難度',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '題目建立時間';

ALTER TABLE practice_options
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '刷題選項主鍵',
    MODIFY COLUMN question_id BIGINT UNSIGNED NOT NULL COMMENT '所屬刷題題目 ID',
    MODIFY COLUMN option_text TEXT NOT NULL COMMENT '選項文字',
    MODIFY COLUMN is_correct TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否為正確選項',
    MODIFY COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '同一題目內的選項排序';

ALTER TABLE practice_attempts
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '刷題練習 attempt 主鍵',
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '作答使用者 ID',
    MODIFY COLUMN type VARCHAR(32) NOT NULL COMMENT '本次刷題題型，例如 reading 或 filling',
    MODIFY COLUMN requested_question_count INT UNSIGNED NOT NULL COMMENT '使用者要求的題目數',
    MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'in_progress' COMMENT '作答狀態，例如 in_progress 或 submitted',
    MODIFY COLUMN started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '刷題練習開始時間',
    MODIFY COLUMN submitted_at DATETIME NULL COMMENT '刷題練習提交時間',
    MODIFY COLUMN correct_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '答對題數',
    MODIFY COLUMN total_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '總題數';

ALTER TABLE practice_attempt_questions
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '刷題 attempt 題目快照主鍵',
    MODIFY COLUMN attempt_id BIGINT UNSIGNED NOT NULL COMMENT '所屬刷題 attempt ID',
    MODIFY COLUMN question_id BIGINT UNSIGNED NOT NULL COMMENT '刷題題目 ID',
    MODIFY COLUMN passage_id BIGINT UNSIGNED NULL COMMENT '題目所屬文章或段落 ID 快照',
    MODIFY COLUMN correct_option_id BIGINT UNSIGNED NOT NULL COMMENT '正確選項 ID 快照',
    MODIFY COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '本次 attempt 中的題目排序';

ALTER TABLE practice_attempt_answers
    MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '刷題答案明細主鍵',
    MODIFY COLUMN attempt_id BIGINT UNSIGNED NOT NULL COMMENT '所屬刷題 attempt ID',
    MODIFY COLUMN question_id BIGINT UNSIGNED NOT NULL COMMENT '刷題題目 ID',
    MODIFY COLUMN selected_option_id BIGINT UNSIGNED NULL COMMENT '使用者選擇的選項 ID，NULL 代表未作答',
    MODIFY COLUMN correct_option_id BIGINT UNSIGNED NOT NULL COMMENT '正確選項 ID 快照',
    MODIFY COLUMN is_correct TINYINT(1) NULL COMMENT '是否答對，NULL 代表尚未批改',
    MODIFY COLUMN answered_at DATETIME NULL COMMENT '此題作答或批改時間';

ALTER TABLE wrong_questions
    MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL COMMENT '錯題所屬使用者 ID',
    MODIFY COLUMN question_type VARCHAR(32) NOT NULL COMMENT '錯題題型，例如 reading、filling 或 listening',
    MODIFY COLUMN question_id BIGINT UNSIGNED NOT NULL COMMENT '錯題題目 ID',
    MODIFY COLUMN wrong_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '累計答錯次數',
    MODIFY COLUMN consecutive_correct_count INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '連續答對次數，達 3 次可移除錯題',
    MODIFY COLUMN last_user_answer TEXT NULL COMMENT '最近一次錯誤作答內容或選項文字',
    MODIFY COLUMN correct_answer TEXT NULL COMMENT '正確答案內容或選項文字',
    MODIFY COLUMN last_wrong_at DATETIME NULL COMMENT '最近一次答錯時間',
    MODIFY COLUMN last_practiced_at DATETIME NULL COMMENT '最近一次練習此錯題時間',
    MODIFY COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '錯題建立時間',
    MODIFY COLUMN updated_at DATETIME NULL COMMENT '錯題最後更新時間';

ALTER TABLE app_user_sessions
    ADD CONSTRAINT fk_app_user_sessions_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;

ALTER TABLE user_preferences
    ADD CONSTRAINT fk_user_preferences_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;

ALTER TABLE study_time_logs
    ADD CONSTRAINT fk_study_time_logs_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;

ALTER TABLE user_vocabulary_sets
    ADD CONSTRAINT fk_user_vocabulary_sets_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_user_vocabulary_sets_session
        FOREIGN KEY (user_session_id) REFERENCES app_user_sessions(id)
        ON DELETE SET NULL;

ALTER TABLE user_vocabulary_set_items
    ADD CONSTRAINT fk_user_vocabulary_set_items_set
        FOREIGN KEY (set_id) REFERENCES user_vocabulary_sets(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_user_vocabulary_set_items_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE;

ALTER TABLE user_vocabulary_exposures
    ADD CONSTRAINT fk_user_vocabulary_exposures_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_user_vocabulary_exposures_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE;

ALTER TABLE vocabulary_attempts
    ADD CONSTRAINT fk_vocabulary_attempts_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;

ALTER TABLE vocabulary_attempt_items
    ADD CONSTRAINT fk_vocabulary_attempt_items_attempt
        FOREIGN KEY (attempt_id) REFERENCES vocabulary_attempts(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_vocabulary_attempt_items_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE;

ALTER TABLE reading_article_vocab
    ADD CONSTRAINT fk_reading_article_vocab_article
        FOREIGN KEY (article_id) REFERENCES reading_articles(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_reading_article_vocab_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE;

ALTER TABLE reading_progress
    ADD CONSTRAINT fk_reading_progress_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_reading_progress_article
        FOREIGN KEY (article_id) REFERENCES reading_articles(id)
        ON DELETE CASCADE;

ALTER TABLE listening_questions
    ADD CONSTRAINT fk_listening_questions_item
        FOREIGN KEY (item_id) REFERENCES listening_items(id)
        ON DELETE CASCADE;

ALTER TABLE listening_question_options
    ADD CONSTRAINT fk_listening_question_options_question
        FOREIGN KEY (question_id) REFERENCES listening_questions(id)
        ON DELETE CASCADE;

ALTER TABLE listening_attempts
    ADD CONSTRAINT fk_listening_attempts_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;

ALTER TABLE listening_attempt_answers
    ADD CONSTRAINT fk_listening_attempt_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES listening_attempts(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_listening_attempt_answers_question
        FOREIGN KEY (question_id) REFERENCES listening_questions(id)
        ON DELETE CASCADE;

ALTER TABLE practice_questions
    ADD CONSTRAINT fk_practice_questions_passage
        FOREIGN KEY (passage_id) REFERENCES practice_passages(id)
        ON DELETE SET NULL;

ALTER TABLE practice_options
    ADD CONSTRAINT fk_practice_options_question
        FOREIGN KEY (question_id) REFERENCES practice_questions(id)
        ON DELETE CASCADE;

ALTER TABLE practice_attempts
    ADD CONSTRAINT fk_practice_attempts_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;

ALTER TABLE practice_attempt_questions
    ADD CONSTRAINT fk_practice_attempt_questions_attempt
        FOREIGN KEY (attempt_id) REFERENCES practice_attempts(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_practice_attempt_questions_question
        FOREIGN KEY (question_id) REFERENCES practice_questions(id)
        ON DELETE CASCADE;

ALTER TABLE practice_attempt_answers
    ADD CONSTRAINT fk_practice_attempt_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES practice_attempts(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_practice_attempt_answers_question
        FOREIGN KEY (question_id) REFERENCES practice_questions(id)
        ON DELETE CASCADE;

ALTER TABLE wrong_questions
    ADD CONSTRAINT fk_wrong_questions_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE;
