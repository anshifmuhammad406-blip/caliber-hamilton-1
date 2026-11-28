<?php
declare(strict_types=1);

require __DIR__ . '/logins/auth.php';
auth_start_session();

if (!isset($_SESSION['user_id'], $_SESSION['user_email']) || !is_string($_SESSION['user_email'])) {
    header('Location: sub%20htmls/login.html', true, 303);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Local account</title>
</head>
<body>
    <main>
        <h1>Login successful</h1>
        <p>Signed in as <?= auth_escape($_SESSION['user_email']) ?>.</p>
        <p>This protected page is a local PHP test; the static GitHub Pages website is not protected by this login.</p>
        <form method="post" action="logins/logout.php">
            <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
            <button type="submit">Log out</button>
        </form>
        <p><a href="index.html">Return to website</a></p>
    </main>
</body>
</html>
