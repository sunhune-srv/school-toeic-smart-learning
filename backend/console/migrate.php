<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Forbidden\n";
    exit(1);
}

require_once dirname(__DIR__) . '/core/base_init.php';

final class MigrationCli
{
    private string $root;
    private array $config;
    private array $migrationConfig;
    private string $driver;
    private string $runId;
    private ?\ShTools\sql $db = null;
    private bool $writeLockOwned = false;
    private bool $migrationLockOwned = false;

    public function __construct()
    {
        $this->root = \ApiBootstrap\root_path();
        $this->config = \ApiBootstrap\config();
        $this->migrationConfig = is_array($this->config['migration'] ?? null) ? $this->config['migration'] : [];
        $this->driver = strtolower((string)($this->config['sql']['driver'] ?? 'mysql'));
        if (in_array($this->driver, ['postgres', 'postgresql'], true)) {
            $this->driver = 'pgsql';
        }
        $this->runId = 'mig_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
    }

    public function run(array $argv): int
    {
        $command = $argv[1] ?? 'help';
        $args = array_slice($argv, 2);
        try {
            return match ($command) {
                'help' => $this->help(),
                'status' => $this->status(),
                'create' => $this->create($args),
                'migrate' => $this->migrate($args),
                'backup' => $this->backupCommand(),
                'baseline' => $this->baseline($args),
                'repair' => $this->repair($args),
                'lock' => $this->lockCommand($args),
                'unlock' => $this->unlockCommand(),
                default => $this->unknown($command),
            };
        } catch (\Throwable $e) {
            $this->log('migration_failed', [
                'level' => 'error',
                'command' => $command,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
            return 1;
        } finally {
            $this->releaseMigrationLock();
        }
    }

    private function help(): int
    {
        echo <<<TXT
Database Migration CLI

Usage:
  php backend/console/migrate.php status
  php backend/console/migrate.php create create_users_table
  php backend/console/migrate.php migrate [--backup] [--no-backup] [--write-lock] [--no-write-lock]
  php backend/console/migrate.php backup
  php backend/console/migrate.php baseline VERSION
  php backend/console/migrate.php repair VERSION
  php backend/console/migrate.php lock [reason]
  php backend/console/migrate.php unlock

Notes:
  - Runs under PHP CLI only.
  - Production migrate requires a database backup and rejects --no-backup.
  - Non-init migrate can enable write lock before applying SQL.
  - Failed migrate keeps application write lock for manual verification.
  - v1 does not support DELIMITER, stored procedures, triggers, functions, or PostgreSQL dollar quote blocks.

TXT;
        return 0;
    }

    private function unknown(string $command): int
    {
        fwrite(STDERR, "Unknown command: {$command}\n");
        $this->help();
        return 1;
    }

    private function status(): int
    {
        $this->ensureSchemaTables();
        $applied = $this->appliedMigrations();
        $files = $this->migrationFiles();
        echo "Migration status\n";
        echo str_repeat('-', 88) . "\n";
        printf("%-18s %-12s %-56s\n", 'Version', 'State', 'File');
        echo str_repeat('-', 88) . "\n";
        foreach ($files as $file) {
            $version = $file['version'];
            $state = isset($applied[$version]) ? 'applied' : 'pending';
            if ($state === 'applied' && !hash_equals($applied[$version]['checksum'], $file['checksum'])) {
                $state = 'changed';
            }
            printf("%-18s %-12s %-56s\n", $version, $state, $file['filename']);
        }
        return 0;
    }

    private function create(array $args): int
    {
        $description = $args[0] ?? '';
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $description)) {
            throw new \InvalidArgumentException('Description must match /^[a-z][a-z0-9_]*$/.');
        }
        $dir = $this->migrationsDir();
        $this->ensureDir($dir);
        $path = $dir . '/V' . date('YmdHi') . '__' . $description . '.sql';
        if (is_file($path)) {
            throw new \RuntimeException('Migration already exists: ' . $path);
        }
        $template = "-- " . basename($path) . "\n-- Regular SQL statements separated by semicolon.\n\n";
        if (@file_put_contents($path, $template, LOCK_EX) === false) {
            throw new \RuntimeException('Failed to create migration: ' . $path);
        }
        echo "Created: {$path}\n";
        return 0;
    }

    private function migrate(array $args): int
    {
        $appEnv = strtolower((string)($this->config['app_env'] ?? 'development'));
        $isProduction = $appEnv === 'production';
        if ($isProduction && in_array('--no-backup', $args, true)) {
            throw new \RuntimeException('Production migrations require a database backup; --no-backup is not allowed.');
        }
        $backupRequired = $this->optionEnabled($args, 'backup', (bool)($this->migrationConfig['backup']['enabled'] ?? ($appEnv === 'production')));
        if ($isProduction) {
            $backupRequired = true;
        }
        $writeLockRequired = $this->optionEnabled($args, 'write-lock', (bool)($this->migrationConfig['write_lock']['enabled'] ?? ($appEnv === 'production')));

        $this->acquireMigrationLock();
        $schemaReady = $this->schemaMigrationsTableExists();
        $pending = $schemaReady ? $this->pendingMigrations() : $this->migrationFiles();
        if (empty($pending)) {
            echo "No pending migrations.\n";
            return 0;
        }

        $isInit = !$schemaReady || count($this->appliedMigrations()) === 0;

        if (!$isInit && $writeLockRequired) {
            $this->enableWriteLock('database_migration');
        }
        if ($backupRequired) {
            $backup = $this->createBackup('before_' . $pending[0]['version']);
            echo "Backup created: {$backup['path']}\n";
        }

        $this->ensureSchemaTables();

        foreach ($pending as $file) {
            $this->applyMigration($file);
        }

        if ($this->writeLockOwned) {
            $this->disableWriteLock(false);
        }
        echo "Migration completed.\n";
        return 0;
    }

    private function backupCommand(): int
    {
        $backup = $this->createBackup('manual');
        echo "Backup created: {$backup['path']}\n";
        echo "Checksum: {$backup['checksum']}\n";
        return 0;
    }

    private function baseline(array $args): int
    {
        $target = $args[0] ?? '';
        if ($target === '') {
            throw new \InvalidArgumentException('Baseline version is required.');
        }
        $this->ensureSchemaTables();
        $count = 0;
        foreach ($this->migrationFiles() as $file) {
            if (strcmp($file['version'], $target) <= 0) {
                $this->markApplied($file, 0, true);
                $count++;
            }
        }
        echo "Baseline marked {$count} migrations through {$target}.\n";
        return 0;
    }

    private function repair(array $args): int
    {
        $version = $args[0] ?? '';
        if ($version === '') {
            throw new \InvalidArgumentException('Repair version is required.');
        }
        $this->ensureSchemaTables();
        $successCondition = $this->driver === 'pgsql' ? 'success = FALSE' : 'success = 0';
        $this->execute('DELETE FROM schema_migration_attempts WHERE version = ? AND ' . $successCondition, [$version], 's');
        echo "Removed failed attempts for {$version}. Actual schema was not changed.\n";
        return 0;
    }

    private function lockCommand(array $args): int
    {
        $this->enableWriteLock($args[0] ?? 'manual');
        echo "Application write lock enabled.\n";
        return 0;
    }

    private function unlockCommand(): int
    {
        $this->disableWriteLock(true);
        echo "Application write lock disabled.\n";
        return 0;
    }

    private function applyMigration(array $file): void
    {
        echo "Applying {$file['filename']}...\n";
        $start = microtime(true);
        $statements = $this->splitSqlFile($file['path']);
        if (empty($statements)) {
            throw new \RuntimeException('Migration has no SQL statements: ' . $file['filename']);
        }
        $transactionStarted = false;
        try {
            $this->execute('START TRANSACTION');
            $transactionStarted = true;

            foreach ($statements as $sql) {
                $this->execute($sql);
            }
            $executionMs = (int)round((microtime(true) - $start) * 1000);
            $this->markApplied($file, $executionMs, false);
            $this->recordAttemptSafely($file, $executionMs, true, null);
            $this->execute('COMMIT');
            $transactionStarted = false;
            $this->log('migration_applied', [
                'version' => $file['version'],
                'filename' => $file['filename'],
                'checksum' => $file['checksum'],
                'execution_ms' => $executionMs,
            ]);
        } catch (\Throwable $e) {
            $executionMs = (int)round((microtime(true) - $start) * 1000);
            if ($transactionStarted) {
                try {
                    $this->execute('ROLLBACK');
                } catch (\Throwable $rollbackError) {
                    fwrite(STDERR, 'WARNING: failed to rollback migration transaction: ' . $rollbackError->getMessage() . PHP_EOL);
                }
            }
            $this->recordAttemptSafely($file, $executionMs, false, $e->getMessage());
            throw $e;
        }
    }

    private function createBackup(string $label): array
    {
        $backupCfg = is_array($this->migrationConfig['backup'] ?? null) ? $this->migrationConfig['backup'] : [];
        $dir = $this->root . trim((string)($backupCfg['dir'] ?? 'backend/backups/db'), '/');
        $this->ensureDir($dir);
        $sqlCfg = $this->sqlConfig();
        $safeLabel = preg_replace('/[^A-Za-z0-9_.-]/', '_', $label) ?: 'backup';
        $base = $dir . '/db_' . date('Ymd_His') . '_' . $safeLabel;
        if ($this->driver === 'pgsql') {
            $path = $base . '.dump';
            $cmd = [(string)($backupCfg['pg_dump_path'] ?? 'pg_dump'), '-Fc', '-h', (string)$sqlCfg['ip'], '-p', (string)$sqlCfg['port'], '-U', (string)$sqlCfg['account'], '-f', $path, (string)$sqlCfg['db_name']];
            $env = ['PGPASSWORD' => (string)$sqlCfg['password']];
        } else {
            $path = $base . '.sql';
            $cmd = [(string)($backupCfg['mysqldump_path'] ?? 'mysqldump'), '--single-transaction', '--routines', '--triggers', '--events', '-h', (string)$sqlCfg['ip'], '-P', (string)$sqlCfg['port'], '-u', (string)$sqlCfg['account'], '--result-file=' . $path, (string)$sqlCfg['db_name']];
            $env = ['MYSQL_PWD' => (string)$sqlCfg['password']];
        }
        $this->runProcess($cmd, $env);
        if (!is_file($path) || filesize($path) <= 0) {
            throw new \RuntimeException('Backup file was not created or is empty.');
        }
        $checksum = 'sha256:' . hash_file('sha256', $path);
        $this->log('database_backup_created', ['path' => $path, 'checksum' => $checksum, 'size_bytes' => filesize($path)]);
        return ['path' => $path, 'checksum' => $checksum];
    }

    private function runProcess(array $cmd, array $env): void
    {
        $command = implode(' ', array_map('escapeshellarg', $cmd));
        $processEnv = array_merge($_ENV, $env);
        $pathEnv = getenv('PATH');
        if ($pathEnv !== false && !isset($processEnv['PATH'])) {
            $processEnv['PATH'] = $pathEnv;
        }
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->root, $processEnv);
        if (!is_resource($process)) {
            throw new \RuntimeException('Failed to start backup process.');
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new \RuntimeException('Backup process failed: ' . trim($stderr ?: $stdout));
        }
    }

    private function enableWriteLock(string $reason): void
    {
        $dir = $this->root . 'backend/runtime';
        $this->ensureDir($dir);
        $path = $dir . '/app_write.lock';
        $data = ['enabled' => true, 'reason' => $reason, 'created_at' => date('c'), 'run_id' => $this->runId, 'retry_after' => (int)($this->migrationConfig['write_lock']['retry_after'] ?? 120)];
        if (@file_put_contents($path, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new \RuntimeException('Failed to create application write lock.');
        }
        $this->writeLockOwned = true;
        $this->log('app_write_lock_enabled', $data);
    }

    private function disableWriteLock(bool $manual): void
    {
        $path = $this->root . 'backend/runtime/app_write.lock';
        if (is_file($path) && !@unlink($path)) {
            throw new \RuntimeException('Failed to remove application write lock.');
        }
        $this->writeLockOwned = false;
        $this->log('app_write_lock_disabled', ['manual' => $manual]);
    }

    private function acquireMigrationLock(): void
    {
        if ($this->migrationLockOwned) {
            return;
        }
        if ($this->driver === 'pgsql') {
            $this->execute('SELECT pg_advisory_lock(912260606)');
        } else {
            $rows = $this->execute("SELECT GET_LOCK('testing_web_schema_migration', 10) AS locked");
            if (!is_array($rows) || (int)($rows[0]['locked'] ?? 0) !== 1) {
                throw new \RuntimeException('Could not acquire migration lock.');
            }
        }
        $this->migrationLockOwned = true;
    }

    private function releaseMigrationLock(): void
    {
        if (!$this->migrationLockOwned) {
            return;
        }
        try {
            $this->execute($this->driver === 'pgsql' ? 'SELECT pg_advisory_unlock(912260606)' : "SELECT RELEASE_LOCK('testing_web_schema_migration')");
        } catch (\Throwable $e) {
            fwrite(STDERR, "WARNING: failed to release migration lock: {$e->getMessage()}\n");
        }
        $this->migrationLockOwned = false;
    }

    private function schemaMigrationsTableExists(): bool
    {
        if ($this->driver === 'pgsql') {
            $rows = $this->execute("SELECT 1 AS table_exists FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'schema_migrations' LIMIT 1");
        } else {
            $rows = $this->execute("SELECT 1 AS table_exists FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'schema_migrations' LIMIT 1");
        }
        return is_array($rows) && !empty($rows);
    }

    private function ensureSchemaTables(): void
    {
        if ($this->driver === 'pgsql') {
            $this->execute("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, description VARCHAR(255) NOT NULL, filename VARCHAR(255) NOT NULL, checksum VARCHAR(128) NOT NULL, executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, execution_ms INTEGER NOT NULL DEFAULT 0, installed_by VARCHAR(128) NOT NULL DEFAULT '', app_env VARCHAR(64) NOT NULL DEFAULT '', hostname VARCHAR(255) NOT NULL DEFAULT '', baseline BOOLEAN NOT NULL DEFAULT FALSE)");
            $this->execute("CREATE TABLE IF NOT EXISTS schema_migration_attempts (id BIGSERIAL PRIMARY KEY, version VARCHAR(64) NOT NULL, filename VARCHAR(255) NOT NULL, checksum VARCHAR(128) NOT NULL, attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, execution_ms INTEGER NOT NULL DEFAULT 0, success BOOLEAN NOT NULL DEFAULT FALSE, error_message TEXT NULL, run_id VARCHAR(128) NOT NULL)");
        } else {
            $this->execute("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) NOT NULL PRIMARY KEY, description VARCHAR(255) NOT NULL, filename VARCHAR(255) NOT NULL, checksum VARCHAR(128) NOT NULL, executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, execution_ms INT NOT NULL DEFAULT 0, installed_by VARCHAR(128) NOT NULL DEFAULT '', app_env VARCHAR(64) NOT NULL DEFAULT '', hostname VARCHAR(255) NOT NULL DEFAULT '', baseline TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $this->execute("CREATE TABLE IF NOT EXISTS schema_migration_attempts (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, version VARCHAR(64) NOT NULL, filename VARCHAR(255) NOT NULL, checksum VARCHAR(128) NOT NULL, attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, execution_ms INT NOT NULL DEFAULT 0, success TINYINT(1) NOT NULL DEFAULT 0, error_message TEXT NULL, run_id VARCHAR(128) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function appliedMigrations(): array
    {
        $rows = $this->execute('SELECT version, checksum FROM schema_migrations');
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(string)$row['version']] = ['checksum' => (string)$row['checksum']];
        }
        return $out;
    }

    private function pendingMigrations(): array
    {
        $applied = $this->appliedMigrations();
        $pending = [];
        foreach ($this->migrationFiles() as $file) {
            if (!isset($applied[$file['version']])) {
                $pending[] = $file;
            } elseif (!hash_equals($applied[$file['version']]['checksum'], $file['checksum'])) {
                throw new \RuntimeException('Checksum mismatch: ' . $file['filename']);
            }
        }
        return $pending;
    }

    private function migrationFiles(): array
    {
        $files = glob($this->migrationsDir() . '/V*__*.sql') ?: [];
        sort($files, SORT_STRING);
        $out = [];
        $versions = [];
        foreach ($files as $path) {
            $filename = basename($path);
            if (!preg_match('/^(V[0-9A-Za-z]+)__([a-z][a-z0-9_]*)\.sql$/', $filename, $m)) {
                throw new \RuntimeException('Invalid migration filename: ' . $filename);
            }
            if (isset($versions[$m[1]])) {
                throw new \RuntimeException('Duplicate migration version: ' . $m[1]);
            }
            $versions[$m[1]] = true;
            $out[] = ['path' => $path, 'filename' => $filename, 'version' => $m[1], 'description' => $m[2], 'checksum' => 'sha256:' . hash_file('sha256', $path)];
        }
        return $out;
    }

    private function splitSqlFile(string $path): array
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new \RuntimeException('Failed to read migration: ' . $path);
        }
        if (preg_match('/^\s*DELIMITER\b/im', $sql) === 1 || preg_match('/\$\$.*\$\$/s', $sql) === 1) {
            throw new \RuntimeException('Complex SQL delimiter syntax is not supported by this migration CLI.');
        }
        $statements = [];
        $buffer = '';
        $quote = null;
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($quote === null && $ch === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") { $i++; }
                continue;
            }
            if ($quote === null && $ch === '/' && $next === '*') {
                $i += 2;
                while ($i < $len - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) { $i++; }
                $i++;
                continue;
            }
            if (($ch === "'" || $ch === '"') && ($i === 0 || $sql[$i - 1] !== '\\')) {
                $quote = $quote === $ch ? null : ($quote ?? $ch);
            }
            if ($ch === ';' && $quote === null) {
                $statement = trim($buffer);
                if ($statement !== '') { $statements[] = $statement; }
                $buffer = '';
                continue;
            }
            $buffer .= $ch;
        }
        $tail = trim($buffer);
        if ($tail !== '') { $statements[] = $tail; }
        return $statements;
    }

    private function markApplied(array $file, int $executionMs, bool $baseline): void
    {
        $installedBy = get_current_user() ?: 'cli';
        $appEnv = (string)($this->config['app_env'] ?? '');
        $hostname = gethostname() ?: '';
        $baselineValue = $baseline ? 1 : 0;
        if ($this->driver === 'pgsql') {
            $this->execute('INSERT INTO schema_migrations (version, description, filename, checksum, execution_ms, installed_by, app_env, hostname, baseline) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT (version) DO UPDATE SET description = EXCLUDED.description, filename = EXCLUDED.filename, checksum = EXCLUDED.checksum, execution_ms = EXCLUDED.execution_ms, installed_by = EXCLUDED.installed_by, app_env = EXCLUDED.app_env, hostname = EXCLUDED.hostname, baseline = EXCLUDED.baseline', [$file['version'], $file['description'], $file['filename'], $file['checksum'], $executionMs, $installedBy, $appEnv, $hostname, $baseline], 'ssssisssb');
        } else {
            $this->execute('INSERT INTO schema_migrations (version, description, filename, checksum, execution_ms, installed_by, app_env, hostname, baseline) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE description = VALUES(description), filename = VALUES(filename), checksum = VALUES(checksum), execution_ms = VALUES(execution_ms), installed_by = VALUES(installed_by), app_env = VALUES(app_env), hostname = VALUES(hostname), baseline = VALUES(baseline)', [$file['version'], $file['description'], $file['filename'], $file['checksum'], $executionMs, $installedBy, $appEnv, $hostname, $baselineValue], 'ssssisssi');
        }
    }

    private function recordAttemptSafely(array $file, int $executionMs, bool $success, ?string $errorMessage): void
    {
        try {
            $this->execute('INSERT INTO schema_migration_attempts (version, filename, checksum, execution_ms, success, error_message, run_id) VALUES (?, ?, ?, ?, ?, ?, ?)', [$file['version'], $file['filename'], $file['checksum'], $executionMs, $success ? 1 : 0, $errorMessage, $this->runId], 'sssisss');
        } catch (\Throwable $e) {
            fwrite(STDERR, 'WARNING: failed to record migration attempt: ' . $e->getMessage() . PHP_EOL);
        }
    }

    private function execute(string $sql, array $params = [], ?string $types = null): mixed
    {
        \ApiBootstrap\ensure_sql_execution_allowed($this->config, 'migration', $sql);
        $journalOperation = null;
        try {
            $journalOperation = \ApiBootstrap\sql_replay_journal_record_sql_attempt($this->config, 'migration', 'execute_sql', [$sql, $params, $types]);
            $result = $this->db()->execute_sql($sql, $params, $types);
            if ($result === false) {
                throw new \RuntimeException('SQL execution failed.');
            }
            \ApiBootstrap\sql_replay_journal_record_sql_result($this->config, $journalOperation, true, $result);
            return $result;
        } catch (\Throwable $e) {
            \ApiBootstrap\sql_replay_journal_record_sql_result($this->config, $journalOperation, false, null, $e);
            throw $e;
        }
    }

    private function db(): \ShTools\sql
    {
        if ($this->db instanceof \ShTools\sql) {
            return $this->db;
        }
        $cfg = $this->sqlConfig();
        $this->db = new \ShTools\sql((string)$cfg['ip'], (string)$cfg['account'], (string)$cfg['password'], (string)$cfg['db_name'], (bool)$cfg['password_can_blank'], (int)$cfg['port'], (bool)$cfg['allow_use_domain_in_ip'], (int)$cfg['dns_check_interval_sec'], (int)$cfg['connect_max_attempts'], dirname(__DIR__) . '/core/dns_cache', $this->driver, $cfg['schema'] ?? null);
        return $this->db;
    }

    private function sqlConfig(): array
    {
        $cfg = is_array($this->config['sql'] ?? null) ? $this->config['sql'] : [];
        if (($cfg['enabled'] ?? true) === false) {
            throw new \RuntimeException('SQL disabled by config.');
        }
        $out = ['ip' => trim((string)($cfg['ip'] ?? '')), 'account' => trim((string)($cfg['account'] ?? '')), 'password' => (string)($cfg['password'] ?? ''), 'db_name' => trim((string)($cfg['db_name'] ?? '')), 'password_can_blank' => (bool)($cfg['password_can_blank'] ?? false), 'port' => (int)($cfg['port'] ?? ($this->driver === 'pgsql' ? 5432 : 3306)), 'allow_use_domain_in_ip' => (bool)($cfg['allow_use_domain_in_ip'] ?? true), 'dns_check_interval_sec' => (int)($cfg['dns_check_interval_sec'] ?? 60), 'connect_max_attempts' => (int)($cfg['connect_max_attempts'] ?? 5), 'schema' => isset($cfg['schema']) ? (string)$cfg['schema'] : null];
        $missing = [];
        foreach (['ip', 'account', 'db_name'] as $field) {
            if ($out[$field] === '') { $missing[] = $field; }
        }
        if (!$out['password_can_blank'] && $out['password'] === '') { $missing[] = 'password'; }
        if (!empty($missing)) {
            throw new \RuntimeException('SQL config incomplete: ' . implode(',', $missing));
        }
        return $out;
    }

    private function migrationsDir(): string
    {
        return $this->root . 'backend/database/migrations';
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Failed to create directory: ' . $dir);
        }
    }

    private function optionEnabled(array $args, string $name, bool $default): bool
    {
        if (in_array('--' . $name, $args, true)) { return true; }
        if (in_array('--no-' . $name, $args, true)) { return false; }
        return $default;
    }

    private function log(string $event, array $context = []): void
    {
        $context['run_id'] = $this->runId;
        $context['app_env'] = $this->config['app_env'] ?? '';
        $context['hostname'] = gethostname() ?: '';
        \ApiBootstrap\log_event('migration', $event, \ApiBootstrap\sanitize_context($context));
    }
}

exit((new MigrationCli())->run($argv));
