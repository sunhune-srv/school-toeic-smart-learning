# Backend Database Migrations

此目錄用於管理本專案的資料庫 schema migration 與 seed SQL。

## 目錄用途

```text
backend/database/
├─ migrations/
└─ seeds/
   ├─ required/
   ├─ dev/
   └─ test/
```

| 目錄 | 用途 | 正式環境 |
|---|---|---|
| `migrations/` | 資料庫結構版本，例如 table、column、index、constraint、view | 可以使用 |
| `seeds/required/` | 系統必要初始資料，例如角色、權限、狀態碼 | 可以使用 |
| `seeds/dev/` | 本機開發假資料 | 不可使用 |
| `seeds/test/` | 自動測試或測試機資料 | 不可使用 |

## 建立 Migration

```bash
php backend/console/migrate.php create create_users_table
```

會產生：

```text
backend/database/migrations/VYYYYMMDDHHMM__create_users_table.sql
```

## 查看狀態

```bash
php backend/console/migrate.php status
```

狀態說明：

| 狀態 | 說明 |
|---|---|
| `pending` | 尚未執行 |
| `applied` | 已執行，checksum 相符 |
| `changed` | 已執行，但檔案 checksum 已改變，需停止檢查 |

## 執行 Migration

開發環境可依需要執行：

```bash
php backend/console/migrate.php migrate
```

正式或重要資料庫建議使用：

```bash
php backend/console/migrate.php migrate --backup --write-lock
```

流程重點：

1. 取得 migration lock，避免多人或多程序同時執行。
2. 非初次 migration 可啟用 application write lock。
3. write lock 期間 `POST` / `PUT` / `PATCH` / `DELETE` 會回 `503`。
4. 非初次 migration 可先建立完整 DB backup。
5. backup 成功後才會套用 pending migration。
6. migration 成功後解除 write lock。
7. migration 失敗時保留 write lock，需人工確認 DB 狀態後執行 `unlock`。

## 手動鎖定與解鎖

```bash
php backend/console/migrate.php lock database_migration
php backend/console/migrate.php unlock
```

`unlock` 應只在確認資料庫狀態正確後執行。

## Baseline

既有資料庫已經手動建表，且確認結構等同於某個 migration 版本時，可使用：

```bash
php backend/console/migrate.php baseline V202606061030
```

此動作只會標記 migration 已套用，不會執行 SQL。使用前必須人工確認實際 schema 一致。

## Repair

```bash
php backend/console/migrate.php repair V202606061030
```

`repair` 只會移除失敗的 attempt 紀錄，不會還原資料表、不會修改 schema。

## 安全限制

- Migration CLI 只允許 PHP CLI 執行，不可由瀏覽器執行。
- 已執行 migration 不可修改；checksum 不一致時會阻擋後續執行。
- 第一版不支援 `DELIMITER`、Stored Procedure、Trigger、Function、複雜 PostgreSQL dollar quote。
- 備份檔預設放在 `backend/database/DB_backup/`，此路徑已被 `.gitignore` 忽略。
- `backend/` 已由 `.htaccess` 阻擋 Web 存取。

## Migration SQL 範例

```sql
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_users_email (email)
);
```
