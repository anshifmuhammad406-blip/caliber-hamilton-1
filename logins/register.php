<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';
auth_start_session();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_has_valid_csrf_token()) {
        $error = 'The form expired. Reload this page and try again.';
    } else {
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;

        if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Use a password between 8 and 72 bytes.';
        } elseif (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
            $error = 'The passwords do not match.';
        } else {
            try {
                $database = auth_database();
                $existing = $database->prepare(
                    'SELECT COUNT(*) FROM contact WHERE LOWER(email) = LOWER(:email)'
                );
                $existing->execute(['email' => strtolower(trim($email))]);
                if ((int) $existing->fetchColumn() > 0) {
                    $error = 'An account with that email already exists.';
                } else {
                    $statement = $database->prepare(
                        'INSERT INTO contact (email, password) VALUES (:email, :password)'
                    );
                    $statement->execute([
                        'email' => strtolower(trim($email)),
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $database->lastInsertId();
                    $_SESSION['user_email'] = strtolower(trim($email));
                    unset($_SESSION['csrf_token']);
                    header('Location: ../account.php', true, 303);
                    exit;
                }
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $error = 'An account with that email already exists.';
                } else {
                    error_log('Local account registration error: ' . $exception->getMessage());
                    $error = 'The MySQL account table could not be opened.';
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create a local test account</title>
</head>
<body>
    <main>
        <h1>Create a local test account</h1>
        <p>Accounts are stored on this computer only. This local PHP login does not run on GitHub Pages.</p>
        <?php if ($error !== ''): ?>
            <p role="alert"><?= auth_escape($error) ?></p>
        <?php endif; ?>
        <form method="post" action="register.php">
            <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" required>
            <label for="password">Password (8 to 72 bytes)</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <label for="password_confirmation">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
            <button type="submit">Create account</button>
        </form>
        <p><a href="../sub htmls/login.html">Return to login</a></p>
    </main>
</body>
</html>
