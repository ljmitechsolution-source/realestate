<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    redirect(BASE_PATH . '/dashboard.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$ok, $message] = login_attempt(
        trim((string) ($_POST['identifier'] ?? '')),
        (string) ($_POST['password'] ?? '')
    );
    if (!$ok) {
        $error = $message;
    } else {
        redirect(BASE_PATH . '/dashboard.php');
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#002147">
    <title>Login | TRICORE CEBU IT SYSTEMS</title>
    <link rel="manifest" href="<?= e(BASE_PATH) ?>/manifest.json">
    <link rel="stylesheet" href="<?= e(BASE_PATH) ?>/assets/css/app.css">
</head>
<body class="login-page">
<main class="login-card">
    <img class="login-logo" src="<?= e(BASE_PATH) ?>/assets/img/logo.svg" alt="TRICORE CEBU IT SYSTEMS">
    <h1>TRICORE Real Estate POS</h1>
    <p class="muted">Sign in to manage properties and transactions</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <label>Username or email
            <input type="text" name="identifier" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="button button-primary button-block" type="submit">Sign In</button>
    </form>
</main>
</body>
</html>
