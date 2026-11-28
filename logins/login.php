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
    $statement = auth_database()->prepare('SELECT id, email, password_hash FROM users WHERE email = :email');
    $statement->execute(['email' => strtolower(trim($email))]);
    $user = $statement->fetch();
} catch (Throwable $error) {
    error_log('Local login database error: ' . $error->getMessage());
    auth_render_message(500, 'Login unavailable', 'The local account database could not be opened.', '../sub htmls/login.html', 'Return to login');
}

if (!$user || !password_verify($password, $user['password_hash'])) {
    auth_render_message(401, 'Login failed', 'Email or password is incorrect.', '../sub htmls/login.html', 'Try again');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_email'] = $user['email'];
unset($_SESSION['csrf_token']);
header('Location: ../account.php', true, 303);
exit;
