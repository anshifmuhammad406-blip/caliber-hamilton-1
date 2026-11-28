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

    $host = getenv('CALIBER_DB_HOST') ?: '127.0.0.1';
    $name = getenv('CALIBER_DB_NAME') ?: 'db1';
    $user = getenv('CALIBER_DB_USER') ?: 'root';
    $password = getenv('CALIBER_DB_PASSWORD');
    if ($password === false) {
        $password = '';
    }

    if (!preg_match('/^[A-Za-z0-9_]+$/D', $name)) {
        throw new RuntimeException('The MySQL database name is invalid.');
    }

    $database = new PDO(
        'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4',
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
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
