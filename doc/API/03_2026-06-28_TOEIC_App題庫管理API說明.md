# TOEIC App 題庫管理 API 說明

本文說明後台題庫匯入與素材上傳 API。這組 API 是管理用途，預設關閉，且不寫在 `backend/api/toeic_app_api.php`，實作檔案為 `backend/api/toeic_content_admin_api.php`。

## 啟用設定

在 `backend/config/config.json` 設定：

```json
{
    "content_admin": {
        "update_content": true,
        "admin_token": "請換成足夠長的隨機字串",
        "data_dir": "backend/data",
        "max_upload_bytes": 20971520
    }
}
```

欄位說明：

| 欄位 | 型別 | 說明 |
|---|---|---|
| `update_content` | boolean | `true` 才允許使用題庫管理 API；`false` 會回 `CONTENT_UPDATE_DISABLED` |
| `admin_token` | string | 管理 API 額外驗證 token，必須由 `X-Admin-Token` 傳入 |
| `data_dir` | string | 題目圖片、音檔、匯入檔的儲存根目錄，預設 `backend/data` |
| `max_upload_bytes` | integer | 單檔上傳大小上限，預設 `20971520` bytes |

## 權限條件

每一個管理 API 都需要同時符合：

1. 一般使用者登入 token 有效。
2. `content_admin.update_content` 為 `true`。
3. `content_admin.admin_token` 已設定且不是空字串。
4. Request header `X-Admin-Token` 與 config 內的 `admin_token` 相同。

共用 Header：

```http
Authorization: Bearer <access_token>
X-Admin-Token: <admin_token>
Content-Type: application/json
```

素材上傳 API 使用 `multipart/form-data`，其餘匯入 API 使用 JSON。

## 題型分類

目前題庫資料可分為四類：

| 題型 | 主要資料表 | 管理 API |
|---|---|---|
| 單字 | `vocabulary_words` | `POST /api/v1/admin/content/vocabulary/import` |
| 閱讀 | `reading_articles`, `reading_article_vocab` | `POST /api/v1/admin/content/reading/import` |
| 聽力 | `listening_items`, `listening_questions`, `listening_question_options` | `POST /api/v1/admin/content/listening/import` |
| 練習題 | `practice_passages`, `practice_questions`, `practice_options` | `POST /api/v1/admin/content/practice/import` |

素材預設放在：

```txt
backend/data/
├── vocabulary/
├── reading/images/
├── listening/audio/
├── listening/images/
├── practice/images/
└── imports/
```

注意：目前 `backend/` 目錄通常不建議直接對外公開。前端需要顯示閱讀圖片時，應使用閱讀 API 回傳的 `image_url`；聽力與練習題素材也應使用各自 API 回傳的受控 URL，避免直接暴露 backend 檔案路徑。

## POST /api/v1/admin/content/assets/upload

上傳圖片、音檔或匯入檔。

Request：

```http
Content-Type: multipart/form-data
Authorization: Bearer <access_token>
X-Admin-Token: <admin_token>
```

Form 欄位：

| 欄位 | 必填 | 說明 |
|---|---:|---|
| `asset_type` | 是 | 素材類型 |
| `file` | 是 | 上傳檔案 |

`asset_type` 可用值：

| 值 | 儲存目錄 | 允許副檔名 |
|---|---|---|
| `reading_image` | `backend/data/reading/images` | `jpg`, `jpeg`, `png`, `webp`, `gif` |
| `listening_audio` | `backend/data/listening/audio` | `mp3`, `wav`, `m4a`, `ogg` |
| `listening_image` | `backend/data/listening/images` | `jpg`, `jpeg`, `png`, `webp`, `gif` |
| `practice_image` | `backend/data/practice/images` | `jpg`, `jpeg`, `png`, `webp`, `gif` |
| `import_file` | `backend/data/imports` | `json`, `csv`, `xlsx` |

成功回應：

```json
{
    "status": true,
    "msg": "asset_uploaded",
    "data": {
        "asset_type": "listening_audio",
        "path": "backend/data/listening/audio/20260628_120000_xxxxxx_audio.mp3",
        "relative_path": "listening/audio/20260628_120000_xxxxxx_audio.mp3",
        "original_name": "audio.mp3",
        "size": 123456
    }
}
```

閱讀圖片上傳後，將回傳的 `path` 寫入 `POST /api/v1/admin/content/reading/import` 的 `image_path`。App 端讀取文章時會取得 `image_url`，前端用 `image_url` 顯示圖片，不直接讀 `backend/data/reading/images/...`。

## POST /api/v1/admin/content/vocabulary/import

匯入或更新單字。判斷重複的鍵是 `word_en`。

Request：

```json
{
    "items": [
        {
            "word_en": "invoice",
            "word_zh": "發票",
            "part_of_speech": "noun",
            "difficulty": "easy"
        }
    ]
}
```

成功回應：

```json
{
    "status": true,
    "msg": "imported",
    "data": {
        "created_count": 1,
        "updated_count": 0,
        "skipped_count": 0,
        "errors": []
    }
}
```

## POST /api/v1/admin/content/reading/import

匯入或更新閱讀文章。判斷重複的鍵是 `title`。可同時建立或連結單字。

Request：

```json
{
    "items": [
        {
            "title": "Office Relocation Notice",
            "content_en": "Our office will move to the new building next month.",
            "content_zh": "我們的辦公室下個月會搬到新大樓。",
            "image_path": "backend/data/reading/images/notice.png",
            "difficulty": "easy",
            "category": "notice",
            "vocabulary": [
                {
                    "word_en": "relocation",
                    "word_zh": "搬遷",
                    "part_of_speech": "noun",
                    "difficulty": "medium"
                }
            ]
        }
    ]
}
```

## POST /api/v1/admin/content/listening/import

匯入或更新聽力題組。判斷重複的鍵是 `title`。每題選項至少兩個，且必須剛好一個 `is_correct = true`。

Request：

```json
{
    "items": [
        {
            "part": 2,
            "title": "Meeting Room Change",
            "description": "A short workplace announcement.",
            "audio_path": "backend/data/listening/audio/meeting_room.mp3",
            "image_path": "backend/data/listening/images/meeting_room.png",
            "transcript_en": "The meeting has been moved to Room 305.",
            "transcript_zh": "會議已移到 305 會議室。",
            "difficulty": "easy",
            "questions": [
                {
                    "question_text": "Where will the meeting be held?",
                    "sort_order": 1,
                    "options": [
                        {
                            "option_text": "Room 305",
                            "is_correct": true,
                            "sort_order": 1
                        },
                        {
                            "option_text": "Room 205",
                            "is_correct": false,
                            "sort_order": 2
                        }
                    ]
                }
            ]
        }
    ]
}
```

## POST /api/v1/admin/content/practice/import

匯入或更新練習題。`type` 支援：

| `type` | 說明 |
|---|---|
| `reading` | 有閱讀文章的題目，可帶 `passage` |
| `filling` | 填空題，不一定需要 `passage` |

每題選項至少兩個，且必須剛好一個 `is_correct = true`。

Request：

```json
{
    "items": [
        {
            "type": "reading",
            "part": 7,
            "question_text": "What is the purpose of the notice?",
            "image_path": null,
            "explanation": "The notice announces a relocation.",
            "difficulty": "medium",
            "passage": {
                "title": "Training Registration",
                "content": "Employees must register before Friday.",
                "image_path": "backend/data/practice/images/training-registration.png",
                "explanation": "This is an internal notice."
            },
            "options": [
                {
                    "option_text": "To announce a registration deadline",
                    "is_correct": true,
                    "sort_order": 1
                },
                {
                    "option_text": "To cancel a training session",
                    "is_correct": false,
                    "sort_order": 2
                }
            ]
        },
        {
            "type": "filling",
            "part": 5,
            "question_text": "The manager will _____ the report tomorrow.",
            "image_path": "backend/data/practice/images/report-question.png",
            "explanation": "review is the best verb in this sentence.",
            "difficulty": "easy",
            "options": [
                {
                    "option_text": "review",
                    "is_correct": true
                },
                {
                    "option_text": "reviewed",
                    "is_correct": false
                }
            ]
        }
    ]
}
```

欄位補充：

- `items[].image_path` 會寫入 `practice_questions.image_path`，用於題目本身的附圖。
- `items[].passage.image_path` 會寫入 `practice_passages.image_path`，用於 reading 題組文章或段落附圖。
- 若圖片是透過 `POST /api/v1/admin/content/assets/upload` 上傳，`asset_type` 使用 `practice_image`，再把回傳路徑填入上述 `image_path` 欄位。
- 前端顯示圖片時應使用刷題 API 回傳的 `image_url`；`image_path` 是管理與除錯用的原始路徑。

## 常見錯誤碼

| HTTP | code | 說明 |
|---:|---|---|
| 401 | `AUTH_REQUIRED` / `AUTH_INVALID` | 登入 token 缺失、無效或過期 |
| 401 | `ADMIN_TOKEN_REQUIRED` | 缺少 `X-Admin-Token` |
| 403 | `CONTENT_UPDATE_DISABLED` | `content_admin.update_content` 不是 `true` |
| 403 | `ADMIN_TOKEN_NOT_CONFIGURED` | config 沒有設定 `admin_token` |
| 403 | `ADMIN_TOKEN_INVALID` | `X-Admin-Token` 不正確 |
| 400 | `INVALID_ITEMS` | JSON body 沒有合法的 `items` array |
| 400 | `INVALID_OPTIONS` | 選項格式錯誤、少於兩個選項，或正確答案數量不是一個 |
| 400 | `INVALID_ASSET_TYPE` | 不支援的 `asset_type` |
| 400 | `UPLOAD_FILE_REQUIRED` | 沒有上傳 `file` |
| 400 | `UPLOAD_TOO_LARGE` | 檔案超過 `max_upload_bytes` |
| 400 | `UPLOAD_EXTENSION_NOT_ALLOWED` | 副檔名不允許 |
| 500 | `UPLOAD_SAVE_FAILED` | 檔案儲存失敗 |
| 500 | `CONTENT_ID_RESOLVE_FAILED` | 新增後無法解析資料 ID |
| 500 | `VOCABULARY_IMPORT_FAILED` | 單字匯入過程發生例外 |
| 500 | `READING_IMPORT_FAILED` | 閱讀匯入過程發生例外 |
| 500 | `LISTENING_IMPORT_FAILED` | 聽力匯入過程發生例外 |
| 500 | `PRACTICE_IMPORT_FAILED` | 練習題匯入過程發生例外 |

## 匯入行為

- 匯入 API 以 `items` 為單位批次處理。
- 必填欄位不足的 item 會計入 `skipped_count`。
- DB 操作發生例外時，該 API request 會 rollback，不會提交半批資料。
- 已存在的資料會依目前 API 的重複鍵更新，不會盲目新增重複題目。
- 本 API 目前只負責匯入資料與上傳素材，不負責解析 CSV/XLSX；若要支援從上傳檔自動解析，需要另外新增 parser 流程。
