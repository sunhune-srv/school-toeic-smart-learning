# lib 導覽

## 目前檔案
- `main.dart`：TOEIC 智慧學習 App 的前端畫面框架，目前包含 App 入口、主題、首頁、各功能頁與共用元件。
- `services/api_client.dart`：共用 Web API client，支援 POST form、POST JSON 與 PHP session cookie 保存。
- `services/exam_service.dart`：測驗 API service，對應 `/api/get_exam` 與 `/api/check_exam_ans`。
- `services/auth_service.dart`：登入、註冊、登出 API service 骨架；實際 endpoint 需依後端完成後調整。

## 目前畫面
- 登入 / 註冊：前端假登入狀態，日後串接 PHP 登入、註冊與登出 API。
- 首頁：功能選擇型 Dashboard，讓使用者自行選擇學習模組。
- 今日任務：每日建議任務與完成狀態。
- 單字學習：單字卡、熟悉度與複習清單。
- 雙語閱讀：段落式英文/中文閱讀與重點單字。
- 聽力訓練：播放控制、速度切換、逐句字幕。
- 刷題練習：題型分類、題目卡與即時回饋。
- 錯題本：弱點分類與重練入口。
- 學習進度：任務完成率、目標進度與弱點統計。
- AI 學習建議：以假資料呈現弱點分析與學習建議。
- 設定：目標分數、每日時間與後續 API 串接提示。

## 後續拆分建議
- `app/`：App、路由、Shell。
- `theme/`：色彩、字級、元件風格。
- `features/`：依功能拆分畫面。
- `shared/`：共用 widget、假資料、API client。
- `services/`：PHP API 串接層。

## Auth 相關檔案（2026-06-24）
- `models/auth_models.dart`：解析新版 AuthUser、AuthTokens、AuthSession。
- `services/api_client.dart`：提供 GET、POST JSON、Bearer token header 與既有 cookie 保留支援。
- `services/auth_service.dart`：串接 `/auth/register`、`/auth/login`、`/auth/status`、`/auth/logout`、`/auth/logout-all`、`/user/me`。
- `repositories/auth_repository.dart`：統一處理新版 `status/msg/code/data` 回應格式與 AuthException。
- `providers/auth_provider.dart`：管理初始化、登入、註冊、登出與登入狀態恢復。
- `services/token_storage.dart`：只保存 access token、access_expires_at、session_id，並清除舊 refresh token 欄位。
