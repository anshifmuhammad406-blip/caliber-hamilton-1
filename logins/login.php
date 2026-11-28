<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';
auth_start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    auth_render_message(405, 'Login required', 'Submit the login form to continue.', '../sub htmls/login.html', 'Return to login');
}

if (!auth_has_valid_csrf_token()) {
    auth_render_message(403, 'Please try again', 'The form expired. Reload the login page and submit it again.', '../sub htmls/login.html', 'Return to login');
}

$email = $_POST['email'] ?? null;
$password = $_POST['password'] ?? null;
if (
    !is_string($email)
    || !is_string($password)
    || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)
    || strlen($password) < 8
    || strlen($password) > 72
) {
    auth_render_message(400, 'Check your details', 'Enter a valid email address and password.', '../sub htmls/login.html', 'Return to login');
}

try {
    $database = auth_database();
    $statement = $database->prepare(
        'SELECT sn, email, password FROM contact WHERE LOWER(email) = LOWER(:email)'
    );
    $statement->execute(['email' => strtolower(trim($email))]);
    $matches = [];
    foreach ($statement->fetchAll() as $candidate) {
        if (is_string($candidate['password']) && password_verify($password, $candidate['password'])) {
            $matches[] = $candidate;
        }
    }
} catch (Throwable $error) {
    error_log('Local login database error: ' . $error->getMessage());
    auth_render_message(500, 'Login unavailable', 'The MySQL account table could not be opened.', '../sub htmls/login.html', 'Return to login');
}

if (count($matches) !== 1) {
    auth_render_message(401, 'Login failed', 'Email or password is incorrect.', '../sub htmls/login.html', 'Try again');
}

$user = $matches[0];
try {
    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        $rehash = $database->prepare('UPDATE contact SET password = :password WHERE sn = :id');
        $rehash->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['sn'],
        ]);
    }

    $lastLogin = $database->prepare('UPDATE contact SET last_login_at = CURRENT_TIMESTAMP WHERE sn = :id');
    $lastLogin->execute(['id' => $user['sn']]);
} catch (Throwable $error) {
    error_log('Local login update error: ' . $error->getMessage());
    auth_render_message(500, 'Login unavailable', 'The login could not be recorded in MySQL.', '../sub htmls/login.html', 'Return to login');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['sn'];
$_SESSION['user_email'] = $user['email'];
unset($_SESSION['csrf_token']);
header('Location: ../account.php', true, 303);
exit;
