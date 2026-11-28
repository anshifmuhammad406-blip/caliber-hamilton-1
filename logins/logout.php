<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';
auth_start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    auth_render_message(405, 'Logout required', 'Use the logout button to end the session.', '../account.php', 'Return to account');
}

if (!auth_has_valid_csrf_token()) {
    auth_render_message(403, 'Please try again', 'The form expired. Reload the account page and try again.', '../account.php', 'Return to account');
}

$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookie['path'],
    'domain' => $cookie['domain'],
    'secure' => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'] ?? 'Lax',
]);
session_destroy();
header('Location: ../sub%20htmls/login.html', true, 303);
exit;
