<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Forbidden\n";
    exit(1);
}

require_once dirname(__DIR__) . '/core/base_init.php';

final class FrameworkCheckCli
{
    private string $root;
    private array $config;
    private array $results = [];
    private ?\ShTools\sql $db = null;

    public function __construct()
    {
        $this->root = \ApiBootstrap\root_path();
        $this->config = \ApiBootstrap\config();
    }

    public function run(array $argv): int
    {
        $json = in_array('--json', $argv, true);
        $check = is_array($this->config['framework_check'] ?? null) ? $this->config['framework_check'] : [];

        $this->checkConfigFiles();
        $this->checkPhpRuntime();
        $this->checkExtensions();

        if (($check['check_age'] ?? true) && (($this->config['sql_protection']['enabled'] ?? false) === true)) {
            $this->checkAgeBinary();
        }
        if (($check['check_sql_protection'] ?? true) === true) {
            $this->checkSqlProtection();
        }
        if (($check['check_checkpoint'] ?? true) === true) {
            $this->checkCheckpoint();
        }
        if (($check['check_sql'] ?? true) === true) {
            $this->checkSqlConnection((bool)($check['check_sql_read'] ?? true));
        }
        if (($check['check_mariadb_binlog'] ?? true) === true) {
            $this->checkMariaDbBinlog();
        }

        if ($json) {
            echo json_encode(['ok' => !$this->hasFailure(), 'results' => $this->results], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
        } else {
            $this->printText();
        }

        return $this->hasFailure() ? 1 : 0;
    }

    private function add(string $name, string $status, string $message, array $context = []): void
    {
        $this->results[] = [
            'name' => $name,
            'status' => $status,
            'message' => $message,
            'context' => \ApiBootstrap\sanitize_context($context),
        ];
    }

    private function hasFailure(): bool
    {
        foreach ($this->results as $result) {
            if (($result['status'] ?? '') === 'fail') {
                return true;
            }
        }
        return false;
    }

    private function printText(): void
    {
        echo "Framework check\n";
        echo str_repeat('-', 72) . "\n";
        foreach ($this->results as $result) {
            printf("%-5s %-28s %s\n", strtoupper((string)$result['status']), (string)$result['name'], (string)$result['message']);
        }
    }

    private function checkConfigFiles(): void
    {
        foreach (['backend/config/def_config.json', 'backend/config/config.json'] as $relPath) {
            $path = $this->root . $relPath;
            if (!is_file($path) || !is_readable($path)) {
                $this->add('config:' . basename($path), 'fail', 'file is missing or unreadable', ['path' => $path]);
                continue;
            }
            try {
                $raw = file_get_contents($path);
                json_decode((string)$raw, true, 512, JSON_THROW_ON_ERROR);
                $this->add('config:' . basename($path), 'ok', 'valid JSON');
            } catch (\Throwable $e) {
                $this->add('config:' . basename($path), 'fail', 'invalid JSON: ' . $e->getMessage());
            }
        }

        $required = [
            'sql.enabled' => isset($this->config['sql']['enabled']),
            'sql_protection' => isset($this->config['sql_protection']) && is_array($this->config['sql_protection']),
            'framework_check' => isset($this->config['framework_check']) && is_array($this->config['framework_check']),
            'sql_protection.journal_dir' => isset($this->config['sql_protection']['journal_dir']),
            'sql_protection.checkpoint_tmp_dir' => isset($this->config['sql_protection']['checkpoint_tmp_dir']),
            'sql_protection.journal_enabled' => isset($this->config['sql_protection']['journal_enabled']),
            'sql_protection.encrypt_checkpoints' => isset($this->config['sql_protection']['encrypt_checkpoints']),
        ];
        foreach ($required as $name => $ok) {
            $this->add('schema:' . $name, $ok ? 'ok' : 'fail', $ok ? 'present' : 'missing');
        }
    }

    private function checkPhpRuntime(): void
    {
        $ok = version_compare(PHP_VERSION, '8.0.0', '>=');
        $this->add('php.version', $ok ? 'ok' : 'fail', PHP_VERSION);

        $protection = is_array($this->config['sql_protection'] ?? null) ? $this->config['sql_protection'] : [];
        $migration = is_array($this->config['migration'] ?? null) ? $this->config['migration'] : [];
        $backup = is_array($migration['backup'] ?? null) ? $migration['backup'] : [];
        $protectionEnabled = (bool)($protection['enabled'] ?? false);
        $checkpointNeedsProcOpen = $protectionEnabled
            && (bool)($protection['journal_enabled'] ?? true)
            && (bool)($protection['encrypt_checkpoints'] ?? true);
        $agePreflightNeedsProcOpen = $protectionEnabled && (bool)($protection['require_age_binary'] ?? false);
        $needsProcOpen = $checkpointNeedsProcOpen || $agePreflightNeedsProcOpen || (($backup['enabled'] ?? false) === true);
        $procOpenStatus = function_exists('proc_open') ? 'ok' : ($needsProcOpen ? 'fail' : 'warn');
        $this->add('php.proc_open', $procOpenStatus, function_exists('proc_open') ? 'available' : 'disabled');
    }

    private function checkExtensions(): void
    {
        $driver = strtolower((string)($this->config['sql']['driver'] ?? 'mysql'));
        if (in_array($driver, ['postgres', 'postgresql'], true)) {
            $driver = 'pgsql';
        }

        $extensions = ['json', 'pdo', 'openssl'];
        $extensions[] = $driver === 'pgsql' ? 'pdo_pgsql' : 'pdo_mysql';
        $protection = is_array($this->config['sql_protection'] ?? null) ? $this->config['sql_protection'] : [];
        if (($protection['enabled'] ?? false) && ($protection['encrypt_checkpoints'] ?? true)) {
            $extensions[] = 'zip';
        }

        foreach (array_unique($extensions) as $ext) {
            $this->add('php.ext.' . $ext, extension_loaded($ext) ? 'ok' : 'fail', extension_loaded($ext) ? 'loaded' : 'missing');
        }
    }

    private function checkAgeBinary(): void
    {
        $protection = \ApiBootstrap\sql_protection_config($this->config);
        $needsAge = $protection['require_age_binary'] || ($protection['journal_enabled'] && $protection['encrypt_checkpoints']);
        if (!$needsAge) {
            $this->add('age.binary', 'skip', 'not required by enabled config');
            return;
        }
        $status = \ApiBootstrap\age_binary_status($protection['age_path']);
        $this->add('age.binary', $status['ok'] ? 'ok' : 'fail', (string)$status['message']);
    }

    private function checkSqlProtection(): void
    {
        $protection = \ApiBootstrap\sql_protection_config($this->config);
        if (!$protection['enabled']) {
            $this->add('sql_protection.enabled', 'skip', 'disabled');
            return;
        }

        $status = \ApiBootstrap\sql_protection_preflight($this->config, false);
        $this->add('sql_protection.preflight', $status['ok'] ? 'ok' : 'fail', $status['ok'] ? 'ready' : implode('; ', $status['errors']));
        foreach ($status['warnings'] as $warning) {
            $this->add('sql_protection.warning', 'warn', (string)$warning);
        }

        foreach (['public_key_file', 'checkpoint_dir', 'checkpoint_tmp_dir', 'journal_dir', 'log_dir'] as $key) {
            $path = \ApiBootstrap\resolve_app_path((string)$protection[$key]);
            $this->add('sql_protection.' . $key, $this->isInsideWebRoot($path) ? 'warn' : 'ok', $path);
        }

        $this->checkPathHardening('sql_protection.public_key_file', \ApiBootstrap\resolve_app_path((string)$protection['public_key_file']), false);
        $this->checkPathHardening('sql_protection.checkpoint_dir', \ApiBootstrap\resolve_app_path((string)$protection['checkpoint_dir']), true);
        $this->checkPathHardening('sql_protection.checkpoint_tmp_dir', \ApiBootstrap\resolve_app_path((string)$protection['checkpoint_tmp_dir']), true);
        $this->checkJournalDirectory('sql_protection.journal_dir', \ApiBootstrap\resolve_app_path((string)$protection['journal_dir']));
    }

    private function checkCheckpoint(): void
    {
        $protection = \ApiBootstrap\sql_protection_config($this->config);
        if (!$protection['enabled']) {
            $this->add('checkpoint.enabled', 'skip', 'sql_protection disabled');
            return;
        }
        if (!$protection['journal_enabled']) {
            $this->add('checkpoint.journal', 'fail', 'journal_enabled must be true for replayable checkpoints');
            return;
        }

        $this->add('checkpoint.encryption', $protection['encrypt_checkpoints'] ? 'ok' : 'fail', $protection['encrypt_checkpoints'] ? 'enabled' : 'disabled');
        if (!$protection['encrypt_checkpoints']) {
            return;
        }

        $this->add('checkpoint.proc_open', function_exists('proc_open') ? 'ok' : 'fail', function_exists('proc_open') ? 'available' : 'disabled');
        $this->add('checkpoint.zip', class_exists('ZipArchive') ? 'ok' : 'fail', class_exists('ZipArchive') ? 'ZipArchive available' : 'ZipArchive missing');

        $publicKey = \ApiBootstrap\resolve_app_path((string)$protection['public_key_file']);
        $this->add('checkpoint.public_key', \ApiBootstrap\age_public_key_is_valid($publicKey) ? 'ok' : 'fail', $publicKey);

        $age = \ApiBootstrap\age_binary_status($protection['age_path']);
        $this->add('checkpoint.age', $age['ok'] ? 'ok' : 'fail', (string)$age['message']);

        foreach (['checkpoint_dir', 'checkpoint_tmp_dir'] as $key) {
            $path = \ApiBootstrap\resolve_app_path((string)$protection[$key]);
            $this->add('checkpoint.' . $key, $this->isInsideWebRoot($path) ? 'fail' : 'ok', $path);
            $this->checkPathHardening('checkpoint.' . $key, $path, true);
        }

        $migration = is_array($this->config['migration'] ?? null) ? $this->config['migration'] : [];
        $backup = is_array($migration['backup'] ?? null) ? $migration['backup'] : [];
        $driver = strtolower((string)($this->config['sql']['driver'] ?? 'mysql'));
        $tool = in_array($driver, ['pgsql', 'postgres', 'postgresql'], true)
            ? (string)($backup['pg_dump_path'] ?? 'pg_dump')
            : (string)($backup['mysqldump_path'] ?? 'mysqldump');
        if (str_contains($tool, '/') || str_contains($tool, '\\')) {
            $this->add('checkpoint.dump_tool', is_file($tool) && is_executable($tool) ? 'ok' : 'fail', $tool);
        } else {
            $this->add('checkpoint.dump_tool', 'warn', 'command name not verified without executing PATH lookup: ' . $tool);
        }
    }

    private function checkSqlConnection(bool $checkRead): void
    {
        if (!\ApiBootstrap\sql_enabled($this->config)) {
            $this->add('sql.enabled', 'skip', 'disabled');
            return;
        }

        $protection = \ApiBootstrap\sql_protection_config($this->config);
        if ($protection['enabled']) {
            $preflight = \ApiBootstrap\sql_protection_preflight($this->config, false);
            if (!$preflight['ok'] && $protection['block_sql_when_invalid']) {
                $this->add('sql.connection', 'fail', 'blocked by invalid sql_protection preflight');
                return;
            }
        }

        try {
            $db = $this->db();
            $this->add('sql.connection', 'ok', 'connected');
            if ($checkRead) {
                $rows = $db->execute_sql('SELECT 1 AS check_value');
                $ok = is_array($rows) && (int)($rows[0]['check_value'] ?? 0) === 1;
                $this->add('sql.read', $ok ? 'ok' : 'fail', $ok ? 'SELECT 1 succeeded' : 'unexpected SELECT 1 result');
            }
        } catch (\Throwable $e) {
            $this->add('sql.connection', 'fail', $e->getMessage(), ['exception' => $e::class]);
        }
    }

    private function checkMariaDbBinlog(): void
    {
        if (!\ApiBootstrap\sql_enabled($this->config)) {
            $this->add('mariadb.binlog', 'skip', 'SQL disabled');
            return;
        }

        $driver = strtolower((string)($this->config['sql']['driver'] ?? 'mysql'));
        if (in_array($driver, ['pgsql', 'postgres', 'postgresql'], true)) {
            $this->add('mariadb.binlog', 'skip', 'not a MariaDB/MySQL driver');
            return;
        }

        try {
            $rows = $this->db()->execute_sql("SHOW VARIABLES WHERE Variable_name IN ('log_bin', 'binlog_format', 'binlog_row_image')");
            $vars = [];
            foreach (is_array($rows) ? $rows : [] as $row) {
                $vars[strtolower((string)($row['Variable_name'] ?? ''))] = strtoupper((string)($row['Value'] ?? ''));
            }

            $this->add('mariadb.log_bin', (($vars['log_bin'] ?? '') === 'ON') ? 'ok' : 'fail', $vars['log_bin'] ?? 'missing');
            $this->add('mariadb.binlog_format', (($vars['binlog_format'] ?? '') === 'ROW') ? 'ok' : 'warn', $vars['binlog_format'] ?? 'missing');
            $this->add('mariadb.binlog_row_image', (($vars['binlog_row_image'] ?? '') === 'FULL') ? 'ok' : 'warn', $vars['binlog_row_image'] ?? 'missing');

            try {
                $logs = $this->db()->execute_sql('SHOW BINARY LOGS');
                $this->add('mariadb.binary_logs', is_array($logs) && count($logs) > 0 ? 'ok' : 'warn', is_array($logs) ? (string)count($logs) . ' log file(s)' : 'no result');
            } catch (\Throwable $e) {
                $this->add('mariadb.binary_logs', 'warn', $e->getMessage());
            }
        } catch (\Throwable $e) {
            $this->add('mariadb.binlog', 'fail', $e->getMessage(), ['exception' => $e::class]);
        }
    }


    private function checkJournalDirectory(string $name, string $path): void
    {
        if ($path === '' || !file_exists($path)) {
            $this->add($name . '.hardening', 'warn', 'path does not exist yet', ['path' => $path]);
            return;
        }
        if (!is_dir($path)) {
            $this->add($name . '.hardening', 'fail', 'expected directory', ['path' => $path]);
            return;
        }

        $this->add($name . '.writable', is_writable($path) ? 'ok' : 'fail', is_writable($path) ? 'writable by current CLI user' : 'not writable by current CLI user');
        $perms = fileperms($path);
        if ($perms === false) {
            $this->add($name . '.mode', 'warn', 'unable to read permissions');
            return;
        }
        $mode = $perms & 0777;
        $modeText = sprintf('%04o', $mode);
        $this->add($name . '.mode', ($mode & 0007) === 0 ? 'ok' : 'warn', $modeText . ' (others should have no access)');

        $owner = @fileowner($path);
        $this->add($name . '.owner', $owner === false ? 'warn' : 'ok', $owner === false ? 'unable to read owner' : 'uid ' . (string)$owner);
    }

    private function checkPathHardening(string $name, string $path, bool $directory): void
    {
        if ($path === '' || !file_exists($path)) {
            $this->add($name . '.hardening', 'warn', 'path does not exist yet', ['path' => $path]);
            return;
        }

        if ($directory && !is_dir($path)) {
            $this->add($name . '.hardening', 'fail', 'expected directory', ['path' => $path]);
            return;
        }
        if (!$directory && !is_file($path)) {
            $this->add($name . '.hardening', 'fail', 'expected file', ['path' => $path]);
            return;
        }

        $perms = fileperms($path);
        if ($perms === false) {
            $this->add($name . '.mode', 'warn', 'unable to read permissions');
            return;
        }

        $mode = $perms & 0777;
        $modeText = sprintf('%04o', $mode);
        $unsafeWritable = ($mode & 0022) !== 0;
        $tooOpenSensitiveDir = $directory && (($mode & 0077) !== 0);
        $status = ($unsafeWritable || $tooOpenSensitiveDir) ? 'warn' : 'ok';
        $this->add($name . '.mode', $status, $modeText);

        $owner = @fileowner($path);
        if ($owner === 0) {
            $this->add($name . '.owner', 'ok', 'root');
        } elseif ($owner === false) {
            $this->add($name . '.owner', 'warn', 'unable to read owner');
        } else {
            $this->add($name . '.owner', 'warn', 'uid ' . (string)$owner . ' (expected root)');
        }
    }

    private function db(): \ShTools\sql
    {
        if ($this->db instanceof \ShTools\sql) {
            return $this->db;
        }

        $cfg = is_array($this->config['sql'] ?? null) ? $this->config['sql'] : [];
        if (($cfg['enabled'] ?? true) === false) {
            throw new \RuntimeException('SQL disabled by config.');
        }

        $driver = strtolower((string)($cfg['driver'] ?? 'mysql'));
        if (in_array($driver, ['postgres', 'postgresql'], true)) {
            $driver = 'pgsql';
        }

        $missing = [];
        foreach (['ip', 'account', 'db_name'] as $field) {
            if (trim((string)($cfg[$field] ?? '')) === '') {
                $missing[] = $field;
            }
        }
        if (!(bool)($cfg['password_can_blank'] ?? false) && (string)($cfg['password'] ?? '') === '') {
            $missing[] = 'password';
        }
        if (!empty($missing)) {
            throw new \RuntimeException('SQL config incomplete: ' . implode(',', $missing));
        }

        $this->db = new \ShTools\sql(
            trim((string)$cfg['ip']),
            trim((string)$cfg['account']),
            (string)$cfg['password'],
            trim((string)$cfg['db_name']),
            (bool)($cfg['password_can_blank'] ?? false),
            (int)($cfg['port'] ?? ($driver === 'pgsql' ? 5432 : 3306)),
            (bool)($cfg['allow_use_domain_in_ip'] ?? true),
            (int)($cfg['dns_check_interval_sec'] ?? 60),
            (int)($cfg['connect_max_attempts'] ?? 5),
            dirname(__DIR__) . '/core/dns_cache',
            $driver,
            isset($cfg['schema']) ? (string)$cfg['schema'] : null
        );

        return $this->db;
    }

    private function isInsideWebRoot(string $path): bool
    {
        $path = str_replace('\\', '/', $path);
        $root = rtrim(str_replace('\\', '/', $this->root), '/') . '/';
        return str_starts_with($path, $root);
    }
}

exit((new FrameworkCheckCli())->run($argv));
