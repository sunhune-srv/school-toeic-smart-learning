# 專案導覽

## 根目錄
- `AGENTS.md`：AI 協作規則與專案操作限制。
- `_DIR_MAP.md`：根目錄導覽，供 AI 與開發者快速理解專案。
- `pubspec.yaml`：Flutter 專案設定與套件依賴。
- `lib/`：Flutter App 主要原始碼。
- `test/`：Flutter 測試。
- `android/`、`ios/`、`web/`、`windows/`、`macos/`、`linux/`：各平台建置設定。

## 目前架構
- 目前先使用單一 `lib/main.dart` 建立完整前端畫面框架。
- 後續畫面穩定後，可依功能拆分為 `lib/features/`、`lib/shared/`、`lib/theme/`、`lib/app/`。
- 後端暫不串接，資料來源先使用前端假資料；PHP API 完成後再新增 service/repository 層。

## 開發注意事項
- 修改前請先讀取本檔與 `lib/_DIR_MAP.md`。
- 若新增資料夾或拆分功能，請同步更新本導覽。

## Auth 重構紀錄（2026-06-24）
- Flutter Auth 已改用新版 App Token API，Base URL 為 `https://app-toeic.nkust.sunhune.org/api/v1`。
- 登入、註冊、狀態檢查、登出與使用者資料由 `lib/services/auth_service.dart`、`lib/repositories/auth_repository.dart`、`lib/providers/auth_provider.dart` 管理。
- 新版 Auth 不使用 refresh token，也不依賴 PHP session cookie；本機只保存 access token、expires_at 與 session_id。
- Practice 刷題功能未納入本次 Auth 重構範圍。
