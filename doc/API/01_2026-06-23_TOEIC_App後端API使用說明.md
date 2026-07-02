# TOEIC App 後端 API 使用說明

本文說明 TOEIC App 後端 API 的用途、呼叫方式、輸入參數與回傳範例。

## 基本資訊

| 項目 | 說明 |
|---|---|
| API Base Path | `/api/v1` |
| 支援 HTTP Method | 僅使用 `GET` 與 `POST` |
| Request Body | `POST` 建議使用 JSON |
| Response Format | JSON |
| 登入驗證 | `Authorization: Bearer <access_token>` |
| Token 儲存方式 | 後端只儲存 token hash，不儲存明文 token |
| 註冊開關 | `backend/config/config.json` 的 `can_register_by_self` |

## Header 規則

未登入 API：

```http
Content-Type: application/json
```

已登入 API：

```http
Content-Type: application/json
Authorization: Bearer <access_token>
```

## 共用回應格式

成功：

```json
{
  "status": true,
  "msg": "success",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

失敗：

```json
{
  "status": false,
  "msg": "Invalid or expired token",
  "code": "AUTH_INVALID",
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

常見 HTTP 狀態碼：

| HTTP Code | 說明 |
|---:|---|
| 200 | 成功 |
| 400 | 輸入參數錯誤 |
| 401 | 未登入、Token 遺失、Token 過期或無效 |
| 403 | 功能被關閉或權限不足 |
| 404 | 資源不存在 |
| 409 | 資料衝突，例如帳號或 Email 重複 |
| 419 | CSRF 驗證失敗。App Bearer token 模式通常不使用 |
| 429 | Rate limit |
| 500 | 伺服器錯誤 |
| 503 | 資料庫不可用或維護中 |

## 共用參數規則

所有 ID 類參數，例如 `session_id`、`article_id`、`attempt_id`，都必須是正整數。

以下輸入會視為參數錯誤並回傳 `400`：

- `0`
- 空字串
- 非數字字串
- 負數
- 超過 PHP 整數上限的數字

常見 ID 參數錯誤碼：

| Code | HTTP | 說明 |
|---|---:|---|
| `INVALID_SESSION_ID` | 400 | `session_id` 格式不是正整數 |
| `INVALID_ARTICLE_ID` | 400 | `article_id` 格式不是正整數 |
| `INVALID_ATTEMPT_ID` | 400 | `attempt_id` 格式不是正整數 |
| `DEVICE_SESSION_NOT_FOUND` | 404 | 指定 session 不存在、不屬於目前使用者，或已被撤銷 |
| `ARTICLE_NOT_FOUND` | 404 | 指定閱讀文章不存在 |
| `ATTEMPT_NOT_FOUND` | 404 | 指定 attempt 不存在、不屬於目前使用者，或狀態不可提交 |

## Auth API

### POST `/api/v1/auth/register`

功能：註冊 App 使用者，並建立目前裝置登入工作階段。

限制：

- `backend/config/config.json` 的 `can_register_by_self` 必須為 `true`。
- 此 API 套用 `login` rate limit policy。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `account` | string | 是 | 登入帳號，允許英數字、底線、點、連字號，長度 4 到 64 |
| `password` | string | 是 | 密碼，長度 8 到 256 |
| `name` | string | 是 | 使用者姓名，長度最多 100 |
| `email` | string | 是 | Email，必須唯一 |
| `device_id` | string | 否 | App 裝置 ID，最多 128 |
| `device_name` | string | 否 | 裝置名稱，最多 128 |

範例：

```json
{
  "account": "student001",
  "password": "passw0rd123",
  "name": "王小明",
  "email": "student001@example.com",
  "device_id": "ios-uuid-001",
  "device_name": "iPhone 15"
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "registered",
  "data": {
    "user": {
      "id": 1,
      "account": "student001",
      "email": "student001@example.com",
      "name": "王小明",
      "email_verified_at": null,
      "status": "active",
      "created_at": "2026-06-23 22:00:00",
      "updated_at": null
    },
    "auth": {
      "session_id": 1,
      "access_token": "token_plaintext_only_returned_once",
      "expires_in": 2592000,
      "expires_at": "2026-07-23T22:00:00+08:00"
    }
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `REGISTER_DISABLED` | `can_register_by_self` 為 `false` |
| `INVALID_ACCOUNT` | 帳號格式錯誤 |
| `INVALID_PASSWORD` | 密碼長度不符 |
| `INVALID_NAME` | 姓名為空或太長 |
| `INVALID_EMAIL` | Email 格式錯誤 |
| `USER_EXISTS` | 帳號或 Email 已存在 |

### POST `/api/v1/auth/login`

功能：登入並建立一筆新的裝置工作階段。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `account` | string | 是 | 帳號或 Email |
| `password` | string | 是 | 密碼 |
| `device_id` | string | 否 | 裝置 ID |
| `device_name` | string | 否 | 裝置名稱 |

範例：

```json
{
  "account": "student001",
  "password": "passw0rd123",
  "device_id": "android-uuid-001",
  "device_name": "Pixel 9"
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "logged_in",
  "data": {
    "user": {
      "id": 1,
      "account": "student001",
      "email": "student001@example.com",
      "name": "王小明",
      "email_verified_at": null,
      "status": "active",
      "created_at": "2026-06-23 22:00:00",
      "updated_at": null
    },
    "auth": {
      "session_id": 2,
      "access_token": "token_plaintext_only_returned_once",
      "expires_in": 2592000,
      "expires_at": "2026-07-23T22:00:00+08:00"
    }
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### GET `/api/v1/auth/status`

功能：檢查目前 Bearer token 是否有效，並回傳登入使用者與 session。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "logged_in": true,
    "user": {
      "id": 1,
      "account": "student001",
      "email": "student001@example.com",
      "name": "王小明",
      "email_verified_at": null,
      "status": "active",
      "created_at": "2026-06-23 22:00:00",
      "updated_at": null
    },
    "session": {
      "id": 2,
      "device_id": "android-uuid-001",
      "device_name": "Pixel 9",
      "created_at": "2026-06-23 22:10:00",
      "last_seen_at": "2026-06-23 22:12:00",
      "expires_at": "2026-07-23 22:10:00"
    }
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/auth/logout`

功能：登出目前裝置，也就是撤銷目前 Bearer token 對應的 session。

需要登入：是。

Request JSON：無，可送 `{}`。

成功回傳：

```json
{
  "status": true,
  "msg": "logged_out",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/auth/logout-all`

功能：登出全部裝置，或只登出其他裝置。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `keep_current` | bool | 否 | `false` | `true` 代表保留目前裝置，只登出其他裝置 |

範例：

```json
{
  "keep_current": true
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "logged_out_all",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

## User API

### GET `/api/v1/user/me`

功能：取得目前登入者個人資料。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "user": {
      "id": 1,
      "account": "student001",
      "email": "student001@example.com",
      "name": "王小明",
      "email_verified_at": null,
      "status": "active",
      "created_at": "2026-06-23 22:00:00",
      "updated_at": null
    }
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/user/me`

功能：修改個人資料。因本專案只使用 `GET` / `POST`，更新資料也使用 `POST`。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `name` | string | 否 | 新姓名 |
| `email` | string | 否 | 新 Email，必須唯一；更新後 `email_verified_at` 會清空 |

範例：

```json
{
  "name": "王大明",
  "email": "new-email@example.com"
}
```

成功回傳：同 `GET /user/me`。

### POST `/api/v1/user/password`

功能：修改密碼，可選擇登出其他裝置。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `current_password` | string | 是 | 目前密碼 |
| `new_password` | string | 是 | 新密碼，長度 8 到 256 |
| `logout_other_devices` | bool | 否 | 是否撤銷其他裝置 session |

範例：

```json
{
  "current_password": "passw0rd123",
  "new_password": "new-passw0rd-456",
  "logout_other_devices": true
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "password_updated",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

## Preferences API

### GET `/api/v1/user/preferences`

功能：取得使用者偏好設定。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "preferences": {
      "user_id": 1,
      "daily_goal_minutes": 30,
      "notification_enabled": true,
      "preferred_practice_type": "reading",
      "learning_level": "beginner",
      "ui_language": "zh-TW",
      "updated_at": "2026-06-23 22:30:00"
    }
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/user/preferences`

功能：新增或更新使用者偏好設定。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 範圍 / 說明 |
|---|---:|---:|---|
| `daily_goal_minutes` | int | 否 | 1 到 1440，預設 30 |
| `notification_enabled` | bool | 否 | 是否開啟通知 |
| `preferred_practice_type` | string | 否 | 例如 `reading`、`filling`、`listening`、`vocabulary` |
| `learning_level` | string | 否 | 例如 `beginner`、`intermediate`、`advanced` |
| `ui_language` | string | 否 | 預設 `zh-TW` |

範例：

```json
{
  "daily_goal_minutes": 45,
  "notification_enabled": true,
  "preferred_practice_type": "reading",
  "learning_level": "intermediate",
  "ui_language": "zh-TW"
}
```

成功回傳：同 `GET /user/preferences`。

## Devices API

### GET `/api/v1/user/devices`

功能：列出目前使用者有效登入裝置。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "devices": [
      {
        "id": 2,
        "device_id": "android-uuid-001",
        "device_name": "Pixel 9",
        "ip_address": "203.0.113.10",
        "user_agent": "App/1.0 Android",
        "created_at": "2026-06-23 22:10:00",
        "last_seen_at": "2026-06-23 22:30:00",
        "expires_at": "2026-07-23 22:10:00",
        "is_current": true
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/user/devices/revoke`

功能：撤銷指定裝置 session。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `session_id` | int | 是 | 要撤銷的 session ID |

範例：

```json
{
  "session_id": 3
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "device_revoked",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_SESSION_ID` | `session_id` 不是正整數 |
| `DEVICE_SESSION_NOT_FOUND` | session 不存在、不屬於目前使用者，或已被撤銷 |

## Home / Study API

### GET `/api/v1/home/summary`

功能：首頁摘要。

需要登入：是。

目前回傳：

| 欄位 | 說明 |
|---|---|
| `weekly_study_seconds` | 最近 7 天學習秒數 |
| `recent_accuracy` | 最近 30 天刷題正確率百分比，無資料為 `null` |
| `today_task_progress` | 今日任務，暫回 `null` |
| `estimated_toeic_score` | 預估 TOEIC 分數，暫回 `null` |
| `next_activity` | 建議下一項活動，暫回 `null` |

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "weekly_study_seconds": 7200,
    "recent_accuracy": 82.35,
    "today_task_progress": null,
    "estimated_toeic_score": null,
    "next_activity": null
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/study-sessions/heartbeat`

功能：記錄學習時間。前端可以在使用者完成一段活動或固定時間間隔呼叫。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `spent_seconds` | int | 是 | 本次學習秒數，1 到 86400 |
| `activity_type` | string | 否 | 預設 `general`；可用 `vocabulary`、`reading`、`listening`、`practice` |
| `started_at` | string | 否 | 學習開始時間，例如 `2026-06-23 22:00:00` |

範例：

```json
{
  "spent_seconds": 300,
  "activity_type": "reading",
  "started_at": "2026-06-23 22:00:00"
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "study_time_recorded",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

## Vocabulary API

### POST `/api/v1/vocabulary/sets`

功能：取得一組學習單字。後端會記錄這批單字已派發給使用者。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `count` | int | 否 | 10 | 1 到 50 |
| `force_refresh` | bool | 否 | false | `false` 時優先回傳目前登入 session 的 current 單字組；`true` 時刷新一組 |

範例：

```json
{
  "count": 10,
  "force_refresh": true
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "set_id": 5,
    "words": [
      {
        "id": 1,
        "word_en": "invoice",
        "word_zh": "發票",
        "part_of_speech": "noun",
        "difficulty": "beginner"
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### GET `/api/v1/vocabulary/current`

功能：取得目前登入 session 的 current 單字組。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "set_id": 5,
    "words": []
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/vocabulary/practice/attempts`

功能：建立單字練習 attempt。優先從使用者已看過的單字抽題；若沒有曝光紀錄，則從全部單字抽題。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `count` | int | 否 | 10 | 1 到 50 |
| `mode` | string | 否 | `zh_to_en` | 目前主要支援中翻英 |

範例：

```json
{
  "count": 10,
  "mode": "zh_to_en"
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "attempt_id": 8,
    "questions": [
      {
        "word_id": 1,
        "prompt": "發票",
        "mode": "zh_to_en"
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

補充：

- `attempt_id` 正常情況會是正整數。
- 如果沒有可抽題的單字資料，會回 `attempt_id: null`，`msg` 為 `no_vocabulary_words`。

### POST `/api/v1/vocabulary/practice/submit`

功能：提交單字練習答案並批改。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `attempt_id` | int | 是 | 單字練習 attempt ID |
| `answers` | array | 是 | 答案陣列 |
| `answers[].word_id` | int | 是 | 單字 ID |
| `answers[].answer` | string | 是 | 使用者輸入答案 |

範例：

```json
{
  "attempt_id": 8,
  "answers": [
    {
      "word_id": 1,
      "answer": "invoice"
    }
  ]
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "submitted",
  "data": {
    "attempt_id": 8,
    "correct_count": 1,
    "total_count": 1,
    "results": [
      {
        "word_id": 1,
        "is_correct": true,
        "user_answer": "invoice",
        "correct_answer": "invoice"
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ATTEMPT_ID` | `attempt_id` 不是正整數 |
| `ATTEMPT_NOT_FOUND` | attempt 不存在、不屬於目前使用者，或不是 `in_progress` 狀態 |

## Reading API

### GET `/api/v1/reading/articles`

功能：取得閱讀文章列表。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `page` | int | 否 | 1 | 頁碼 |
| `per_page` | int | 否 | 20 | 每頁筆數，1 到 100 |
| `difficulty` | string | 否 | 無 | 難度篩選 |
| `category` | string | 否 | 無 | 分類篩選 |

範例：

```http
GET /api/v1/reading/articles?page=1&per_page=10&difficulty=beginner&category=business
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "page": 1,
    "per_page": 10,
    "items": [
      {
        "id": 1,
        "title": "A Business Email",
        "image_path": null,
        "image_url": null,
        "difficulty": "beginner",
        "category": "business",
        "created_at": "2026-06-23 22:00:00"
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### GET `/api/v1/reading/article`

功能：取得單篇閱讀文章完整內容與相關單字。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `article_id` | int | 是 | 文章 ID |

範例：

```http
GET /api/v1/reading/article?article_id=1
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "article": {
      "id": 1,
      "title": "A Business Email",
      "content_en": "Dear Mr. Chen, ...",
      "content_zh": "親愛的陳先生，...",
      "image_path": null,
      "image_url": null,
      "difficulty": "beginner",
      "category": "business",
      "created_at": "2026-06-23 22:00:00"
    },
    "vocabulary": [
      {
        "id": 1,
        "word_en": "invoice",
        "word_zh": "發票"
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ARTICLE_ID` | `article_id` 不是正整數 |
| `ARTICLE_NOT_FOUND` | 文章不存在 |

### GET `/api/v1/reading/assets/image`

功能：讀取閱讀文章附圖。前端通常不需要自行組 URL，應直接使用 `GET /api/v1/reading/articles` 或 `GET /api/v1/reading/article` 回傳的 `image_url`。

需要登入：否。`image_url` 內含短效簽章，簽章由登入後的閱讀 API 回傳。

Query Params：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `article_id` | int | 是 | 文章 ID |
| `expires` | int | 是 | 簽章到期 Unix timestamp |
| `token` | string | 是 | 圖片讀取簽章 |

前端使用範例：

```html
<img src="/api/v1/reading/assets/image?article_id=1&expires=...&token=..." alt="">
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ARTICLE_ID` | `article_id` 不是正整數 |
| `INVALID_ASSET_TOKEN` | 簽章不存在、錯誤或已過期 |
| `READING_ASSET_NOT_FOUND` | 文章沒有圖片，或圖片檔不存在 |
| `UNSUPPORTED_READING_ASSET_TYPE` | 圖片副檔名不支援 |

### POST `/api/v1/reading/progress`

功能：記錄閱讀進度與學習時間。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `article_id` | int | 是 | 文章 ID |
| `spent_seconds` | int | 否 | 本次閱讀秒數 |
| `completed` | bool | 否 | 是否完成閱讀 |

範例：

```json
{
  "article_id": 1,
  "spent_seconds": 180,
  "completed": true
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "reading_progress_saved",
  "data": {},
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ARTICLE_ID` | `article_id` 不是正整數 |
| `ARTICLE_NOT_FOUND` | 文章不存在，因此不會寫入閱讀進度 |

## Listening API

### GET `/api/v1/listening/items`

功能：取得聽力素材、題目與選項。此 API 可用於預覽或非正式練習；正式作答與批改建議使用 `POST /api/v1/listening/attempts`，避免前端取題與後端 attempt 抽題不一致。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `part` | int | 否 | 1 | TOEIC 聽力 Part，1 到 4 |
| `count` | int | 否 | 5 | 1 到 50 |

範例：

```http
GET /api/v1/listening/items?part=1&count=5
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "items": [
      {
        "id": 1,
        "part": 1,
        "title": "Office Photo",
        "description": "Choose the sentence that best describes the picture.",
        "audio_path": "/media/listening/part1_001.mp3",
        "audio_url": "/api/v1/listening/assets/audio/1?expires=1782900000&token=xxxxxxxx",
        "image_path": "/media/listening/part1_001.jpg",
        "image_url": "/api/v1/listening/assets/image/1?expires=1782900000&token=xxxxxxxx",
        "transcript_en": null,
        "transcript_zh": null,
        "difficulty": "beginner",
        "created_at": "2026-06-23 22:00:00",
        "questions": [
          {
            "id": 1,
            "question_text": "Choose the best description.",
            "sort_order": 1,
            "options": [
              {
                "id": 1,
                "option_text": "A man is using a computer.",
                "sort_order": 1
              }
            ]
          }
        ]
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/listening/attempts`

功能：建立聽力練習 attempt，並回傳本次 attempt 抽到的聽力素材、音檔 URL、圖片 URL、題目與選項。前端正式出題應以此回傳為準。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `part` | int | 否 | 1 | TOEIC 聽力 Part，1 到 4 |
| `count` | int | 否 | 5 | 抽取素材數 |

範例：

```json
{
  "part": 1,
  "count": 5
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "attempt_id": 10,
    "items": [
      {
        "id": 1,
        "part": 1,
        "title": "Office Photo",
        "description": "Choose the sentence that best describes the picture.",
        "audio_path": "backend/data/listening/audio/part1_001.mp3",
        "audio_url": "/api/v1/listening/assets/audio/1?expires=1782900000&token=xxxxxxxx",
        "image_path": "backend/data/listening/images/part1_001.jpg",
        "image_url": "/api/v1/listening/assets/image/1?expires=1782900000&token=xxxxxxxx",
        "transcript_en": null,
        "transcript_zh": null,
        "difficulty": "beginner",
        "created_at": "2026-06-23 22:00:00",
        "questions": [
          {
            "id": 1,
            "question_text": "Choose the best description.",
            "sort_order": 1,
            "options": [
              {
                "id": 1,
                "option_text": "A man is using a computer.",
                "sort_order": 1
              }
            ]
          }
        ]
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

補充：

- `attempt_id` 正常情況會是正整數。
- `items` 是本次 attempt 實際抽到的題組；前端提交答案時應使用這批題目的 `questions[].id` 與 `options[].id`。
- `audio_url` / `image_url` 是有期限的資源 URL，前端應優先使用這兩個欄位播放音檔與顯示圖片；`audio_path` / `image_path` 保留原始資料路徑供管理與除錯使用。
- 如果沒有可抽題的聽力素材，會回 `attempt_id: null`，`msg` 為 `no_listening_items`。

### GET `/api/v1/listening/attempt`

功能：依 attempt 取得本次聽力題組。適合前端重新整理頁面、返回作答頁、或需要恢復尚未提交的 attempt。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `attempt_id` | int | 是 | 聽力 attempt ID |

範例：

```http
GET /api/v1/listening/attempt?attempt_id=10
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "attempt": {
      "id": 10,
      "user_id": 1,
      "part": 1,
      "status": "in_progress",
      "started_at": "2026-06-23 22:00:00",
      "submitted_at": null,
      "correct_count": 0,
      "total_count": 0
    },
    "items": [
      {
        "id": 1,
        "part": 1,
        "title": "Office Photo",
        "audio_url": "/api/v1/listening/assets/audio/1?expires=1782900000&token=xxxxxxxx",
        "image_url": "/api/v1/listening/assets/image/1?expires=1782900000&token=xxxxxxxx",
        "questions": []
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ATTEMPT_ID` | `attempt_id` 不是正整數 |
| `ATTEMPT_NOT_FOUND` | attempt 不存在或不屬於目前使用者 |

### GET `/api/v1/listening/assets/audio/{item_id}`

功能：取得聽力素材音檔。此 URL 由 `audio_url` 產生，包含 `expires` 與 `token`，前端通常不需要自行組合。

範例：

```http
GET /api/v1/listening/assets/audio/1?expires=1782900000&token=xxxxxxxx
```

補充：

- 支援 `mp3`、`wav`、`m4a`、`ogg`。
- 支援 HTTP Range，瀏覽器 `<audio>` 可用於播放與拖曳進度。
- 若原始 `audio_path` 是 `http://` 或 `https://`，通過 token 驗證後會導向該 URL。

### GET `/api/v1/listening/assets/image/{item_id}`

功能：取得聽力素材圖片。此 URL 由 `image_url` 產生，包含 `expires` 與 `token`，前端通常不需要自行組合。

範例：

```http
GET /api/v1/listening/assets/image/1?expires=1782900000&token=xxxxxxxx
```

補充：

- 支援 `jpg`、`jpeg`、`png`、`webp`、`gif`。
- 若題目沒有圖片，`image_url` 會是 `null`。

### POST `/api/v1/listening/submit`

功能：提交聽力答案並批改。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `attempt_id` | int | 是 | 聽力 attempt ID |
| `answers` | array | 是 | 答案陣列 |
| `answers[].question_id` | int | 是 | 題目 ID |
| `answers[].option_id` | int | 否 | 選項 ID，未作答可省略或給 `null` |

範例：

```json
{
  "attempt_id": 10,
  "answers": [
    {
      "question_id": 1,
      "option_id": 1
    }
  ]
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "submitted",
  "data": {
    "attempt_id": 10,
    "correct_count": 1,
    "total_count": 1,
    "results": [
      {
        "question_id": 1,
        "selected_option_id": 1,
        "correct_option_id": 1,
        "is_correct": true
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ATTEMPT_ID` | `attempt_id` 不是正整數 |
| `ATTEMPT_NOT_FOUND` | attempt 不存在、不屬於目前使用者，或不是 `in_progress` 狀態 |

### GET `/api/v1/listening/progress/summary`

功能：取得聽力練習統計摘要。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "summary": {
      "attempt_count": 3,
      "correct_count": 18,
      "total_count": 25,
      "accuracy": 72
    }
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

## Practice API

### POST `/api/v1/practice/attempts`

功能：建立刷題練習 attempt。支援 `reading` 與 `filling`。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `type` | string | 否 | `reading` | `reading` 或 `filling` |
| `question_count` | int | 否 | 5 | 建議使用 5、10、15、20；目前後端限制 1 到 20 |

範例：

```json
{
  "type": "reading",
  "question_count": 5
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "attempt_id": 12,
    "type": "reading",
    "questions": [
      {
        "question_id": 1,
        "passage_id": 1,
        "question_text": "What is the purpose of the email?",
        "image_path": null,
        "image_url": null,
        "passage": {
          "id": 1,
          "title": "Email About Payment",
          "content": "Dear Mr. Chen, please find the attached invoice for your recent order.",
          "image_path": "backend/data/practice/images/email-payment.png",
          "image_url": "/api/v1/practice/assets/image?type=passage&id=1&expires=1782900000&token=xxxxxxxx"
        },
        "options": [
          {
            "id": 1,
            "option_text": "To request payment",
            "sort_order": 1
          }
        ]
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

補充：

- `attempt_id` 正常情況會是正整數。
- 如果沒有可抽題的題目，會回 `attempt_id: null`，`msg` 為 `no_practice_questions`。
- `questions[].image_path` 是題目附圖路徑或 URL；`questions[].passage.image_path` 是 reading 題組文章或段落附圖路徑或 URL。
- `questions[].image_url` 與 `questions[].passage.image_url` 是前端可直接放進 `<img src>` 的限時圖片 URL；若原始 `image_path` 為空則為 `null`。
- 建立 attempt 的回傳不包含解析 `explanation`，避免作答前外洩解析內容。

### GET `/api/v1/practice/attempt`

功能：取得指定刷題 attempt，可用於恢復未完成練習。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `attempt_id` | int | 是 | 刷題 attempt ID |

範例：

```http
GET /api/v1/practice/attempt?attempt_id=12
```

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "attempt": {
      "id": 12,
      "user_id": 1,
      "type": "reading",
      "requested_question_count": 5,
      "status": "in_progress",
      "started_at": "2026-06-23 22:00:00",
      "submitted_at": null,
      "correct_count": 0,
      "total_count": 5
    },
    "questions": [
      {
        "question_id": 1,
        "passage_id": 1,
        "question_text": "What is the purpose of the email?",
        "image_path": null,
        "image_url": null,
        "sort_order": 1,
        "explanation": "信件提到 attached invoice，因此是提供發票。",
        "passage": {
          "id": 1,
          "title": "Email About Payment",
          "content": "Dear Mr. Chen, please find the attached invoice for your recent order.",
          "image_path": "backend/data/practice/images/email-payment.png",
          "image_url": "/api/v1/practice/assets/image?type=passage&id=1&expires=1782900000&token=xxxxxxxx",
          "explanation": "商務 Email，核心資訊是 invoice 與 recent order。"
        },
        "options": [
          {
            "id": 1,
            "option_text": "To request payment",
            "sort_order": 1
          }
        ]
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ATTEMPT_ID` | `attempt_id` 不是正整數 |
| `ATTEMPT_NOT_FOUND` | attempt 不存在或不屬於目前使用者 |

### GET `/api/v1/practice/assets/image`

功能：讀取刷題題目或 reading 題組文章圖片。前端通常不需要自行組 URL，應直接使用 `POST /practice/attempts` 或 `GET /practice/attempt` 回傳的 `image_url`。

需要登入：否。此 API 使用限時 token 驗證。

Query Params：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `type` | string | 是 | `question` 或 `passage` |
| `id` | int | 是 | `practice_questions.id` 或 `practice_passages.id` |
| `expires` | int | 是 | URL 過期時間 Unix timestamp |
| `token` | string | 是 | 後端產生的 HMAC token |

範例：

```http
GET /api/v1/practice/assets/image?type=passage&id=1&expires=1782900000&token=xxxxxxxx
```

補充：

- 若 `image_path` 是 `http://` 或 `https://`，後端會回 302 redirect。
- 本機檔案只允許讀取 `backend/data` 或 `public` 底下的檔案。
- 支援副檔名：`jpg`, `jpeg`, `png`, `webp`, `gif`。

### POST `/api/v1/practice/submit`

功能：提交刷題答案、批改、建立或更新錯題紀錄。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `attempt_id` | int | 是 | 刷題 attempt ID |
| `answers` | array | 是 | 答案陣列 |
| `answers[].question_id` | int | 是 | 題目 ID |
| `answers[].option_id` | int | 否 | 選項 ID，未作答可省略或給 `null` |

範例：

```json
{
  "attempt_id": 12,
  "answers": [
    {
      "question_id": 1,
      "option_id": 1
    }
  ]
}
```

成功回傳：

```json
{
  "status": true,
  "msg": "submitted",
  "data": {
    "attempt_id": 12,
    "correct_count": 1,
    "total_count": 1,
    "results": [
      {
        "question_id": 1,
        "selected_option_id": 1,
        "correct_option_id": 1,
        "is_correct": true
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

可能錯誤：

| Code | 說明 |
|---|---|
| `INVALID_ATTEMPT_ID` | `attempt_id` 不是正整數 |
| `ATTEMPT_NOT_FOUND` | attempt 不存在、不屬於目前使用者，或不是 `in_progress` 狀態 |

### GET `/api/v1/practice/history`

功能：查詢刷題歷史。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `page` | int | 否 | 1 | 頁碼 |
| `per_page` | int | 否 | 20 | 每頁筆數 |
| `type` | string | 否 | 無 | 題型篩選 |

範例：

```http
GET /api/v1/practice/history?page=1&per_page=20&type=reading
```

## Wrong Questions API

### GET `/api/v1/wrong-questions`

功能：取得錯題本。

需要登入：是。

Query Params：

| 參數 | 型別 | 必填 | 說明 |
|---|---:|---:|---|
| `type` | string | 否 | 題型篩選，例如 `reading` 或 `filling` |

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "items": [
      {
        "user_id": 1,
        "question_type": "reading",
        "question_id": 1,
        "wrong_count": 2,
        "consecutive_correct_count": 0,
        "last_user_answer": "Wrong option",
        "correct_answer": "Correct option",
        "last_wrong_at": "2026-06-23 22:00:00",
        "last_practiced_at": "2026-06-23 22:00:00",
        "created_at": "2026-06-23 22:00:00",
        "updated_at": "2026-06-23 22:00:00",
        "question_text": "What is the purpose of the email?"
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### POST `/api/v1/wrong-questions/practice`

功能：從錯題本建立刷題 attempt。

需要登入：是。

Request JSON：

| 參數 | 型別 | 必填 | 預設 | 說明 |
|---|---:|---:|---:|---|
| `type` | string | 否 | `reading` | 題型 |
| `count` | int | 否 | 10 | 1 到 20 |

範例：

```json
{
  "type": "reading",
  "count": 10
}
```

成功回傳：格式同 `POST /practice/attempts`。

## Progress API

### GET `/api/v1/progress/summary`

功能：取得學習進度摘要。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "learning_days": 12,
    "last_7_days_study_time": [
      {
        "date": "2026-06-23",
        "spent_seconds": 1800
      }
    ],
    "answered_question_count": 80,
    "overall_accuracy": 76.25
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### GET `/api/v1/progress/question-stats`

功能：依題型統計刷題 attempt 數、答對題數、總題數與正確率。

需要登入：是。

成功回傳：

```json
{
  "status": true,
  "msg": "success",
  "data": {
    "items": [
      {
        "type": "reading",
        "attempt_count": 5,
        "correct_count": 32,
        "total_count": 40,
        "accuracy": 80
      }
    ]
  },
  "request_id": "20260623-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

## 呼叫順序建議

第一次使用：

1. `POST /api/v1/auth/register`
2. App 保存 `data.auth.access_token`
3. 後續 API 帶 `Authorization: Bearer <access_token>`
4. App 啟動時呼叫 `GET /api/v1/auth/status`

登入後首頁：

1. `GET /api/v1/auth/status`
2. `GET /api/v1/home/summary`
3. `GET /api/v1/vocabulary/current`
4. 若沒有 current 單字組，呼叫 `POST /api/v1/vocabulary/sets`

刷題流程：

1. `POST /api/v1/practice/attempts`
2. App 顯示題目與選項
3. 使用者作答
4. `POST /api/v1/practice/submit`
5. 後端批改並更新錯題本

聽力流程：

1. `GET /api/v1/listening/items` 或 `POST /api/v1/listening/attempts`
2. App 播放音檔、顯示圖片或題目
3. 使用者作答
4. `POST /api/v1/listening/submit`

## 安全注意事項

- App 端必須把 `access_token` 視為敏感資料保存。
- 後端只在登入或註冊成功時回傳明文 token；之後無法查回明文 token。
- 登出目前裝置使用 `POST /auth/logout`。
- 登出全部裝置使用 `POST /auth/logout-all`。
- 若 `config.json` 的 `can_register_by_self` 設為 `false`，註冊 API 會回 403。
- 寫入型 API 目前採 Bearer token 驗證；若未來改用 cookie/session，需重新評估 CSRF 設定。
