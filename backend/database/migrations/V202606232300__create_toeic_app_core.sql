CREATE TABLE app_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    account VARCHAR(64) NOT NULL,
    email VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email_verified_at DATETIME NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL,
    UNIQUE KEY uq_app_users_account (account),
    UNIQUE KEY uq_app_users_email (email),
    KEY idx_app_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE app_user_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    device_id VARCHAR(128) NULL,
    device_name VARCHAR(128) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at DATETIME NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    UNIQUE KEY uq_app_user_sessions_token_hash (token_hash),
    KEY idx_app_user_sessions_user_active (user_id, revoked_at, expires_at),
    KEY idx_app_user_sessions_device (user_id, device_id),
    CONSTRAINT fk_app_user_sessions_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_preferences (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    daily_goal_minutes INT UNSIGNED NOT NULL DEFAULT 30,
    notification_enabled TINYINT(1) NOT NULL DEFAULT 1,
    preferred_practice_type VARCHAR(32) NULL,
    learning_level VARCHAR(32) NULL,
    ui_language VARCHAR(16) NOT NULL DEFAULT 'zh-TW',
    updated_at DATETIME NULL,
    CONSTRAINT fk_user_preferences_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE study_time_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    activity_type VARCHAR(32) NOT NULL DEFAULT 'general',
    spent_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    started_at DATETIME NULL,
    logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_study_time_logs_user_date (user_id, logged_at),
    CONSTRAINT fk_study_time_logs_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vocabulary_words (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    word_en VARCHAR(100) NOT NULL,
    word_zh VARCHAR(255) NOT NULL,
    part_of_speech VARCHAR(32) NULL,
    difficulty VARCHAR(32) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vocabulary_words_word_en (word_en),
    KEY idx_vocabulary_words_difficulty (difficulty)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_vocabulary_sets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    user_session_id BIGINT UNSIGNED NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'current',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user_vocabulary_sets_current (user_id, user_session_id, status, created_at),
    CONSTRAINT fk_user_vocabulary_sets_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_vocabulary_sets_session
        FOREIGN KEY (user_session_id) REFERENCES app_user_sessions(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_vocabulary_set_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    set_id BIGINT UNSIGNED NOT NULL,
    word_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_vocabulary_set_items (set_id, word_id),
    CONSTRAINT fk_user_vocabulary_set_items_set
        FOREIGN KEY (set_id) REFERENCES user_vocabulary_sets(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_vocabulary_set_items_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_vocabulary_exposures (
    user_id BIGINT UNSIGNED NOT NULL,
    word_id BIGINT UNSIGNED NOT NULL,
    first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    seen_count INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, word_id),
    KEY idx_user_vocabulary_exposures_word (word_id),
    CONSTRAINT fk_user_vocabulary_exposures_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_vocabulary_exposures_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vocabulary_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    mode VARCHAR(32) NOT NULL DEFAULT 'zh_to_en',
    status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME NULL,
    correct_count INT UNSIGNED NOT NULL DEFAULT 0,
    total_count INT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_vocabulary_attempts_user_status (user_id, status),
    CONSTRAINT fk_vocabulary_attempts_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vocabulary_attempt_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    word_id BIGINT UNSIGNED NOT NULL,
    prompt VARCHAR(255) NOT NULL,
    correct_answer VARCHAR(100) NOT NULL,
    user_answer VARCHAR(255) NULL,
    is_correct TINYINT(1) NULL,
    answered_at DATETIME NULL,
    UNIQUE KEY uq_vocabulary_attempt_items (attempt_id, word_id),
    CONSTRAINT fk_vocabulary_attempt_items_attempt
        FOREIGN KEY (attempt_id) REFERENCES vocabulary_attempts(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_vocabulary_attempt_items_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reading_articles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content_en MEDIUMTEXT NOT NULL,
    content_zh MEDIUMTEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    difficulty VARCHAR(32) NULL,
    category VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reading_articles_filter (difficulty, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reading_article_vocab (
    article_id BIGINT UNSIGNED NOT NULL,
    word_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (article_id, word_id),
    CONSTRAINT fk_reading_article_vocab_article
        FOREIGN KEY (article_id) REFERENCES reading_articles(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reading_article_vocab_word
        FOREIGN KEY (word_id) REFERENCES vocabulary_words(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reading_progress (
    user_id BIGINT UNSIGNED NOT NULL,
    article_id BIGINT UNSIGNED NOT NULL,
    spent_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    first_read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    PRIMARY KEY (user_id, article_id),
    CONSTRAINT fk_reading_progress_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reading_progress_article
        FOREIGN KEY (article_id) REFERENCES reading_articles(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE listening_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    part TINYINT UNSIGNED NOT NULL,
    title VARCHAR(255) NULL,
    description TEXT NULL,
    audio_path VARCHAR(255) NOT NULL,
    image_path VARCHAR(255) NULL,
    transcript_en MEDIUMTEXT NULL,
    transcript_zh MEDIUMTEXT NULL,
    difficulty VARCHAR(32) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_listening_items_part (part, difficulty)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE listening_questions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    KEY idx_listening_questions_item (item_id, sort_order),
    CONSTRAINT fk_listening_questions_item
        FOREIGN KEY (item_id) REFERENCES listening_items(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE listening_question_options (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    question_id BIGINT UNSIGNED NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    KEY idx_listening_question_options_question (question_id, sort_order),
    CONSTRAINT fk_listening_question_options_question
        FOREIGN KEY (question_id) REFERENCES listening_questions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE listening_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    part TINYINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME NULL,
    correct_count INT UNSIGNED NOT NULL DEFAULT 0,
    total_count INT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_listening_attempts_user_part (user_id, part, started_at),
    CONSTRAINT fk_listening_attempts_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE listening_attempt_answers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    selected_option_id BIGINT UNSIGNED NULL,
    correct_option_id BIGINT UNSIGNED NOT NULL,
    is_correct TINYINT(1) NULL,
    answered_at DATETIME NULL,
    UNIQUE KEY uq_listening_attempt_answers (attempt_id, question_id),
    CONSTRAINT fk_listening_attempt_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES listening_attempts(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_listening_attempt_answers_question
        FOREIGN KEY (question_id) REFERENCES listening_questions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE practice_passages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(32) NOT NULL,
    title VARCHAR(255) NULL,
    content TEXT NULL,
    explanation TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_practice_passages_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE practice_questions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    passage_id BIGINT UNSIGNED NULL,
    type VARCHAR(32) NOT NULL,
    part TINYINT UNSIGNED NULL,
    question_text TEXT NOT NULL,
    explanation TEXT NULL,
    difficulty VARCHAR(32) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_practice_questions_type (type, difficulty),
    CONSTRAINT fk_practice_questions_passage
        FOREIGN KEY (passage_id) REFERENCES practice_passages(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE practice_options (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    question_id BIGINT UNSIGNED NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    KEY idx_practice_options_question (question_id, sort_order),
    CONSTRAINT fk_practice_options_question
        FOREIGN KEY (question_id) REFERENCES practice_questions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE practice_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(32) NOT NULL,
    requested_question_count INT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME NULL,
    correct_count INT UNSIGNED NOT NULL DEFAULT 0,
    total_count INT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_practice_attempts_user_status (user_id, status),
    KEY idx_practice_attempts_user_type (user_id, type, started_at),
    CONSTRAINT fk_practice_attempts_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE practice_attempt_questions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    passage_id BIGINT UNSIGNED NULL,
    correct_option_id BIGINT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_practice_attempt_questions (attempt_id, question_id),
    CONSTRAINT fk_practice_attempt_questions_attempt
        FOREIGN KEY (attempt_id) REFERENCES practice_attempts(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_practice_attempt_questions_question
        FOREIGN KEY (question_id) REFERENCES practice_questions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE practice_attempt_answers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    selected_option_id BIGINT UNSIGNED NULL,
    correct_option_id BIGINT UNSIGNED NOT NULL,
    is_correct TINYINT(1) NULL,
    answered_at DATETIME NULL,
    UNIQUE KEY uq_practice_attempt_answers (attempt_id, question_id),
    CONSTRAINT fk_practice_attempt_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES practice_attempts(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_practice_attempt_answers_question
        FOREIGN KEY (question_id) REFERENCES practice_questions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wrong_questions (
    user_id BIGINT UNSIGNED NOT NULL,
    question_type VARCHAR(32) NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    wrong_count INT UNSIGNED NOT NULL DEFAULT 0,
    consecutive_correct_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_user_answer TEXT NULL,
    correct_answer TEXT NULL,
    last_wrong_at DATETIME NULL,
    last_practiced_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    PRIMARY KEY (user_id, question_type, question_id),
    KEY idx_wrong_questions_user_type (user_id, question_type, updated_at),
    CONSTRAINT fk_wrong_questions_user
        FOREIGN KEY (user_id) REFERENCES app_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
