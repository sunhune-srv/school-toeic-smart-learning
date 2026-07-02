-- TOEIC App test seed data.
-- Purpose: provide enough content for API integration tests in a development database.
-- This migration is designed to be idempotent and does not delete existing data.

START TRANSACTION;

-- ---------------------------------------------------------------------------
-- Vocabulary
-- ---------------------------------------------------------------------------

INSERT INTO vocabulary_words (word_en, word_zh, part_of_speech, difficulty)
VALUES
    ('invoice', '發票', 'noun', 'medium'),
    ('deadline', '截止期限', 'noun', 'medium'),
    ('shipment', '出貨；貨運', 'noun', 'medium'),
    ('confirm', '確認', 'verb', 'easy'),
    ('reschedule', '重新安排', 'verb', 'medium'),
    ('warranty', '保固', 'noun', 'medium'),
    ('applicant', '申請者', 'noun', 'medium'),
    ('commute', '通勤', 'verb/noun', 'easy'),
    ('receipt', '收據', 'noun', 'easy'),
    ('agenda', '議程', 'noun', 'medium'),
    ('supplier', '供應商', 'noun', 'medium'),
    ('refund', '退款', 'noun', 'easy')
ON DUPLICATE KEY UPDATE
    word_zh = VALUES(word_zh),
    part_of_speech = VALUES(part_of_speech),
    difficulty = VALUES(difficulty);

-- ---------------------------------------------------------------------------
-- Reading
-- ---------------------------------------------------------------------------

INSERT INTO reading_articles (
    title,
    content_en,
    content_zh,
    image_path,
    difficulty,
    category
)
SELECT
    'Seed Reading - Office Relocation Notice',
    'The customer support department will move to the sixth floor on July 15. Employees should pack personal items before the deadline and label each box clearly. The supplier will deliver new desks in the morning, and the information technology team will confirm network access before 3 p.m. Staff members who have questions about their commute may contact the administration office.',
    '客服部門將於 7 月 15 日搬到六樓。員工應在截止期限前整理個人物品，並清楚標示每個箱子。供應商會在上午送達新辦公桌，資訊技術團隊會在下午 3 點前確認網路連線。有通勤問題的員工可聯絡行政辦公室。',
    NULL,
    'medium',
    'business'
WHERE NOT EXISTS (
    SELECT 1
    FROM reading_articles
    WHERE title = 'Seed Reading - Office Relocation Notice'
);

SET @seed_reading_article_id := (
    SELECT id
    FROM reading_articles
    WHERE title = 'Seed Reading - Office Relocation Notice'
    ORDER BY id
    LIMIT 1
);

INSERT IGNORE INTO reading_article_vocab (article_id, word_id)
SELECT @seed_reading_article_id, id
FROM vocabulary_words
WHERE word_en IN ('deadline', 'supplier', 'confirm', 'commute', 'shipment');

-- ---------------------------------------------------------------------------
-- Listening
-- ---------------------------------------------------------------------------

INSERT INTO listening_items (
    part,
    title,
    description,
    audio_path,
    image_path,
    transcript_en,
    transcript_zh,
    difficulty
)
SELECT
    1,
    'Seed Listening - Delivery Schedule',
    'A short office announcement about a revised delivery schedule.',
    '/public/assets/seed/listening-delivery.mp3',
    '/public/assets/seed/listening-delivery.jpg',
    'Good morning. The shipment from our supplier has been rescheduled for tomorrow afternoon. Please confirm the delivery schedule with the warehouse team before 5 p.m. today. If the driver arrives early, ask reception to call extension 218.',
    '早安。供應商的貨運已改到明天下午送達。請在今天下午 5 點前向倉儲團隊確認送貨時程。如果司機提早抵達，請櫃台撥打分機 218。',
    'easy'
WHERE NOT EXISTS (
    SELECT 1
    FROM listening_items
    WHERE title = 'Seed Listening - Delivery Schedule'
);

SET @seed_listening_item_id := (
    SELECT id
    FROM listening_items
    WHERE title = 'Seed Listening - Delivery Schedule'
    ORDER BY id
    LIMIT 1
);

INSERT INTO listening_questions (item_id, question_text, sort_order)
SELECT @seed_listening_item_id, 'What is the speaker mainly discussing?', 1
WHERE NOT EXISTS (
    SELECT 1
    FROM listening_questions
    WHERE item_id = @seed_listening_item_id
      AND question_text = 'What is the speaker mainly discussing?'
);

INSERT INTO listening_questions (item_id, question_text, sort_order)
SELECT @seed_listening_item_id, 'When should the delivery team confirm the schedule?', 2
WHERE NOT EXISTS (
    SELECT 1
    FROM listening_questions
    WHERE item_id = @seed_listening_item_id
      AND question_text = 'When should the delivery team confirm the schedule?'
);

SET @seed_listening_q1_id := (
    SELECT id
    FROM listening_questions
    WHERE item_id = @seed_listening_item_id
      AND question_text = 'What is the speaker mainly discussing?'
    ORDER BY id
    LIMIT 1
);

SET @seed_listening_q2_id := (
    SELECT id
    FROM listening_questions
    WHERE item_id = @seed_listening_item_id
      AND question_text = 'When should the delivery team confirm the schedule?'
    ORDER BY id
    LIMIT 1
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q1_id, 'A revised delivery schedule', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q1_id AND option_text = 'A revised delivery schedule'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q1_id, 'A new employee training policy', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q1_id AND option_text = 'A new employee training policy'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q1_id, 'A customer refund request', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q1_id AND option_text = 'A customer refund request'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q1_id, 'A warranty inspection result', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q1_id AND option_text = 'A warranty inspection result'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q2_id, 'Before 5 p.m. today', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q2_id AND option_text = 'Before 5 p.m. today'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q2_id, 'Tomorrow morning', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q2_id AND option_text = 'Tomorrow morning'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q2_id, 'After the driver arrives', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q2_id AND option_text = 'After the driver arrives'
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_listening_q2_id, 'Next Monday afternoon', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM listening_question_options
    WHERE question_id = @seed_listening_q2_id AND option_text = 'Next Monday afternoon'
);

-- Additional listening items make the default count=5 path return enough data.

INSERT INTO listening_items (
    part,
    title,
    description,
    audio_path,
    image_path,
    transcript_en,
    transcript_zh,
    difficulty
)
SELECT
    seed.part,
    seed.title,
    seed.description,
    seed.audio_path,
    seed.image_path,
    seed.transcript_en,
    seed.transcript_zh,
    seed.difficulty
FROM (
    SELECT 1 AS part,
           'Seed Listening - Meeting Room Change' AS title,
           'A short announcement about a meeting room change.' AS description,
           '/public/assets/seed/listening-meeting-room.mp3' AS audio_path,
           '/public/assets/seed/listening-meeting-room.jpg' AS image_path,
           'The product review meeting has been moved from Room 302 to Room 418 because the projector in Room 302 is not working.' AS transcript_en,
           '產品審查會議已從 302 會議室改到 418 會議室，因為 302 會議室的投影機無法使用。' AS transcript_zh,
           'easy' AS difficulty
    UNION ALL
    SELECT 1,
           'Seed Listening - Warranty Call',
           'A short phone message about a warranty request.',
           '/public/assets/seed/listening-warranty.mp3',
           '/public/assets/seed/listening-warranty.jpg',
           'This is Daniel from customer service. Your warranty request has been approved, and a replacement unit will be shipped on Thursday.',
           '這裡是客服部門 Daniel。您的保固申請已通過，替換品將於星期四寄出。',
           'easy'
    UNION ALL
    SELECT 1,
           'Seed Listening - Interview Reminder',
           'A short reminder about an interview schedule.',
           '/public/assets/seed/listening-interview.mp3',
           '/public/assets/seed/listening-interview.jpg',
           'Please remind the applicant that the interview begins at 10 a.m. and that visitors must check in at the front desk.',
           '請提醒申請者面試上午 10 點開始，訪客必須先到櫃台報到。',
           'easy'
    UNION ALL
    SELECT 1,
           'Seed Listening - Receipt Request',
           'A short request about sending a receipt.',
           '/public/assets/seed/listening-receipt.mp3',
           '/public/assets/seed/listening-receipt.jpg',
           'Before you submit the travel report, please attach the hotel receipt and confirm the total amount with accounting.',
           '提交差旅報告前，請附上飯店收據，並向會計部門確認總金額。',
           'easy'
) AS seed
WHERE NOT EXISTS (
    SELECT 1
    FROM listening_items li
    WHERE li.title = seed.title
);

INSERT INTO listening_questions (item_id, question_text, sort_order)
SELECT li.id, seed.question_text, 1
FROM listening_items li
INNER JOIN (
    SELECT 'Seed Listening - Meeting Room Change' AS title,
           'Why was the meeting moved?' AS question_text
    UNION ALL
    SELECT 'Seed Listening - Warranty Call',
           'What will happen on Thursday?'
    UNION ALL
    SELECT 'Seed Listening - Interview Reminder',
           'What must the applicant do before the interview?'
    UNION ALL
    SELECT 'Seed Listening - Receipt Request',
           'What should be attached to the travel report?'
) AS seed ON seed.title = li.title
WHERE NOT EXISTS (
    SELECT 1
    FROM listening_questions lq
    WHERE lq.item_id = li.id
      AND lq.question_text = seed.question_text
);

INSERT INTO listening_question_options (question_id, option_text, is_correct, sort_order)
SELECT lq.id, seed.option_text, seed.is_correct, seed.sort_order
FROM listening_items li
INNER JOIN listening_questions lq ON lq.item_id = li.id
INNER JOIN (
    SELECT 'Seed Listening - Meeting Room Change' AS title,
           'Why was the meeting moved?' AS question_text,
           'The projector was not working' AS option_text,
           1 AS is_correct,
           1 AS sort_order
    UNION ALL SELECT 'Seed Listening - Meeting Room Change', 'Why was the meeting moved?', 'The supplier arrived early', 0, 2
    UNION ALL SELECT 'Seed Listening - Meeting Room Change', 'Why was the meeting moved?', 'The agenda was canceled', 0, 3
    UNION ALL SELECT 'Seed Listening - Meeting Room Change', 'Why was the meeting moved?', 'The room was too cold', 0, 4
    UNION ALL SELECT 'Seed Listening - Warranty Call', 'What will happen on Thursday?', 'A replacement unit will be shipped', 1, 1
    UNION ALL SELECT 'Seed Listening - Warranty Call', 'What will happen on Thursday?', 'An invoice will be canceled', 0, 2
    UNION ALL SELECT 'Seed Listening - Warranty Call', 'What will happen on Thursday?', 'A refund will be denied', 0, 3
    UNION ALL SELECT 'Seed Listening - Warranty Call', 'What will happen on Thursday?', 'A meeting will be rescheduled', 0, 4
    UNION ALL SELECT 'Seed Listening - Interview Reminder', 'What must the applicant do before the interview?', 'Check in at the front desk', 1, 1
    UNION ALL SELECT 'Seed Listening - Interview Reminder', 'What must the applicant do before the interview?', 'Send a shipment notice', 0, 2
    UNION ALL SELECT 'Seed Listening - Interview Reminder', 'What must the applicant do before the interview?', 'Review a warranty form', 0, 3
    UNION ALL SELECT 'Seed Listening - Interview Reminder', 'What must the applicant do before the interview?', 'Call the warehouse team', 0, 4
    UNION ALL SELECT 'Seed Listening - Receipt Request', 'What should be attached to the travel report?', 'The hotel receipt', 1, 1
    UNION ALL SELECT 'Seed Listening - Receipt Request', 'What should be attached to the travel report?', 'The meeting agenda', 0, 2
    UNION ALL SELECT 'Seed Listening - Receipt Request', 'What should be attached to the travel report?', 'The applicant list', 0, 3
    UNION ALL SELECT 'Seed Listening - Receipt Request', 'What should be attached to the travel report?', 'The warranty card', 0, 4
) AS seed ON seed.title = li.title AND seed.question_text = lq.question_text
WHERE NOT EXISTS (
    SELECT 1
    FROM listening_question_options lqo
    WHERE lqo.question_id = lq.id
      AND lqo.option_text = seed.option_text
);

-- ---------------------------------------------------------------------------
-- Practice - reading questions
-- ---------------------------------------------------------------------------

INSERT INTO practice_passages (type, title, content, explanation)
SELECT
    'reading',
    'Seed Practice - Training Registration',
    'All employees who plan to attend the communication workshop must register by Friday. The workshop will take place in Conference Room B next Tuesday from 9 a.m. to noon. Participants should bring a laptop and a copy of the latest project agenda. For questions, please contact Ms. Lin in Human Resources.',
    'This passage is a workplace notice about registering for a training workshop.'
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_passages
    WHERE title = 'Seed Practice - Training Registration'
);

SET @seed_practice_passage_id := (
    SELECT id
    FROM practice_passages
    WHERE title = 'Seed Practice - Training Registration'
    ORDER BY id
    LIMIT 1
);

INSERT INTO practice_questions (passage_id, type, part, question_text, explanation, difficulty)
SELECT @seed_practice_passage_id, 'reading', 7, 'What is the main purpose of the notice?', 'The notice asks employees to register for a workshop.', 'easy'
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_questions
    WHERE passage_id = @seed_practice_passage_id
      AND question_text = 'What is the main purpose of the notice?'
);

INSERT INTO practice_questions (passage_id, type, part, question_text, explanation, difficulty)
SELECT @seed_practice_passage_id, 'reading', 7, 'What should participants bring to the workshop?', 'The passage states that participants should bring a laptop and a project agenda.', 'easy'
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_questions
    WHERE passage_id = @seed_practice_passage_id
      AND question_text = 'What should participants bring to the workshop?'
);

INSERT INTO practice_questions (passage_id, type, part, question_text, explanation, difficulty)
SELECT @seed_practice_passage_id, 'reading', 7, 'Who should employees contact for more information?', 'The notice says to contact Ms. Lin in Human Resources.', 'easy'
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_questions
    WHERE passage_id = @seed_practice_passage_id
      AND question_text = 'Who should employees contact for more information?'
);

SET @seed_practice_q1_id := (
    SELECT id
    FROM practice_questions
    WHERE passage_id = @seed_practice_passage_id
      AND question_text = 'What is the main purpose of the notice?'
    ORDER BY id
    LIMIT 1
);

SET @seed_practice_q2_id := (
    SELECT id
    FROM practice_questions
    WHERE passage_id = @seed_practice_passage_id
      AND question_text = 'What should participants bring to the workshop?'
    ORDER BY id
    LIMIT 1
);

SET @seed_practice_q3_id := (
    SELECT id
    FROM practice_questions
    WHERE passage_id = @seed_practice_passage_id
      AND question_text = 'Who should employees contact for more information?'
    ORDER BY id
    LIMIT 1
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q1_id, 'To announce a training registration deadline', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q1_id AND option_text = 'To announce a training registration deadline'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q1_id, 'To introduce a new supplier contract', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q1_id AND option_text = 'To introduce a new supplier contract'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q1_id, 'To request invoice corrections', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q1_id AND option_text = 'To request invoice corrections'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q1_id, 'To explain a refund policy', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q1_id AND option_text = 'To explain a refund policy'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q2_id, 'A laptop and the latest project agenda', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q2_id AND option_text = 'A laptop and the latest project agenda'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q2_id, 'A printed receipt and a warranty card', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q2_id AND option_text = 'A printed receipt and a warranty card'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q2_id, 'A list of job applicants', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q2_id AND option_text = 'A list of job applicants'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q2_id, 'A shipment tracking number', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q2_id AND option_text = 'A shipment tracking number'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q3_id, 'Ms. Lin in Human Resources', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q3_id AND option_text = 'Ms. Lin in Human Resources'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q3_id, 'The warehouse supervisor', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q3_id AND option_text = 'The warehouse supervisor'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q3_id, 'The reception desk', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q3_id AND option_text = 'The reception desk'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_practice_q3_id, 'The building security office', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_practice_q3_id AND option_text = 'The building security office'
);

-- Additional reading questions make the default question_count=5 path return enough data.

INSERT INTO practice_questions (passage_id, type, part, question_text, explanation, difficulty)
SELECT @seed_practice_passage_id, 'reading', 7, seed.question_text, seed.explanation, 'easy'
FROM (
    SELECT 'When will the workshop take place?' AS question_text,
           'The passage says the workshop will take place next Tuesday from 9 a.m. to noon.' AS explanation
    UNION ALL
    SELECT 'What is the registration deadline?',
           'The notice states that employees must register by Friday.'
) AS seed
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_questions pq
    WHERE pq.passage_id = @seed_practice_passage_id
      AND pq.question_text = seed.question_text
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT pq.id, seed.option_text, seed.is_correct, seed.sort_order
FROM practice_questions pq
INNER JOIN (
    SELECT 'When will the workshop take place?' AS question_text,
           'Next Tuesday from 9 a.m. to noon' AS option_text,
           1 AS is_correct,
           1 AS sort_order
    UNION ALL SELECT 'When will the workshop take place?', 'This Friday afternoon', 0, 2
    UNION ALL SELECT 'When will the workshop take place?', 'Every Monday morning', 0, 3
    UNION ALL SELECT 'When will the workshop take place?', 'After the project deadline', 0, 4
    UNION ALL SELECT 'What is the registration deadline?', 'Friday', 1, 1
    UNION ALL SELECT 'What is the registration deadline?', 'Tuesday', 0, 2
    UNION ALL SELECT 'What is the registration deadline?', 'Noon today', 0, 3
    UNION ALL SELECT 'What is the registration deadline?', 'July 15', 0, 4
) AS seed ON seed.question_text = pq.question_text
WHERE pq.passage_id = @seed_practice_passage_id
  AND NOT EXISTS (
      SELECT 1
      FROM practice_options po
      WHERE po.question_id = pq.id
        AND po.option_text = seed.option_text
  );

-- ---------------------------------------------------------------------------
-- Practice - filling questions
-- ---------------------------------------------------------------------------

INSERT INTO practice_questions (passage_id, type, part, question_text, explanation, difficulty)
SELECT NULL, 'filling', 5, 'The manager will _____ the meeting agenda this afternoon.', 'The verb review fits the sentence meaning.', 'easy'
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_questions
    WHERE type = 'filling'
      AND question_text = 'The manager will _____ the meeting agenda this afternoon.'
);

INSERT INTO practice_questions (passage_id, type, part, question_text, explanation, difficulty)
SELECT NULL, 'filling', 5, 'Please keep the receipt in case you need a _____.', 'Refund is the noun that matches keeping a receipt.', 'easy'
WHERE NOT EXISTS (
    SELECT 1
    FROM practice_questions
    WHERE type = 'filling'
      AND question_text = 'Please keep the receipt in case you need a _____.'
);

SET @seed_filling_q1_id := (
    SELECT id
    FROM practice_questions
    WHERE type = 'filling'
      AND question_text = 'The manager will _____ the meeting agenda this afternoon.'
    ORDER BY id
    LIMIT 1
);

SET @seed_filling_q2_id := (
    SELECT id
    FROM practice_questions
    WHERE type = 'filling'
      AND question_text = 'Please keep the receipt in case you need a _____.'
    ORDER BY id
    LIMIT 1
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q1_id, 'review', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q1_id AND option_text = 'review'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q1_id, 'delay', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q1_id AND option_text = 'delay'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q1_id, 'ship', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q1_id AND option_text = 'ship'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q1_id, 'refund', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q1_id AND option_text = 'refund'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q2_id, 'refund', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q2_id AND option_text = 'refund'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q2_id, 'deadline', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q2_id AND option_text = 'deadline'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q2_id, 'agenda', 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q2_id AND option_text = 'agenda'
);

INSERT INTO practice_options (question_id, option_text, is_correct, sort_order)
SELECT @seed_filling_q2_id, 'applicant', 0, 4
WHERE NOT EXISTS (
    SELECT 1 FROM practice_options
    WHERE question_id = @seed_filling_q2_id AND option_text = 'applicant'
);

COMMIT;
