<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Forbidden\n";
    exit(1);
}

require_once dirname(__DIR__) . '/core/base_init.php';

final class SqlCheckpointCli
{
    private string $root;
    private array $config;
    private array $protection;
    private string $driver;
    private string $runId;
    private bool $writeLockOwned = false;

    public function __construct()
    {
        $this->root = \ApiBootstrap\root_path();
        $this->config = \ApiBootstrap\config();
        $this->protection = \ApiBootstrap\sql_protection_config($this->config);
        $this->driver = strtolower((string)($this->config['sql']['driver'] ?? 'mysql'));
        if (in_array($this->driver, ['postgres', 'postgresql'], true)) {
            $this->driver = 'pgsql';
        }
        $this->runId = 'ckpt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
    }

    public function run(array $argv): int
    {
        $command = $argv[1] ?? 'help';
        $args = array_slice($argv, 2);

        try {
            return match ($command) {
                'help' => $this->help(),
                'status' => $this->status(),
                'rotate' => $this->rotate($args),
                'checkpoint' => $this->checkpoint($args),
                default => $this->unknown($command),
            };
        } catch (\Throwable $e) {
            \ApiBootstrap\write_sql_protection_log($this->config, 'checkpoint_failed', [
                'level' => 'error',
                'command' => $command,
                'run_id' => $this->runId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
            return 1;
        } finally {
            if ($this->writeLockOwned) {
                try { $this->disableWriteLock(false); } catch (\Throwable $ignored) {}
            }
        }
    }

    private function help(): int
    {
        echo <<<TXT
SQL Checkpoint CLI

Usage:
  php backend/console/sql_checkpoint.php status
  php backend/console/sql_checkpoint.php rotate [reason]
  php backend/console/sql_checkpoint.php checkpoint [--label LABEL] [--no-lock]

Notes:
  - Web/API only appends Replay Journal records.
  - This CLI performs journal rotation, DB dump, manifest creation, zip packaging, and age encryption.
  - SQL write tests are not performed by this command unless checkpoint is explicitly run.

TXT;
        return 0;
    }

    private function unknown(string $command): int
    {
        fwrite(STDERR, "Unknown command: {$command}\n");
        return $this->help();
    }

    private function status(): int
    {
        $this->printProtectionStatus();
        $dir = \ApiBootstrap\sql_replay_journal_dir($this->config);
        $statePath = \ApiBootstrap\sql_replay_journal_state_path($this->config);
        $state = is_file($statePath) ? \ApiBootstrap\sql_replay_journal_read_state($this->config) : [];

        echo "Replay journal dir: {$dir}\n";
        echo "Journal state: " . ($state ? json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : 'not initialized') . "\n";
        echo "Checkpoint dir: " . \ApiBootstrap\resolve_app_path($this->protection['checkpoint_dir']) . "\n";
        echo "Checkpoint tmp dir: " . \ApiBootstrap\resolve_app_path($this->protection['checkpoint_tmp_dir']) . "\n";
        return 0;
    }

    private function rotate(array $args): int
    {
        $this->assertProtectionEnabled();
        $rotation = \ApiBootstrap\sql_replay_journal_rotate($this->config, $args[0] ?? 'manual');
        echo "Closed segment: {$rotation['closed_segment_id']}\n";
        echo "Active segment: {$rotation['active_segment_id']}\n";
        return 0;
    }

    private function checkpoint(array $args): int
    {
        $this->assertProtectionEnabled();
        $this->assertCheckpointReady();

        $label = $this->optionValue($args, 'label') ?? 'manual';
        $lockRequired = !in_array('--no-lock', $args, true);
        $restorePointId = 'rp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));

        if ($lockRequired) {
            $this->enableWriteLock('sql_checkpoint');
        }

        $rotation = \ApiBootstrap\sql_replay_journal_rotate($this->config, 'checkpoint:' . $restorePointId);
        $tmpDir = \ApiBootstrap\resolve_app_path($this->protection['checkpoint_tmp_dir']);
        $checkpointDir = \ApiBootstrap\resolve_app_path($this->protection['checkpoint_dir']);
        $this->ensureDir($tmpDir, 0700);
        $this->ensureDir($checkpointDir, 0700);

        $safeLabel = preg_replace('/[^A-Za-z0-9_.-]/', '_', $label) ?: 'manual';
        $base = $tmpDir . '/' . $restorePointId . '_' . $safeLabel;
        $dumpPath = $this->createDump($base);
        $manifestPath = $base . '_manifest.json';
        $zipPath = $base . '.zip';
        $encryptedPath = $checkpointDir . '/' . $restorePointId . '_' . $safeLabel . '.zip.age';

        $manifest = $this->buildManifest($restorePointId, $safeLabel, $dumpPath, $rotation, $encryptedPath);
        if (@file_put_contents($manifestPath, json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new \RuntimeException('Failed to write manifest: ' . $manifestPath);
        }

        $this->createZip($zipPath, $dumpPath, $manifestPath, $rotation['closed_segment_path'] ?? null);
        $this->encryptWithAge($zipPath, $encryptedPath);

        if (!is_file($encryptedPath) || filesize($encryptedPath) <= 0) {
            throw new \RuntimeException('Encrypted checkpoint was not created: ' . $encryptedPath);
        }

        if ($this->protection['archive_plaintext_cleanup']) {
            $this->cleanupPlaintext([$dumpPath, $manifestPath, $zipPath]);
        }

        if ($this->writeLockOwned) {
            $this->disableWriteLock(false);
        }

        \ApiBootstrap\write_sql_protection_log($this->config, 'checkpoint_created', [
            'level' => 'info',
            'run_id' => $this->runId,
            'restore_point_id' => $restorePointId,
            'encrypted_path' => $encryptedPath,
            'checksum' => 'sha256:' . hash_file('sha256', $encryptedPath),
        ]);

        echo "Checkpoint created: {$encryptedPath}\n";
        echo "Checksum: sha256:" . hash_file('sha256', $encryptedPath) . "\n";
        echo "New active segment: {$rotation['active_segment_id']}\n";
        return 0;
    }

    private function printProtectionStatus(): void
    {
        echo "SQL protection: " . ($this->protection['enabled'] ? 'enabled' : 'disabled') . "\n";
        echo "Replay journal: " . ($this->protection['journal_enabled'] ? 'enabled' : 'disabled') . "\n";
        echo "Checkpoint encryption: " . ($this->protection['encrypt_checkpoints'] ? 'enabled' : 'disabled') . "\n";
    }

    private function assertProtectionEnabled(): void
    {
        if (!$this->protection['enabled']) {
            throw new \RuntimeException('sql_protection.enabled must be true.');
        }
        if (!$this->protection['journal_enabled']) {
            throw new \RuntimeException('sql_protection.journal_enabled must be true.');
        }
    }

    private function assertCheckpointReady(): void
    {
        if (!$this->protection['encrypt_checkpoints']) {
            throw new \RuntimeException('sql_protection.encrypt_checkpoints must be true.');
        }
        if (!function_exists('proc_open')) {
            throw new \RuntimeException('proc_open is disabled in PHP CLI; checkpoint cannot run dump or age.');
        }
        if (!class_exists('ZipArchive')) {
            throw new \RuntimeException('ZipArchive extension is required for checkpoint packaging.');
        }

        $age = \ApiBootstrap\age_binary_status($this->protection['age_path']);
        if (!$age['ok']) {
            throw new \RuntimeException($age['message']);
        }

        $publicKey = \ApiBootstrap\resolve_app_path($this->protection['public_key_file']);
        if (!\ApiBootstrap\age_public_key_is_valid($publicKey)) {
            throw new \RuntimeException('Invalid age public key file: ' . $publicKey);
        }
    }

    private function buildManifest(string $restorePointId, string $label, string $dumpPath, array $rotation, string $encryptedPath): array
    {
        $closedPath = (string)($rotation['closed_segment_path'] ?? '');
        return [
            'schema_version' => 1,
            'restore_point_id' => $restorePointId,
            'label' => $label,
            'created_at' => date('c'),
            'run_id' => $this->runId,
            'app_env' => $this->config['app_env'] ?? '',
            'hostname' => gethostname() ?: '',
            'driver' => $this->driver,
            'dump' => [
                'file' => basename($dumpPath),
                'size_bytes' => filesize($dumpPath),
                'checksum' => 'sha256:' . hash_file('sha256', $dumpPath),
            ],
            'closed_journal_segment' => $closedPath !== '' && is_file($closedPath) ? [
                'segment_id' => $rotation['closed_segment_id'],
                'file' => basename($closedPath),
                'path' => $closedPath,
                'size_bytes' => filesize($closedPath),
                'checksum' => 'sha256:' . hash_file('sha256', $closedPath),
            ] : null,
            'active_journal_segment' => [
                'segment_id' => $rotation['active_segment_id'],
                'path' => $rotation['active_segment_path'],
            ],
            'encrypted_output' => [
                'path' => $encryptedPath,
                'age_recipient_file' => \ApiBootstrap\resolve_app_path($this->protection['public_key_file']),
            ],
        ];
    }

    private function createDump(string $base): string
    {
        $sqlCfg = $this->sqlConfig();
        $migration = is_array($this->config['migration'] ?? null) ? $this->config['migration'] : [];
        $backup = is_array($migration['backup'] ?? null) ? $migration['backup'] : [];

        if ($this->driver === 'pgsql') {
            $path = $base . '.dump';
            $cmd = [(string)($backup['pg_dump_path'] ?? 'pg_dump'), '-Fc', '-h', (string)$sqlCfg['ip'], '-p', (string)$sqlCfg['port'], '-U', (string)$sqlCfg['account'], '-f', $path, (string)$sqlCfg['db_name']];
            $env = ['PGPASSWORD' => (string)$sqlCfg['password']];
        } else {
            $path = $base . '.sql';
            $cmd = [(string)($backup['mysqldump_path'] ?? 'mysqldump'), '--single-transaction', '--routines', '--triggers', '--events', '-h', (string)$sqlCfg['ip'], '-P', (string)$sqlCfg['port'], '-u', (string)$sqlCfg['account'], '--result-file=' . $path, (string)$sqlCfg['db_name']];
            $env = ['MYSQL_PWD' => (string)$sqlCfg['password']];
        }

        $this->runProcess($cmd, $env, 'dump');
        if (!is_file($path) || filesize($path) <= 0) {
            throw new \RuntimeException('Dump file was not created or is empty: ' . $path);
        }
        @chmod($path, 0600);
        return $path;
    }

    private function createZip(string $zipPath, string $dumpPath, string $manifestPath, ?string $closedSegmentPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create zip: ' . $zipPath);
        }

        $zip->addFile($dumpPath, basename($dumpPath));
        $zip->addFile($manifestPath, basename($manifestPath));
        if ($closedSegmentPath !== null && is_file($closedSegmentPath)) {
            $zip->addFile($closedSegmentPath, 'journal/' . basename($closedSegmentPath));
        }
        $zip->close();
        @chmod($zipPath, 0600);
    }

    private function encryptWithAge(string $zipPath, string $encryptedPath): void
    {
        $publicKey = \ApiBootstrap\resolve_app_path($this->protection['public_key_file']);
        $cmd = [(string)$this->protection['age_path'], '-R', $publicKey, '-o', $encryptedPath, $zipPath];
        $this->runProcess($cmd, [], 'age');
        @chmod($encryptedPath, 0600);
    }

    private function runProcess(array $cmd, array $env, string $label): void
    {
        $command = implode(' ', array_map('escapeshellarg', $cmd));
        $processEnv = array_merge($_ENV, $env);
        $pathEnv = getenv('PATH');
        if ($pathEnv !== false && !isset($processEnv['PATH'])) {
            $processEnv['PATH'] = $pathEnv;
        }

        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->root, $processEnv);
        if (!is_resource($process)) {
            throw new \RuntimeException('Failed to start ' . $label . ' process.');
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new \RuntimeException($label . ' process failed: ' . trim($stderr ?: $stdout));
        }
    }

    private function enableWriteLock(string $reason): void
    {
        $dir = $this->root . 'backend/runtime';
        $this->ensureDir($dir, 0775);
        $path = $dir . '/app_write.lock';
        $data = ['enabled' => true, 'reason' => $reason, 'created_at' => date('c'), 'run_id' => $this->runId, 'retry_after' => (int)(($this->config['migration']['write_lock']['retry_after'] ?? 120))];
        if (@file_put_contents($path, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new \RuntimeException('Failed to create application write lock.');
        }
        $this->writeLockOwned = true;
    }

    private function disableWriteLock(bool $manual): void
    {
        $path = $this->root . 'backend/runtime/app_write.lock';
        if (is_file($path) && !@unlink($path)) {
            throw new \RuntimeException('Failed to remove application write lock.');
        }
        $this->writeLockOwned = false;
        \ApiBootstrap\write_sql_protection_log($this->config, 'checkpoint_write_lock_disabled', ['level' => 'info', 'manual' => $manual, 'run_id' => $this->runId]);
    }

    private function cleanupPlaintext(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_file($path) && !@unlink($path)) {
                \ApiBootstrap\write_sql_protection_log($this->config, 'checkpoint_plaintext_cleanup_failed', [
                    'level' => 'warning',
                    'path' => $path,
                    'run_id' => $this->runId,
                ]);
            }
        }
    }

    private function sqlConfig(): array
    {
        $cfg = is_array($this->config['sql'] ?? null) ? $this->config['sql'] : [];
        if (($cfg['enabled'] ?? true) === false) {
            throw new \RuntimeException('SQL disabled by config.');
        }

        $out = [
            'ip' => trim((string)($cfg['ip'] ?? '')),
            'account' => trim((string)($cfg['account'] ?? '')),
            'password' => (string)($cfg['password'] ?? ''),
            'db_name' => trim((string)($cfg['db_name'] ?? '')),
            'password_can_blank' => (bool)($cfg['password_can_blank'] ?? false),
            'port' => (int)($cfg['port'] ?? ($this->driver === 'pgsql' ? 5432 : 3306)),
        ];

        $missing = [];
        foreach (['ip', 'account', 'db_name'] as $field) {
            if ($out[$field] === '') {
                $missing[] = $field;
            }
        }
        if (!$out['password_can_blank'] && $out['password'] === '') {
            $missing[] = 'password';
        }
        if (!empty($missing)) {
            throw new \RuntimeException('SQL config incomplete: ' . implode(',', $missing));
        }

        return $out;
    }

    private function ensureDir(string $dir, int $mode): void
    {
        if (!is_dir($dir) && !@mkdir($dir, $mode, true) && !is_dir($dir)) {
            throw new \RuntimeException('Failed to create directory: ' . $dir);
        }
    }

    private function optionValue(array $args, string $name): ?string
    {
        $flag = '--' . $name;
        foreach ($args as $i => $arg) {
            if ($arg === $flag) {
                return isset($args[$i + 1]) && !str_starts_with((string)$args[$i + 1], '--') ? (string)$args[$i + 1] : null;
            }
            if (str_starts_with((string)$arg, $flag . '=')) {
                return substr((string)$arg, strlen($flag) + 1);
            }
        }
        return null;
    }
}

exit((new SqlCheckpointCli())->run($argv));
