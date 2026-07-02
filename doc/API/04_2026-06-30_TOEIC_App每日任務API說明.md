# TOEIC App 每日任務 API 說明

本文說明「今日任務 / 每日任務」功能的 API 規格與資料表設計。此功能用來依照使用者近期學習狀況產生每日任務、追蹤今日完成量，並自動調整使用者的預設任務難度。

目前已建立 SQL migration：

```txt
backend/database/migrations/V202606300100__create_daily_task_tables.sql
```

目前 API 實作檔案：

```txt
backend/api/toeic_daily_task_api.php
```

正式使用前需先套用上述 migration，否則 daily-task API 會因資料表不存在而無法正常運作。

## 功能目標

每日任務功能需要完成以下目標：

- 新帳號預設使用 `standard` 任務。
- 每天為每位使用者產生一份固定任務快照。
- 今日任務目標不應因規則表後續變更而回頭改變。
- 練習完成後自動累計今日任務進度。
- 依照近期正確率與完成狀況調整任務內容。
- 使用完成事件表避免同一次 attempt 或同一篇文章重複計入。

## 權限

所有每日任務 API 都需要登入。

Header：

```http
Authorization: Bearer <access_token>
Content-Type: application/json
```

登入失敗時沿用既有 Auth 錯誤：

```json
{
    "status": false,
    "msg": "Invalid or expired token",
    "code": "AUTH_INVALID",
    "request_id": "..."
}
```

## 任務難度

目前規劃四種難度：

| level_key | 中文名稱 | 預估時間 | 任務內容 |
|---|---|---:|---|
| `simple` | 簡單任務 | 5-10 分鐘 | 單字 15 個，其中複習 6 個；Part 5 5 題 |
| `standard` | 標準任務 | 15-25 分鐘 | 單字 15 個，其中複習 6 個；Part 5 5 題；雙語短閱讀 1 篇 |
| `advanced` | 進階任務 | 30-45 分鐘 | 單字 20 個，其中複習 8 個；Part 5 10 題；雙語短閱讀 1 篇；聽力 1 段；錯題 3-5 題 |
| `challenge` | 挑戰任務 | 45-90 分鐘 | 單字 20 個，其中複習 8 個；Part 5 15 題；雙語短閱讀 4 篇；聽力 3 段；錯題 3-5 題 |

SQL seed 內 `daily_task_level_rules.title` 使用英文 `Simple / Standard / Advanced / Challenge`，避免 migration 在不同部署環境因終端或 DB 連線字元集出現中文亂碼。前端或 API 可以依 `level_key` 顯示中文名稱。

## 資料表

### `daily_task_level_rules`

任務難度規則表。保存每個難度的目標數量。

重要欄位：

| 欄位 | 說明 |
|---|---|
| `level_key` | 難度代碼：`simple`, `standard`, `advanced`, `challenge` |
| `sort_order` | 難度排序，數字越大越難 |
| `target_vocabulary_total` | 今日單字總數 |
| `target_vocabulary_review` | 今日複習單字數 |
| `target_practice_filling` | Part 5 / filling 題數 |
| `target_practice_reading` | practice reading 題數 |
| `target_reading_articles` | 雙語閱讀篇數 |
| `target_listening_items` | 聽力段數 |
| `target_wrong_questions_min` | 錯題複習最少題數 |
| `target_wrong_questions_max` | 錯題複習最多題數 |

### `daily_task_user_profiles`

每位使用者的每日任務偏好與預設難度。

重要欄位：

| 欄位 | 說明 |
|---|---|
| `user_id` | 使用者 ID |
| `default_level` | 使用者目前預設任務難度，初始值為 `standard` |
| `auto_adjust_enabled` | 是否允許系統自動升降難度 |
| `last_adjusted_on` | 上次自動調整日期 |

### `daily_task_plans`

每天產生一筆任務快照。這張表保存「今天指派給使用者的任務目標」。

重要欄位：

| 欄位 | 說明 |
|---|---|
| `user_id` | 使用者 ID |
| `task_date` | 任務日期 |
| `base_level` | 使用者當時的預設難度 |
| `assigned_level` | 今日實際任務難度 |
| `listening_level` | 今日聽力任務難度，可因聽力完成率低而降低 |
| `target_*` | 今日目標快照 |
| `adjustment_reasons` | 今日調整原因，建議用 JSON 字串 |
| `status` | `active`, `completed`, `expired` 等 |
| `completed_at` | 今日任務完成時間 |

唯一鍵：

```txt
user_id + task_date
```

同一個使用者同一天只能有一份每日任務。

### `daily_task_progress`

每日完成量統計表。這張表保存今日任務目前完成狀況。

重要欄位：

| 欄位 | 說明 |
|---|---|
| `vocabulary_completed_count` | 今日已完成單字數 |
| `vocabulary_review_completed_count` | 今日已完成複習單字數 |
| `vocabulary_correct_count` | 今日單字答對數 |
| `vocabulary_answered_count` | 今日單字作答數 |
| `practice_filling_completed_count` | 今日 Part 5 / filling 完成題數 |
| `practice_reading_completed_count` | 今日 reading practice 完成題數 |
| `reading_completed_count` | 今日雙語閱讀完成篇數 |
| `listening_completed_count` | 今日聽力完成段數 |
| `wrong_review_completed_count` | 今日錯題複習完成題數 |
| `achieved_level` | 依目前完成量推算達到的任務難度 |
| `progress_percent` | 今日任務完成百分比 |

### `daily_task_activity_events`

完成事件表，用來避免重複計入。

例如：

- 同一個 `vocabulary_attempt_id` 重送 submit，不應重複增加單字完成數。
- 同一個 `reading_article_id` 已完成，不應因重送 progress 重複增加閱讀篇數。
- 同一個 `practice_attempt_id` submit 重送，不應重複增加題數。

唯一鍵：

```txt
user_id + task_date + source_type + source_ref
```

建議 `source_type`：

| source_type | source_ref | 說明 |
|---|---|---|
| `vocabulary_attempt` | vocabulary attempt id | 單字練習提交 |
| `practice_attempt` | practice attempt id | 一般刷題提交 |
| `wrong_review_attempt` | practice attempt id | 錯題複習提交 |
| `listening_attempt` | listening attempt id | 聽力練習提交 |
| `reading_article` | article id | 雙語閱讀完成 |

## API 一覽

建議新增 routes：

```txt
GET  /api/v1/daily-task/today
GET  /api/v1/daily-task/history
GET  /api/v1/daily-task/rules
POST /api/v1/daily-task/preference
POST /api/v1/daily-task/recalculate
```

建議實作檔案：

```txt
backend/api/toeic_daily_task_api.php
```

每日任務 API 已獨立在 `backend/api/toeic_daily_task_api.php`，既有 submit API 只負責在完成後呼叫每日任務事件記錄。

## GET /api/v1/daily-task/today

取得今日任務。若今天尚未產生任務，API 應自動建立今日任務快照與 progress row。

Request：

```http
GET /api/v1/daily-task/today
Authorization: Bearer <access_token>
```

成功回應範例：

```json
{
    "status": true,
    "msg": "success",
    "data": {
        "task_date": "2026-06-30",
        "base_level": "standard",
        "assigned_level": "standard",
        "assigned_level_label": "標準任務",
        "listening_level": null,
        "estimated_minutes": {
            "min": 15,
            "max": 25
        },
        "targets": {
            "vocabulary_total": 15,
            "vocabulary_review": 6,
            "practice_filling": 5,
            "practice_reading": 0,
            "reading_articles": 1,
            "listening_items": 0,
            "wrong_questions_min": 0,
            "wrong_questions_max": 0
        },
        "progress": {
            "vocabulary_completed_count": 10,
            "vocabulary_review_completed_count": 4,
            "vocabulary_correct_count": 8,
            "vocabulary_answered_count": 10,
            "practice_filling_completed_count": 5,
            "practice_reading_completed_count": 0,
            "reading_completed_count": 0,
            "listening_completed_count": 0,
            "wrong_review_completed_count": 0,
            "achieved_level": "simple",
            "progress_percent": 72.50
        },
        "adjustment_reasons": [
            {
                "code": "VOCABULARY_ACCURACY_LOW",
                "message": "Recent vocabulary accuracy is below 70%; review ratio was increased."
            }
        ],
        "completed": false
    },
    "request_id": "..."
}
```

建立今日任務時的建議流程：

1. 確認 `daily_task_user_profiles` 是否存在，不存在就建立 `standard`。
2. 查詢今天 `daily_task_plans` 是否存在。
3. 不存在時依 `default_level` 讀取 `daily_task_level_rules`。
4. 套用調整規則。
5. 寫入 `daily_task_plans`。
6. 寫入 `daily_task_progress` 初始資料。
7. 回傳 plan + progress。

## GET /api/v1/daily-task/history

取得每日任務歷史。

Query：

| 參數 | 必填 | 預設 | 說明 |
|---|---:|---|---|
| `from` | 否 | 最近 30 天 | 起始日期，格式 `YYYY-MM-DD` |
| `to` | 否 | 今天 | 結束日期，格式 `YYYY-MM-DD` |
| `page` | 否 | `1` | 頁碼 |
| `per_page` | 否 | `30` | 每頁筆數 |

Request：

```http
GET /api/v1/daily-task/history?from=2026-06-01&to=2026-06-30
Authorization: Bearer <access_token>
```

成功回應範例：

```json
{
    "status": true,
    "msg": "success",
    "data": {
        "page": 1,
        "per_page": 30,
        "items": [
            {
                "task_date": "2026-06-30",
                "assigned_level": "standard",
                "achieved_level": "simple",
                "progress_percent": 72.50,
                "completed": false,
                "completed_at": null
            }
        ]
    },
    "request_id": "..."
}
```

## GET /api/v1/daily-task/rules

取得目前啟用的每日任務規則。

Request：

```http
GET /api/v1/daily-task/rules
Authorization: Bearer <access_token>
```

成功回應範例：

```json
{
    "status": true,
    "msg": "success",
    "data": {
        "items": [
            {
                "level_key": "simple",
                "label": "簡單任務",
                "sort_order": 1,
                "estimated_minutes_min": 5,
                "estimated_minutes_max": 10,
                "targets": {
                    "vocabulary_total": 15,
                    "vocabulary_review": 6,
                    "practice_filling": 5,
                    "practice_reading": 0,
                    "reading_articles": 0,
                    "listening_items": 0,
                    "wrong_questions_min": 0,
                    "wrong_questions_max": 0
                }
            }
        ]
    },
    "request_id": "..."
}
```

## POST /api/v1/daily-task/preference

修改使用者每日任務偏好。

Request：

```json
{
    "default_level": "advanced",
    "auto_adjust_enabled": true
}
```

欄位：

| 欄位 | 必填 | 說明 |
|---|---:|---|
| `default_level` | 否 | `simple`, `standard`, `advanced`, `challenge` |
| `auto_adjust_enabled` | 否 | 是否允許系統自動升降難度 |

成功回應範例：

```json
{
    "status": true,
    "msg": "preference_updated",
    "data": {
        "default_level": "advanced",
        "auto_adjust_enabled": true
    },
    "request_id": "..."
}
```

注意：

- 修改 preference 不應直接改寫今天已產生的 `daily_task_plans`。
- 若需要今天立即套用新難度，應另外呼叫 `POST /api/v1/daily-task/recalculate`，或提供明確的 `force_today=true` 設計。

## POST /api/v1/daily-task/recalculate

重新聚合今日或指定日期的任務進度。此 API 主要用於 debug、資料修復、或 submit 計數邏輯更新後重算。

Request：

```json
{
    "task_date": "2026-06-30"
}
```

欄位：

| 欄位 | 必填 | 說明 |
|---|---:|---|
| `task_date` | 否 | 要重算的日期，預設今天 |

成功回應範例：

```json
{
    "status": true,
    "msg": "recalculated",
    "data": {
        "task_date": "2026-06-30",
        "progress_percent": 100.00,
        "achieved_level": "standard",
        "completed": true
    },
    "request_id": "..."
}
```

## 完成事件計數規則

每日任務進度不建議只靠查詢既有 attempt 表即時計算，因為 submit API 可能重送，而且閱讀進度可能多次上報。建議在既有完成點加入事件紀錄。

### 單字提交

位置：

```txt
backend/api/toeic_app_api.php
function vocabulary_attempt_submit()
```

完成時寫入：

| 欄位 | 值 |
|---|---|
| `activity_type` | `vocabulary` |
| `source_type` | `vocabulary_attempt` |
| `source_ref` | `attempt_id` |
| `completed_count` | `total_count` |
| `correct_count` | `correct_count` |
| `total_count` | `total_count` |

`review_count` 建議依該 attempt 中已見過的單字數推算。若短期內不做細分，可先填 `0`，但會影響複習比例任務判斷。

### 閱讀完成

位置：

```txt
backend/api/toeic_app_api.php
function reading_progress_save()
```

只有當 `completed = true` 時才寫入事件。

| 欄位 | 值 |
|---|---|
| `activity_type` | `reading` |
| `source_type` | `reading_article` |
| `source_ref` | `article_id` |
| `completed_count` | `1` |

### 聽力提交

位置：

```txt
backend/api/toeic_app_api.php
function listening_attempt_submit()
```

完成時寫入：

| 欄位 | 值 |
|---|---|
| `activity_type` | `listening` |
| `source_type` | `listening_attempt` |
| `source_ref` | `attempt_id` |
| `completed_count` | attempt 內不同 listening item 數量 |
| `correct_count` | `correct_count` |
| `total_count` | `total_count` |

前端正式聽力出題流程應使用 `POST /api/v1/listening/attempts` 的回傳題組；該 API 會回傳同一個 attempt 實際抽到的 `items`、`questions`、`options`，以及可播放音檔與顯示圖片的 `audio_url` / `image_url`。若頁面重新整理，可用 `GET /api/v1/listening/attempt?attempt_id=...` 恢復同一個 attempt 的題組。

### Practice 提交

位置：

```txt
backend/api/toeic_app_api.php
function practice_attempt_submit()
```

依 `practice_attempts.type` 判斷：

| type | activity_type |
|---|---|
| `filling` | `practice_filling` |
| `reading` | `practice_reading` |

若 `practice_attempts.source_type = wrong_review`，則另外計入 `wrong_review`。

| 欄位 | 值 |
|---|---|
| `source_type` | `practice_attempt` 或 `wrong_review_attempt` |
| `source_ref` | `attempt_id` |
| `completed_count` | `total_count` |
| `correct_count` | `correct_count` |
| `total_count` | `total_count` |

## 自動調整規則

### 單字正確率低於 70%

判斷範圍建議：最近 7 天已提交單字練習。

SQL 來源：

```txt
vocabulary_attempts
```

條件：

```txt
SUM(correct_count) / SUM(total_count) < 0.7
```

調整：

```txt
target_vocabulary_review = CEIL(target_vocabulary_total * 0.5)
```

一般狀態複習比例為 40%，低於 70% 時調整為 50%。

### Part 5 正確率低於 70%

判斷範圍建議：最近 7 天已提交 `practice_attempts.type = 'filling'`。

條件：

```txt
SUM(correct_count) / SUM(total_count) < 0.7
```

調整：

```txt
target_practice_filling = target_practice_filling + 2
```

### 聽力完成率低

判斷範圍建議：最近 7 天每日任務中有聽力目標的日期。

條件建議：

```txt
SUM(listening_completed_count) / SUM(target_listening_items) < 0.6
```

調整：

```txt
listening_level = lower_level(assigned_level)
```

注意：目前既有 `listening_items_get()` 只有依 `part` 抽題，尚未依 `difficulty` 或 `listening_level` 過濾。若要讓聽力任務難度降低真的生效，需要後續修改 listening item 選題 API。

### 連續 3 天未達標準

若使用者目前預設難度高於 `standard`，且連續 3 天連 `standard` 目標都未達成，則降低預設難度一級，最低降到 `standard`。

規則：

```txt
advanced -> standard
challenge -> advanced
```

但如果 3 天內任一天達到 `standard` 或以上，則不降級。

### 連續 2 天完成目前難度

若使用者連續 2 天完成目前預設難度，則提升預設難度一級。

規則：

```txt
simple -> standard
standard -> advanced
advanced -> challenge
challenge -> challenge
```

若 `auto_adjust_enabled = false`，不應自動升降。

## 達成難度計算

`achieved_level` 應代表使用者今天目前完成量對應到哪個任務難度。

建議計算方式：

1. 讀取所有 active `daily_task_level_rules`。
2. 由高到低檢查使用者今日完成量是否達成該 level 的目標。
3. 第一個符合的 level 就是 `achieved_level`。
4. 如果沒有達成任何 level，回 `none`。

錯題複習目標可用區間判斷：

```txt
wrong_review_completed_count >= target_wrong_questions_min
```

若 `target_wrong_questions_min = 0`，代表該難度不要求錯題複習。

## Progress 百分比計算

`progress_percent` 建議以今日 `daily_task_plans` 的目標為準。

可採用簡單平均：

```txt
progress_percent =
    average(
        min(vocabulary_completed_count / target_vocabulary_total, 1),
        min(practice_filling_completed_count / target_practice_filling, 1),
        min(reading_completed_count / target_reading_articles, 1),
        min(listening_completed_count / target_listening_items, 1),
        min(wrong_review_completed_count / target_wrong_questions_min, 1)
    ) * 100
```

目標為 0 的項目不納入平均。

## 常見錯誤碼

| HTTP | code | 說明 |
|---:|---|---|
| 401 | `AUTH_REQUIRED` | 未登入 |
| 401 | `AUTH_INVALID` | token 無效或過期 |
| 400 | `INVALID_TASK_DATE` | 日期格式錯誤 |
| 400 | `INVALID_DAILY_TASK_LEVEL` | 任務難度不存在或未啟用 |
| 404 | `DAILY_TASK_NOT_FOUND` | 指定日期的每日任務不存在 |
| 409 | `DAILY_TASK_ALREADY_EXISTS` | 嘗試重複建立同日任務 |
| 500 | `DAILY_TASK_CREATE_FAILED` | 建立今日任務失敗 |
| 500 | `DAILY_TASK_PROGRESS_FAILED` | 更新或重算進度失敗 |

## 後續實作順序建議

目前已完成：

- `toeic_daily_task_api.php`
- `GET /v1/daily-task/rules`
- `GET /v1/daily-task/today`
- `GET /v1/daily-task/history`
- `POST /v1/daily-task/preference`
- `POST /v1/daily-task/recalculate`
- 在單字、閱讀、聽力、practice submit 成功後記錄每日任務事件
- `wrong_questions_practice()` 建立的 attempt 會標記 `source_type = 'wrong_review'`

後續仍建議補強：

1. 修改 listening 選題支援難度篩選，讓 `listening_level` 實際影響抽題。
2. 更精準區分單字 attempt 內的新單字與複習單字。
3. 若要允許使用者修改今天已產生的任務，另外設計 `force_today` 或重新產生今日任務的管理流程。
