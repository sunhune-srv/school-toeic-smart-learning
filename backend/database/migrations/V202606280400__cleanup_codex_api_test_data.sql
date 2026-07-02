-- Cleanup Codex-generated API test users and seed content.
-- This migration is intended for development databases only.
-- It does not touch real learner accounts unless their account/email/name matches the Codex test patterns below.

-- ---------------------------------------------------------------------------
-- User-owned test data
-- ---------------------------------------------------------------------------
-- The migration runner already wraps each migration in a transaction.
-- Delete child rows explicitly before app_users so this cleanup still works
-- when a deployed database has FK actions that differ from the latest schema.

DELETE uvsi
FROM user_vocabulary_set_items uvsi
INNER JOIN user_vocabulary_sets uvs ON uvs.id = uvsi.set_id
INNER JOIN app_users u ON u.id = uvs.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE vai
FROM vocabulary_attempt_items vai
INNER JOIN vocabulary_attempts va ON va.id = vai.attempt_id
INNER JOIN app_users u ON u.id = va.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE laa
FROM listening_attempt_answers laa
INNER JOIN listening_attempts la ON la.id = laa.attempt_id
INNER JOIN app_users u ON u.id = la.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE paq
FROM practice_attempt_questions paq
INNER JOIN practice_attempts pa ON pa.id = paq.attempt_id
INNER JOIN app_users u ON u.id = pa.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE paa
FROM practice_attempt_answers paa
INNER JOIN practice_attempts pa ON pa.id = paa.attempt_id
INNER JOIN app_users u ON u.id = pa.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE uvs
FROM user_vocabulary_sets uvs
INNER JOIN app_users u ON u.id = uvs.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE uve
FROM user_vocabulary_exposures uve
INNER JOIN app_users u ON u.id = uve.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE va
FROM vocabulary_attempts va
INNER JOIN app_users u ON u.id = va.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE la
FROM listening_attempts la
INNER JOIN app_users u ON u.id = la.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE pa
FROM practice_attempts pa
INNER JOIN app_users u ON u.id = pa.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE rp
FROM reading_progress rp
INNER JOIN app_users u ON u.id = rp.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE wq
FROM wrong_questions wq
INNER JOIN app_users u ON u.id = wq.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE stl
FROM study_time_logs stl
INNER JOIN app_users u ON u.id = stl.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE up
FROM user_preferences up
INNER JOIN app_users u ON u.id = up.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE aus
FROM app_user_sessions aus
INNER JOIN app_users u ON u.id = aus.user_id
WHERE u.account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR u.account LIKE 'codexapi%'
   OR u.account LIKE 'codexform%'
   OR u.account LIKE 'codexf%'
   OR u.email LIKE 'codex%@example.com'
   OR u.name LIKE 'Codex%';

DELETE FROM app_users
WHERE account IN (
        'codex_api_20260628024104',
        'codexform2026062801',
        'codexf20260628024709',
        'codexapi20260628030535'
    )
   OR account LIKE 'codexapi%'
   OR account LIKE 'codexform%'
   OR account LIKE 'codexf%'
   OR email LIKE 'codex%@example.com'
   OR name LIKE 'Codex%';

-- ---------------------------------------------------------------------------
-- Seed listening content
-- ---------------------------------------------------------------------------

DELETE lqo
FROM listening_question_options lqo
INNER JOIN listening_questions lq ON lq.id = lqo.question_id
INNER JOIN listening_items li ON li.id = lq.item_id
WHERE li.title IN (
    'Seed Listening - Delivery Schedule',
    'Seed Listening - Meeting Room Change',
    'Seed Listening - Warranty Call',
    'Seed Listening - Interview Reminder',
    'Seed Listening - Receipt Request'
);

DELETE lq
FROM listening_questions lq
INNER JOIN listening_items li ON li.id = lq.item_id
WHERE li.title IN (
    'Seed Listening - Delivery Schedule',
    'Seed Listening - Meeting Room Change',
    'Seed Listening - Warranty Call',
    'Seed Listening - Interview Reminder',
    'Seed Listening - Receipt Request'
);

DELETE FROM listening_items
WHERE title IN (
    'Seed Listening - Delivery Schedule',
    'Seed Listening - Meeting Room Change',
    'Seed Listening - Warranty Call',
    'Seed Listening - Interview Reminder',
    'Seed Listening - Receipt Request'
);

-- ---------------------------------------------------------------------------
-- Seed practice content
-- ---------------------------------------------------------------------------

DELETE po
FROM practice_options po
INNER JOIN practice_questions pq ON pq.id = po.question_id
LEFT JOIN practice_passages pp ON pp.id = pq.passage_id
WHERE pp.title = 'Seed Practice - Training Registration'
   OR pq.question_text IN (
       'The manager will _____ the meeting agenda this afternoon.',
       'Please keep the receipt in case you need a _____.'
   );

DELETE FROM practice_questions
WHERE id IN (
    SELECT id
    FROM (
        SELECT pq.id
        FROM practice_questions pq
        LEFT JOIN practice_passages pp ON pp.id = pq.passage_id
        WHERE pp.title = 'Seed Practice - Training Registration'
           OR pq.question_text IN (
               'The manager will _____ the meeting agenda this afternoon.',
               'Please keep the receipt in case you need a _____.'
           )
    ) AS seed_practice_questions
);

DELETE FROM practice_passages
WHERE title = 'Seed Practice - Training Registration';

-- ---------------------------------------------------------------------------
-- Seed reading content
-- ---------------------------------------------------------------------------

DELETE rv
FROM reading_article_vocab rv
INNER JOIN reading_articles ra ON ra.id = rv.article_id
WHERE ra.title = 'Seed Reading - Office Relocation Notice';

DELETE FROM reading_articles
WHERE title = 'Seed Reading - Office Relocation Notice';

-- ---------------------------------------------------------------------------
-- Seed vocabulary content
-- ---------------------------------------------------------------------------
-- Remove only words that are no longer referenced after removing seed content.

DELETE FROM vocabulary_words
WHERE word_en IN (
    'invoice',
    'deadline',
    'shipment',
    'confirm',
    'reschedule',
    'warranty',
    'applicant',
    'commute',
    'receipt',
    'agenda',
    'supplier',
    'refund'
)
AND id NOT IN (SELECT word_id FROM reading_article_vocab)
AND id NOT IN (SELECT word_id FROM user_vocabulary_exposures)
AND id NOT IN (SELECT word_id FROM vocabulary_attempt_items)
AND id NOT IN (SELECT word_id FROM user_vocabulary_set_items);
