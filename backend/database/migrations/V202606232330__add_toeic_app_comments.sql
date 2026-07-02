ALTER TABLE schema_migrations COMMENT = 'Migration 已套用版本紀錄，由框架 migration 工具維護';
ALTER TABLE schema_migration_attempts COMMENT = 'Migration 執行嘗試紀錄，由框架 migration 工具維護成功或失敗資訊';

ALTER TABLE schema_migrations
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (version) COMMENT 'Migration 版本主鍵，避免同一版本重複套用';

ALTER TABLE schema_migration_attempts
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (id) COMMENT 'Migration attempt 主鍵，用於追蹤每次執行紀錄';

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

ALTER TABLE app_users COMMENT = 'App 使用者主檔，保存登入帳號、Email、姓名、密碼雜湊與帳號狀態';
ALTER TABLE app_user_sessions COMMENT = 'App 登入工作階段，保存每個裝置的 access token hash、裝置資訊、有效期限與撤銷狀態';
ALTER TABLE user_preferences COMMENT = '使用者偏好設定，保存每日目標、通知開關、偏好題型、程度與介面語言';
ALTER TABLE study_time_logs COMMENT = '學習時間紀錄，用於首頁摘要與近七日學習時間統計';
ALTER TABLE vocabulary_words COMMENT = 'TOEIC 單字題庫，保存英文、中文、詞性與難度';
ALTER TABLE user_vocabulary_sets COMMENT = '使用者每次登入或刷新取得的單字組主檔';
ALTER TABLE user_vocabulary_set_items COMMENT = '使用者單字組明細，保存單字組包含哪些單字';
ALTER TABLE user_vocabulary_exposures COMMENT = '使用者已看過的單字紀錄，用於避免重複派發與建立單字練習題';
ALTER TABLE vocabulary_attempts COMMENT = '單字練習作答主檔，保存練習模式、狀態、開始與提交時間、成績統計';
ALTER TABLE vocabulary_attempt_items COMMENT = '單字練習作答明細，保存題目、正確答案、使用者答案與批改結果';
ALTER TABLE reading_articles COMMENT = '雙語閱讀文章題庫，保存英文原文、中文翻譯、附圖、難度與分類';
ALTER TABLE reading_article_vocab COMMENT = '閱讀文章相關單字關聯表';
ALTER TABLE reading_progress COMMENT = '使用者閱讀進度，保存文章學習時間與是否完成閱讀';
ALTER TABLE listening_items COMMENT = '聽力素材主檔，保存 TOEIC Part、音檔、圖片、逐字稿與難度';
ALTER TABLE listening_questions COMMENT = '聽力素材題目，保存每個素材底下的問題';
ALTER TABLE listening_question_options COMMENT = '聽力題目選項，保存選項文字、正確選項與排序';
ALTER TABLE listening_attempts COMMENT = '聽力練習作答主檔，保存 Part、狀態、開始與提交時間、成績統計';
ALTER TABLE listening_attempt_answers COMMENT = '聽力練習答案明細，保存使用者選項、正確選項與批改結果';
ALTER TABLE practice_passages COMMENT = '刷題練習題組文章或段落，供 reading 與 filling 題型共用';
ALTER TABLE practice_questions COMMENT = '刷題練習題目主檔，保存題型、Part、題目文字、解析與難度';
ALTER TABLE practice_options COMMENT = '刷題練習選項，保存選項文字、正確選項與排序';
ALTER TABLE practice_attempts COMMENT = '刷題練習作答主檔，保存使用者選擇題數、狀態、開始與提交時間、成績統計';
ALTER TABLE practice_attempt_questions COMMENT = '刷題練習題目快照，保存 attempt 當下抽到的題目、正確選項與排序';
ALTER TABLE practice_attempt_answers COMMENT = '刷題練習答案明細，保存使用者選項、正確選項與批改結果';
ALTER TABLE wrong_questions COMMENT = '錯題本，保存使用者錯題、錯誤次數、連續答對次數、最近答案與正確答案';

ALTER TABLE app_users
    DROP PRIMARY KEY,
    DROP INDEX uq_app_users_account,
    DROP INDEX uq_app_users_email,
    DROP INDEX idx_app_users_status,
    ADD PRIMARY KEY (id) COMMENT '使用者主鍵，用於所有使用者關聯資料',
    ADD UNIQUE KEY uq_app_users_account (account) COMMENT '確保登入帳號唯一，支援註冊與登入查詢',
    ADD UNIQUE KEY uq_app_users_email (email) COMMENT '確保 Email 唯一，支援重複 Email 驗證',
    ADD KEY idx_app_users_status (status) COMMENT '依帳號狀態篩選 active 或停用使用者';

ALTER TABLE app_user_sessions
    DROP PRIMARY KEY,
    DROP INDEX uq_app_user_sessions_token_hash,
    DROP INDEX idx_app_user_sessions_user_active,
    DROP INDEX idx_app_user_sessions_device,
    ADD PRIMARY KEY (id) COMMENT '登入工作階段主鍵',
    ADD UNIQUE KEY uq_app_user_sessions_token_hash (token_hash) COMMENT '以 access token hash 快速驗證登入狀態且避免儲存明文 token',
    ADD KEY idx_app_user_sessions_user_active (user_id, revoked_at, expires_at) COMMENT '查詢使用者目前有效或已撤銷的登入工作階段',
    ADD KEY idx_app_user_sessions_device (user_id, device_id) COMMENT '依使用者與裝置 ID 查詢或管理裝置登入';

ALTER TABLE user_preferences
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (user_id) COMMENT '以使用者 ID 作為偏好設定唯一主鍵';

ALTER TABLE study_time_logs
    DROP PRIMARY KEY,
    DROP INDEX idx_study_time_logs_user_date,
    ADD PRIMARY KEY (id) COMMENT '學習時間紀錄主鍵',
    ADD KEY idx_study_time_logs_user_date (user_id, logged_at) COMMENT '依使用者與日期範圍統計學習時間';

ALTER TABLE vocabulary_words
    DROP PRIMARY KEY,
    DROP INDEX uq_vocabulary_words_word_en,
    DROP INDEX idx_vocabulary_words_difficulty,
    ADD PRIMARY KEY (id) COMMENT '單字主鍵',
    ADD UNIQUE KEY uq_vocabulary_words_word_en (word_en) COMMENT '避免英文單字重複建檔',
    ADD KEY idx_vocabulary_words_difficulty (difficulty) COMMENT '依難度篩選或抽取單字';

ALTER TABLE user_vocabulary_sets
    DROP PRIMARY KEY,
    DROP INDEX idx_user_vocabulary_sets_current,
    DROP INDEX fk_user_vocabulary_sets_session,
    ADD PRIMARY KEY (id) COMMENT '使用者單字組主鍵',
    ADD KEY idx_user_vocabulary_sets_current (user_id, user_session_id, status, created_at) COMMENT '查詢使用者目前登入階段的 current 單字組',
    ADD KEY fk_user_vocabulary_sets_session (user_session_id) COMMENT '支援依登入工作階段關聯單字組';

ALTER TABLE user_vocabulary_set_items
    DROP PRIMARY KEY,
    DROP INDEX uq_user_vocabulary_set_items,
    DROP INDEX fk_user_vocabulary_set_items_word,
    ADD PRIMARY KEY (id) COMMENT '單字組明細主鍵',
    ADD UNIQUE KEY uq_user_vocabulary_set_items (set_id, word_id) COMMENT '避免同一單字組重複包含同一單字',
    ADD KEY fk_user_vocabulary_set_items_word (word_id) COMMENT '支援依單字查詢其被派發的單字組明細';

ALTER TABLE user_vocabulary_exposures
    DROP PRIMARY KEY,
    DROP INDEX idx_user_vocabulary_exposures_word,
    ADD PRIMARY KEY (user_id, word_id) COMMENT '同一使用者與單字只保留一筆曝光紀錄',
    ADD KEY idx_user_vocabulary_exposures_word (word_id) COMMENT '支援依單字反查曝光紀錄';

ALTER TABLE vocabulary_attempts
    DROP PRIMARY KEY,
    DROP INDEX idx_vocabulary_attempts_user_status,
    ADD PRIMARY KEY (id) COMMENT '單字練習 attempt 主鍵',
    ADD KEY idx_vocabulary_attempts_user_status (user_id, status) COMMENT '查詢使用者進行中或已提交的單字練習';

ALTER TABLE vocabulary_attempt_items
    DROP PRIMARY KEY,
    DROP INDEX uq_vocabulary_attempt_items,
    DROP INDEX fk_vocabulary_attempt_items_word,
    ADD PRIMARY KEY (id) COMMENT '單字練習明細主鍵',
    ADD UNIQUE KEY uq_vocabulary_attempt_items (attempt_id, word_id) COMMENT '避免同一次單字練習重複出現同一單字',
    ADD KEY fk_vocabulary_attempt_items_word (word_id) COMMENT '支援依單字查詢練習明細';

ALTER TABLE reading_articles
    DROP PRIMARY KEY,
    DROP INDEX idx_reading_articles_filter,
    ADD PRIMARY KEY (id) COMMENT '閱讀文章主鍵',
    ADD KEY idx_reading_articles_filter (difficulty, category) COMMENT '依難度與分類篩選閱讀文章';

ALTER TABLE reading_article_vocab
    DROP PRIMARY KEY,
    DROP INDEX fk_reading_article_vocab_word,
    ADD PRIMARY KEY (article_id, word_id) COMMENT '同一文章與單字只保留一筆關聯',
    ADD KEY fk_reading_article_vocab_word (word_id) COMMENT '支援依單字反查相關閱讀文章';

ALTER TABLE reading_progress
    DROP PRIMARY KEY,
    DROP INDEX fk_reading_progress_article,
    ADD PRIMARY KEY (user_id, article_id) COMMENT '同一使用者與文章只保留一筆閱讀進度',
    ADD KEY fk_reading_progress_article (article_id) COMMENT '支援依文章查詢閱讀進度統計';

ALTER TABLE listening_items
    DROP PRIMARY KEY,
    DROP INDEX idx_listening_items_part,
    ADD PRIMARY KEY (id) COMMENT '聽力素材主鍵',
    ADD KEY idx_listening_items_part (part, difficulty) COMMENT '依 TOEIC Part 與難度抽取聽力素材';

ALTER TABLE listening_questions
    DROP PRIMARY KEY,
    DROP INDEX idx_listening_questions_item,
    ADD PRIMARY KEY (id) COMMENT '聽力問題主鍵',
    ADD KEY idx_listening_questions_item (item_id, sort_order) COMMENT '依聽力素材與排序取得問題';

ALTER TABLE listening_question_options
    DROP PRIMARY KEY,
    DROP INDEX idx_listening_question_options_question,
    ADD PRIMARY KEY (id) COMMENT '聽力選項主鍵',
    ADD KEY idx_listening_question_options_question (question_id, sort_order) COMMENT '依聽力問題與排序取得選項';

ALTER TABLE listening_attempts
    DROP PRIMARY KEY,
    DROP INDEX idx_listening_attempts_user_part,
    ADD PRIMARY KEY (id) COMMENT '聽力練習 attempt 主鍵',
    ADD KEY idx_listening_attempts_user_part (user_id, part, started_at) COMMENT '依使用者、Part 與開始時間查詢聽力練習紀錄';

ALTER TABLE listening_attempt_answers
    DROP PRIMARY KEY,
    DROP INDEX uq_listening_attempt_answers,
    DROP INDEX fk_listening_attempt_answers_question,
    ADD PRIMARY KEY (id) COMMENT '聽力答案明細主鍵',
    ADD UNIQUE KEY uq_listening_attempt_answers (attempt_id, question_id) COMMENT '同一聽力 attempt 的同一問題只保存一筆答案',
    ADD KEY fk_listening_attempt_answers_question (question_id) COMMENT '支援依聽力問題查詢答案明細';

ALTER TABLE practice_passages
    DROP PRIMARY KEY,
    DROP INDEX idx_practice_passages_type,
    ADD PRIMARY KEY (id) COMMENT '刷題文章或段落主鍵',
    ADD KEY idx_practice_passages_type (type) COMMENT '依題型篩選刷題文章或段落';

ALTER TABLE practice_questions
    DROP PRIMARY KEY,
    DROP INDEX idx_practice_questions_type,
    DROP INDEX fk_practice_questions_passage,
    ADD PRIMARY KEY (id) COMMENT '刷題題目主鍵',
    ADD KEY idx_practice_questions_type (type, difficulty) COMMENT '依題型與難度抽取刷題題目',
    ADD KEY fk_practice_questions_passage (passage_id) COMMENT '支援依文章或段落取得其題目';

ALTER TABLE practice_options
    DROP PRIMARY KEY,
    DROP INDEX idx_practice_options_question,
    ADD PRIMARY KEY (id) COMMENT '刷題選項主鍵',
    ADD KEY idx_practice_options_question (question_id, sort_order) COMMENT '依題目與排序取得刷題選項';

ALTER TABLE practice_attempts
    DROP PRIMARY KEY,
    DROP INDEX idx_practice_attempts_user_status,
    DROP INDEX idx_practice_attempts_user_type,
    ADD PRIMARY KEY (id) COMMENT '刷題 attempt 主鍵',
    ADD KEY idx_practice_attempts_user_status (user_id, status) COMMENT '查詢使用者進行中或已提交的刷題練習',
    ADD KEY idx_practice_attempts_user_type (user_id, type, started_at) COMMENT '依使用者、題型與開始時間查詢刷題歷史';

ALTER TABLE practice_attempt_questions
    DROP PRIMARY KEY,
    DROP INDEX uq_practice_attempt_questions,
    DROP INDEX fk_practice_attempt_questions_question,
    ADD PRIMARY KEY (id) COMMENT '刷題 attempt 題目快照主鍵',
    ADD UNIQUE KEY uq_practice_attempt_questions (attempt_id, question_id) COMMENT '同一次刷題 attempt 不重複保存同一題目',
    ADD KEY fk_practice_attempt_questions_question (question_id) COMMENT '支援依刷題題目反查 attempt 題目快照';

ALTER TABLE practice_attempt_answers
    DROP PRIMARY KEY,
    DROP INDEX uq_practice_attempt_answers,
    DROP INDEX fk_practice_attempt_answers_question,
    ADD PRIMARY KEY (id) COMMENT '刷題答案明細主鍵',
    ADD UNIQUE KEY uq_practice_attempt_answers (attempt_id, question_id) COMMENT '同一次刷題 attempt 的同一題目只保存一筆答案',
    ADD KEY fk_practice_attempt_answers_question (question_id) COMMENT '支援依刷題題目查詢答案明細';

ALTER TABLE wrong_questions
    DROP PRIMARY KEY,
    DROP INDEX idx_wrong_questions_user_type,
    ADD PRIMARY KEY (user_id, question_type, question_id) COMMENT '同一使用者、題型與題目只保留一筆錯題紀錄',
    ADD KEY idx_wrong_questions_user_type (user_id, question_type, updated_at) COMMENT '依使用者、題型與更新時間查詢錯題本';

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
