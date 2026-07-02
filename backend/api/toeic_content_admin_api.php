<?php
declare(strict_types=1);

namespace toeic_content_admin_api;

function admin_config(): array
{
    $config = \ApiBootstrap\config();
    return is_array($config['content_admin'] ?? null) ? $config['content_admin'] : [];
}

function require_content_admin(): array
{
    $auth = \toeic_app_api\current_auth();
    $config = admin_config();
    if (($config['update_content'] ?? false) !== true) {
        \toeic_app_api\fail(403, 'Content update is disabled', 'CONTENT_UPDATE_DISABLED');
    }

    $expected = trim((string)($config['admin_token'] ?? ''));
    if ($expected === '') {
        \toeic_app_api\fail(403, 'Admin token is not configured', 'ADMIN_TOKEN_NOT_CONFIGURED');
    }

    $provided = trim((string)(\ShTools\request::header('X-Admin-Token') ?? ''));
    if ($provided === '') {
        \toeic_app_api\fail(401, 'Missing admin token', 'ADMIN_TOKEN_REQUIRED');
    }
    if (!hash_equals($expected, $provided)) {
        \toeic_app_api\fail(403, 'Invalid admin token', 'ADMIN_TOKEN_INVALID');
    }

    return $auth;
}

function data_root(): string
{
    $config = admin_config();
    $dir = trim((string)($config['data_dir'] ?? 'backend/data'));
    if ($dir === '') {
        $dir = 'backend/data';
    }
    if (!preg_match('/^(?:[A-Za-z]:[\/\\\\]|[\/\\\\])/', $dir)) {
        $dir = \ApiBootstrap\root_path() . str_replace('\\', '/', $dir);
    }
    return rtrim(str_replace('\\', '/', $dir), '/');
}

function ensure_data_subdir(string $relative): string
{
    $relative = trim(str_replace('\\', '/', $relative), '/');
    if ($relative === '' || str_contains($relative, '..')) {
        \toeic_app_api\fail(400, 'Invalid asset directory', 'INVALID_ASSET_DIR');
    }
    $dir = data_root() . '/' . $relative;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        \toeic_app_api\fail(500, 'Failed to create asset directory', 'ASSET_DIR_FAILED');
    }
    return $dir;
}

function body_items(): array
{
    $data = \toeic_app_api\body();
    $items = $data['items'] ?? null;
    if (!is_array($items)) {
        \toeic_app_api\fail(400, 'items must be an array', 'INVALID_ITEMS');
    }
    return $items;
}

function text_value(array $data, string $key, string $default = '', int $max = 10000): string
{
    $value = $data[$key] ?? $default;
    if (is_array($value) || is_object($value)) {
        return $default;
    }
    $value = trim((string)$value);
    return mb_substr($value, 0, $max);
}

function nullable_text(array $data, string $key, int $max = 10000): ?string
{
    if (!array_key_exists($key, $data)) {
        return null;
    }
    $value = text_value($data, $key, '', $max);
    return $value === '' ? null : $value;
}

function positive_int(mixed $value, int $default, int $min, int $max): int
{
    return \toeic_app_api\int_value($value, $default, $min, $max);
}

function bool_flag(mixed $value): int
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    if (is_int($value)) {
        return $value === 1 ? 1 : 0;
    }
    if (is_string($value)) {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
    }
    return 0;
}

function resolve_id(\ApiBootstrap\ManagedSql $sql, string $selectSql, array $params, ?string $types, string $error): int
{
    $rows = $sql->select($selectSql, $params, $types);
    $id = (int)($rows[0]['id'] ?? 0);
    if ($id <= 0) {
        \toeic_app_api\fail(500, $error, 'CONTENT_ID_RESOLVE_FAILED');
    }
    return $id;
}

function import_summary(int $created, int $updated, int $skipped, array $errors = []): void
{
    \toeic_app_api\ok([
        'created_count' => $created,
        'updated_count' => $updated,
        'skipped_count' => $skipped,
        'errors' => $errors,
    ], 'imported');
}

function validate_options(array $options, string $path): array
{
    if (count($options) < 2) {
        \toeic_app_api\fail(400, "{$path} requires at least two options", 'INVALID_OPTIONS');
    }

    $correct = 0;
    $normalized = [];
    $sort = 1;
    foreach ($options as $option) {
        if (!is_array($option)) {
            \toeic_app_api\fail(400, "{$path} option must be an object", 'INVALID_OPTIONS');
        }
        $text = text_value($option, 'option_text', '', 5000);
        if ($text === '') {
            \toeic_app_api\fail(400, "{$path} option_text is required", 'INVALID_OPTIONS');
        }
        $isCorrect = bool_flag($option['is_correct'] ?? false);
        $correct += $isCorrect;
        $normalized[] = [
            'option_text' => $text,
            'is_correct' => $isCorrect,
            'sort_order' => positive_int($option['sort_order'] ?? $sort, $sort, 1, 9999),
        ];
        $sort++;
    }

    if ($correct !== 1) {
        \toeic_app_api\fail(400, "{$path} must have exactly one correct option", 'INVALID_OPTIONS');
    }
    return $normalized;
}

function save_options(\ApiBootstrap\ManagedSql $sql, string $table, int $questionId, array $options): void
{
    foreach ($options as $option) {
        $exists = $sql->select(
            "SELECT id FROM {$table} WHERE question_id = ? AND option_text = ? LIMIT 1",
            [$questionId, $option['option_text']],
            'is'
        );
        if (empty($exists)) {
            $sql->execute_sql(
                "INSERT INTO {$table} (question_id, option_text, is_correct, sort_order) VALUES (?, ?, ?, ?)",
                [$questionId, $option['option_text'], $option['is_correct'], $option['sort_order']],
                'isii'
            );
            continue;
        }
        $sql->execute_sql(
            "UPDATE {$table} SET is_correct = ?, sort_order = ? WHERE id = ?",
            [$option['is_correct'], $option['sort_order'], (int)$exists[0]['id']],
            'iii'
        );
    }
}

function assets_upload(): void
{
    require_content_admin();

    $assetType = trim((string)(\ShTools\request::post('asset_type', '') ?? ''));
    $map = [
        'reading_image' => ['dir' => 'reading/images', 'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif']],
        'listening_audio' => ['dir' => 'listening/audio', 'extensions' => ['mp3', 'wav', 'm4a', 'ogg']],
        'listening_image' => ['dir' => 'listening/images', 'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif']],
        'practice_image' => ['dir' => 'practice/images', 'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif']],
        'import_file' => ['dir' => 'imports', 'extensions' => ['json', 'csv', 'xlsx']],
    ];
    if (!isset($map[$assetType])) {
        \toeic_app_api\fail(400, 'Invalid asset_type', 'INVALID_ASSET_TYPE');
    }

    $file = \ShTools\request::file_first('file');
    if ($file === null) {
        \toeic_app_api\fail(400, 'Missing upload file', 'UPLOAD_FILE_REQUIRED');
    }

    $config = admin_config();
    $maxBytes = max(1, (int)($config['max_upload_bytes'] ?? 20971520));
    if ((int)$file['size'] > $maxBytes) {
        \toeic_app_api\fail(400, 'Upload file is too large', 'UPLOAD_TOO_LARGE');
    }

    $original = (string)$file['name'];
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, $map[$assetType]['extensions'], true)) {
        \toeic_app_api\fail(400, 'Upload file extension is not allowed', 'UPLOAD_EXTENSION_NOT_ALLOWED');
    }

    $dir = ensure_data_subdir($map[$assetType]['dir']);
    $baseName = preg_replace('/[^A-Za-z0-9_-]+/', '_', pathinfo($original, PATHINFO_FILENAME)) ?: 'asset';
    $fileName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '_' . $baseName . '.' . $ext;
    $target = $dir . '/' . $fileName;

    if (!is_uploaded_file((string)$file['tmp_name']) || !move_uploaded_file((string)$file['tmp_name'], $target)) {
        \toeic_app_api\fail(500, 'Failed to save upload file', 'UPLOAD_SAVE_FAILED');
    }

    $relativePath = trim(str_replace(data_root(), '', $target), '/');
    \toeic_app_api\ok([
        'asset_type' => $assetType,
        'path' => 'backend/data/' . $relativePath,
        'relative_path' => $relativePath,
        'original_name' => $original,
        'size' => (int)$file['size'],
    ], 'asset_uploaded');
}

function vocabulary_import(): void
{
    require_content_admin();
    $items = body_items();
    $sql = \toeic_app_api\require_sql();
    $created = 0;
    $updated = 0;
    $skipped = 0;

    $sql->begin();
    try {
        foreach ($items as $item) {
            if (!is_array($item)) {
                $skipped++;
                continue;
            }
            $wordEn = text_value($item, 'word_en', '', 100);
            $wordZh = text_value($item, 'word_zh', '', 255);
            if ($wordEn === '' || $wordZh === '') {
                $skipped++;
                continue;
            }
            $exists = $sql->select('SELECT id FROM vocabulary_words WHERE word_en = ? LIMIT 1', [$wordEn], 's');
            $sql->execute_sql(
                "INSERT INTO vocabulary_words (word_en, word_zh, part_of_speech, difficulty)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    word_zh = VALUES(word_zh),
                    part_of_speech = VALUES(part_of_speech),
                    difficulty = VALUES(difficulty)",
                [$wordEn, $wordZh, nullable_text($item, 'part_of_speech', 32), nullable_text($item, 'difficulty', 32)]
            );
            empty($exists) ? $created++ : $updated++;
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        \ApiBootstrap\log_event('error', 'content_vocabulary_import_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        \toeic_app_api\fail(500, 'Failed to import vocabulary content', 'VOCABULARY_IMPORT_FAILED');
    }

    import_summary($created, $updated, $skipped);
}

function ensure_vocabulary_word(\ApiBootstrap\ManagedSql $sql, array $word): ?int
{
    $wordEn = text_value($word, 'word_en', '', 100);
    $wordZh = text_value($word, 'word_zh', '', 255);
    if ($wordEn === '') {
        return null;
    }
    if ($wordZh !== '') {
        $sql->execute_sql(
            "INSERT INTO vocabulary_words (word_en, word_zh, part_of_speech, difficulty)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                word_zh = VALUES(word_zh),
                part_of_speech = VALUES(part_of_speech),
                difficulty = VALUES(difficulty)",
            [$wordEn, $wordZh, nullable_text($word, 'part_of_speech', 32), nullable_text($word, 'difficulty', 32)]
        );
    }
    $rows = $sql->select('SELECT id FROM vocabulary_words WHERE word_en = ? LIMIT 1', [$wordEn], 's');
    return isset($rows[0]['id']) ? (int)$rows[0]['id'] : null;
}

function reading_import(): void
{
    require_content_admin();
    $items = body_items();
    $sql = \toeic_app_api\require_sql();
    $created = 0;
    $updated = 0;
    $skipped = 0;

    $sql->begin();
    try {
        foreach ($items as $item) {
            if (!is_array($item)) {
                $skipped++;
                continue;
            }
            $title = text_value($item, 'title', '', 255);
            $contentEn = text_value($item, 'content_en');
            $contentZh = text_value($item, 'content_zh');
            if ($title === '' || $contentEn === '' || $contentZh === '') {
                $skipped++;
                continue;
            }
            $exists = $sql->select('SELECT id FROM reading_articles WHERE title = ? LIMIT 1', [$title], 's');
            if (empty($exists)) {
                $sql->execute_sql(
                    'INSERT INTO reading_articles (title, content_en, content_zh, image_path, difficulty, category) VALUES (?, ?, ?, ?, ?, ?)',
                    [$title, $contentEn, $contentZh, nullable_text($item, 'image_path', 255), nullable_text($item, 'difficulty', 32), nullable_text($item, 'category', 64)]
                );
                $articleId = resolve_id($sql, 'SELECT id FROM reading_articles WHERE title = ? ORDER BY id DESC LIMIT 1', [$title], 's', 'Failed to resolve article id');
                $created++;
            } else {
                $articleId = (int)$exists[0]['id'];
                $sql->execute_sql(
                    'UPDATE reading_articles SET content_en = ?, content_zh = ?, image_path = ?, difficulty = ?, category = ? WHERE id = ?',
                    [$contentEn, $contentZh, nullable_text($item, 'image_path', 255), nullable_text($item, 'difficulty', 32), nullable_text($item, 'category', 64), $articleId]
                );
                $updated++;
            }

            $vocabulary = is_array($item['vocabulary'] ?? null) ? $item['vocabulary'] : [];
            foreach ($vocabulary as $word) {
                if (!is_array($word)) {
                    continue;
                }
                $wordId = ensure_vocabulary_word($sql, $word);
                if ($wordId !== null) {
                    $sql->execute_sql(
                        'INSERT IGNORE INTO reading_article_vocab (article_id, word_id) VALUES (?, ?)',
                        [$articleId, $wordId],
                        'ii'
                    );
                }
            }
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        \ApiBootstrap\log_event('error', 'content_reading_import_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        \toeic_app_api\fail(500, 'Failed to import reading content', 'READING_IMPORT_FAILED');
    }

    import_summary($created, $updated, $skipped);
}

function listening_import(): void
{
    require_content_admin();
    $items = body_items();
    $sql = \toeic_app_api\require_sql();
    $created = 0;
    $updated = 0;
    $skipped = 0;

    $sql->begin();
    try {
        foreach ($items as $itemIndex => $item) {
            if (!is_array($item)) {
                $skipped++;
                continue;
            }
            $title = text_value($item, 'title', '', 255);
            $audioPath = text_value($item, 'audio_path', '', 255);
            if ($title === '' || $audioPath === '') {
                $skipped++;
                continue;
            }
            $part = positive_int($item['part'] ?? 1, 1, 1, 4);
            $exists = $sql->select('SELECT id FROM listening_items WHERE title = ? LIMIT 1', [$title], 's');
            if (empty($exists)) {
                $sql->execute_sql(
                    'INSERT INTO listening_items (part, title, description, audio_path, image_path, transcript_en, transcript_zh, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$part, $title, nullable_text($item, 'description'), $audioPath, nullable_text($item, 'image_path', 255), nullable_text($item, 'transcript_en'), nullable_text($item, 'transcript_zh'), nullable_text($item, 'difficulty', 32)]
                );
                $itemId = resolve_id($sql, 'SELECT id FROM listening_items WHERE title = ? ORDER BY id DESC LIMIT 1', [$title], 's', 'Failed to resolve listening item id');
                $created++;
            } else {
                $itemId = (int)$exists[0]['id'];
                $sql->execute_sql(
                    'UPDATE listening_items SET part = ?, description = ?, audio_path = ?, image_path = ?, transcript_en = ?, transcript_zh = ?, difficulty = ? WHERE id = ?',
                    [$part, nullable_text($item, 'description'), $audioPath, nullable_text($item, 'image_path', 255), nullable_text($item, 'transcript_en'), nullable_text($item, 'transcript_zh'), nullable_text($item, 'difficulty', 32), $itemId]
                );
                $updated++;
            }

            $questions = is_array($item['questions'] ?? null) ? $item['questions'] : [];
            foreach ($questions as $questionIndex => $question) {
                if (!is_array($question)) {
                    continue;
                }
                $questionText = text_value($question, 'question_text');
                if ($questionText === '') {
                    continue;
                }
                $options = validate_options(is_array($question['options'] ?? null) ? $question['options'] : [], "items[{$itemIndex}].questions[{$questionIndex}]");
                $questionRows = $sql->select(
                    'SELECT id FROM listening_questions WHERE item_id = ? AND question_text = ? LIMIT 1',
                    [$itemId, $questionText],
                    'is'
                );
                if (empty($questionRows)) {
                    $sql->execute_sql(
                        'INSERT INTO listening_questions (item_id, question_text, sort_order) VALUES (?, ?, ?)',
                        [$itemId, $questionText, positive_int($question['sort_order'] ?? ($questionIndex + 1), $questionIndex + 1, 1, 9999)],
                        'isi'
                    );
                    $questionId = resolve_id($sql, 'SELECT id FROM listening_questions WHERE item_id = ? AND question_text = ? LIMIT 1', [$itemId, $questionText], 'is', 'Failed to resolve listening question id');
                } else {
                    $questionId = (int)$questionRows[0]['id'];
                    $sql->execute_sql('UPDATE listening_questions SET sort_order = ? WHERE id = ?', [positive_int($question['sort_order'] ?? ($questionIndex + 1), $questionIndex + 1, 1, 9999), $questionId], 'ii');
                }
                save_options($sql, 'listening_question_options', $questionId, $options);
            }
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        \ApiBootstrap\log_event('error', 'content_listening_import_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        \toeic_app_api\fail(500, 'Failed to import listening content', 'LISTENING_IMPORT_FAILED');
    }

    import_summary($created, $updated, $skipped);
}

function practice_import(): void
{
    require_content_admin();
    $items = body_items();
    $sql = \toeic_app_api\require_sql();
    $created = 0;
    $updated = 0;
    $skipped = 0;

    $sql->begin();
    try {
        foreach ($items as $itemIndex => $item) {
            if (!is_array($item)) {
                $skipped++;
                continue;
            }
            $type = text_value($item, 'type', 'reading', 32);
            if (!in_array($type, ['reading', 'filling'], true)) {
                $skipped++;
                continue;
            }
            $questionText = text_value($item, 'question_text');
            if ($questionText === '') {
                $skipped++;
                continue;
            }

            $passageId = null;
            if ($type === 'reading' && is_array($item['passage'] ?? null)) {
                $passage = $item['passage'];
                $passageTitle = text_value($passage, 'title', '', 255);
                $passageContent = nullable_text($passage, 'content');
                $passageImagePath = nullable_text($passage, 'image_path', 255);
                if ($passageTitle !== '') {
                    $passageRows = $sql->select('SELECT id FROM practice_passages WHERE title = ? AND type = ? LIMIT 1', [$passageTitle, $type], 'ss');
                    if (empty($passageRows)) {
                        $sql->execute_sql(
                            'INSERT INTO practice_passages (type, title, content, image_path, explanation) VALUES (?, ?, ?, ?, ?)',
                            [$type, $passageTitle, $passageContent, $passageImagePath, nullable_text($passage, 'explanation')]
                        );
                        $passageId = resolve_id($sql, 'SELECT id FROM practice_passages WHERE title = ? AND type = ? ORDER BY id DESC LIMIT 1', [$passageTitle, $type], 'ss', 'Failed to resolve practice passage id');
                    } else {
                        $passageId = (int)$passageRows[0]['id'];
                        $sql->execute_sql(
                            'UPDATE practice_passages SET content = ?, image_path = ?, explanation = ? WHERE id = ?',
                            [$passageContent, $passageImagePath, nullable_text($passage, 'explanation'), $passageId]
                        );
                    }
                }
            }

            $options = validate_options(is_array($item['options'] ?? null) ? $item['options'] : [], "items[{$itemIndex}]");
            $questionRows = $passageId !== null
                ? $sql->select('SELECT id FROM practice_questions WHERE passage_id = ? AND type = ? AND question_text = ? LIMIT 1', [$passageId, $type, $questionText], 'iss')
                : $sql->select('SELECT id FROM practice_questions WHERE passage_id IS NULL AND type = ? AND question_text = ? LIMIT 1', [$type, $questionText], 'ss');

            if (empty($questionRows)) {
                $sql->execute_sql(
                    'INSERT INTO practice_questions (passage_id, type, part, question_text, image_path, explanation, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$passageId, $type, isset($item['part']) ? positive_int($item['part'], 1, 1, 9) : null, $questionText, nullable_text($item, 'image_path', 255), nullable_text($item, 'explanation'), nullable_text($item, 'difficulty', 32)]
                );
                $questionId = $passageId !== null
                    ? resolve_id($sql, 'SELECT id FROM practice_questions WHERE passage_id = ? AND type = ? AND question_text = ? LIMIT 1', [$passageId, $type, $questionText], 'iss', 'Failed to resolve practice question id')
                    : resolve_id($sql, 'SELECT id FROM practice_questions WHERE passage_id IS NULL AND type = ? AND question_text = ? LIMIT 1', [$type, $questionText], 'ss', 'Failed to resolve practice question id');
                $created++;
            } else {
                $questionId = (int)$questionRows[0]['id'];
                $sql->execute_sql(
                    'UPDATE practice_questions SET part = ?, image_path = ?, explanation = ?, difficulty = ? WHERE id = ?',
                    [isset($item['part']) ? positive_int($item['part'], 1, 1, 9) : null, nullable_text($item, 'image_path', 255), nullable_text($item, 'explanation'), nullable_text($item, 'difficulty', 32), $questionId]
                );
                $updated++;
            }
            save_options($sql, 'practice_options', $questionId, $options);
        }
        $sql->commit();
    } catch (\Throwable $e) {
        $sql->rollback();
        \ApiBootstrap\log_event('error', 'content_practice_import_failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
        \toeic_app_api\fail(500, 'Failed to import practice content', 'PRACTICE_IMPORT_FAILED');
    }

    import_summary($created, $updated, $skipped);
}

?>
