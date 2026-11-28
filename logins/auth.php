<?php
declare(strict_types=1);

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function auth_database(): PDO
{
    static $database = null;
    if ($database instanceof PDO) {
        return $database;
    }

    $dataRoot = getenv('LOCALAPPDATA') ?: sys_get_temp_dir();
    $directory = $dataRoot . DIRECTORY_SEPARATOR . 'CaliberHamilton';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the local account data directory.');
    }

    $database = new PDO('sqlite:' . $directory . DIRECTORY_SEPARATOR . 'accounts.sqlite');
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $database->exec('PRAGMA busy_timeout = 5000');
    $database->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    return $database;
}

function auth_csrf_token(): string
{
    auth_start_session();
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function auth_has_valid_csrf_token(): bool
{
    $submittedToken = $_POST['csrf_token'] ?? null;
    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}

function auth_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auth_render_message(int $status, string $title, string $message, string $link, string $linkText): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . auth_escape($title) . '</title><body>';
    echo '<main><h1>' . auth_escape($title) . '</h1><p>' . auth_escape($message) . '</p>';
    echo '<p><a href="' . auth_escape($link) . '">' . auth_escape($linkText) . '</a></p></main>';
    echo '</body></html>';
    exit;
}
