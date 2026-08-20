<?php
declare(strict_types=1);

session_start();

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException(
        'Missing config/config.php. Copy config/config.example.php to config/config.php and fill in your database credentials.'
    );
}

require $configFile;

function migrate_schema(PDO $pdo): void
{
    $columnCheck = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = :schema AND table_name = :table AND column_name = :column');
    $columnCheck->execute(['schema' => DB_NAME, 'table' => 'users', 'column' => 'username']);
    if ((int) $columnCheck->fetchColumn() === 0) {
        // Add nullable username column first so existing rows with empty values do not violate uniqueness immediately.
        $pdo->exec('ALTER TABLE users ADD COLUMN username VARCHAR(120) NULL AFTER name');
        $pdo->exec('UPDATE users SET username = CASE WHEN email IS NOT NULL AND email != "" THEN email ELSE CONCAT("user", id) END');
        $pdo->exec('ALTER TABLE users MODIFY COLUMN username VARCHAR(120) NOT NULL, ADD UNIQUE INDEX username_unique (username)');
    }
}

function ensure_default_admin(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    if (!defined('DEFAULT_ADMIN_USERNAME') || !defined('DEFAULT_ADMIN_PASSWORD')) {
        return;
    }

    // Reject example/weak passwords; credentials must come from config/config.php only.
    $placeholderPasswords = ['', 'your_admin_password', 'change_this_password', 'admin123'];
    if (in_array(DEFAULT_ADMIN_PASSWORD, $placeholderPasswords, true)) {
        throw new RuntimeException(
            'Set DEFAULT_ADMIN_PASSWORD in config/config.php to a strong unique password before the first install.'
        );
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, username, email, password_hash, role) VALUES (:name, :username, :email, :password_hash, :role)'
    );
    $stmt->execute([
        'name' => defined('DEFAULT_ADMIN_NAME') ? DEFAULT_ADMIN_NAME : 'Administrator',
        'username' => DEFAULT_ADMIN_USERNAME,
        'email' => DEFAULT_ADMIN_USERNAME,
        'password_hash' => password_hash(DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
        'role' => 'admin',
    ]);
}

function ensure_schema(PDO $pdo): void
{
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :schema AND table_name = :table');
    $check->execute(['schema' => DB_NAME, 'table' => 'users']);
    if ((int) $check->fetchColumn() > 0) {
        migrate_schema($pdo);
        ensure_default_admin($pdo);
        return;
    }

    $schemaFile = __DIR__ . '/../sql/database.sql';
    if (!file_exists($schemaFile)) {
        throw new RuntimeException('Database schema file is missing: ' . $schemaFile);
    }

    $sql = file_get_contents($schemaFile);
    $lines = preg_split('/\r?\n/', $sql);
    $statements = [];
    $current = '';
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
            continue;
        }
        $current .= $line . "\n";
        if (str_ends_with($trimmed, ';')) {
            $statements[] = trim($current);
            $current = '';
        }
    }
    foreach ($statements as $statement) {
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    ensure_default_admin($pdo);
}

function db(): PDO
{
    static $pdo;

    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (!str_contains($e->getMessage(), 'Unknown database')) {
                throw $e;
            }

            $dsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

            $safeDbName = '`' . str_replace('`', '``', DB_NAME) . '`';
            $pdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS %s CHARACTER SET %s COLLATE %s_unicode_ci',
                $safeDbName,
                DB_CHARSET,
                DB_CHARSET
            ));
            $pdo->exec(sprintf('USE %s', $safeDbName));
        }

        ensure_schema($pdo);
    }

    return $pdo;
}

function base_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    $script = rtrim(str_replace('\\', '/', $script), '/');
    return $scheme . '://' . $host . $script . '/' . ltrim($path, '/');
}
