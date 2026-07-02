ALTER TABLE practice_passages
    ADD COLUMN image_path VARCHAR(255) NULL COMMENT 'Practice passage image path or URL' AFTER content;

ALTER TABLE practice_questions
    ADD COLUMN image_path VARCHAR(255) NULL COMMENT 'Practice question image path or URL' AFTER question_text;
