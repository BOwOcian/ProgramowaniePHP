<?php
session_start();

define('BASE_URL', '');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirectByRole($_SESSION['user_role']);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '') {
        $errors[] = 'Login jest wymagany.';
    }
    if ($password === '') {
        $errors[] = 'Hasło jest wymagane.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']         = $user['id'];
            $_SESSION['user_username']   = $user['username'];
            $_SESSION['user_role']       = $user['role'];
            $_SESSION['user_first_name'] = $user['first_name'];
            $_SESSION['user_last_name']  = $user['last_name'];

            redirectByRole($user['role']);
        } else {
            $errors[] = 'Zły login i/lub hasło.';
        }
    }
}

if (isset($_GET['error']) && $_GET['error'] === 'access_denied') {
    $errors[] = 'Nie posiadasz uprawnień do tej strony.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Libra – Dziennik Elektroniczny</title>
    <link rel="stylesheet" href="./css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1>Libra - Dziennik Elektroniczny</h1>
        <p class="subtitle">Proszę się zalogować</p>

        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if (!empty($_GET['registered'])): ?>
        <div class="alert alert-success">Rejestracja zakończona sukcesem. Możesz teraz się zalogować</div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="form-group">
                <label for="username">Login</label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Hasło</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Zaloguj się</button>
        </form>

        <div class="auth-footer">
            Nie posiadasz konta? <a href="register.php">Zarejestruj się! </a>
        </div>

        <div style="margin-top:1.5rem; padding-top:1rem; border-top:1px solid var(--border); font-size:.8rem; color:var(--muted);">
            <strong>Konta:</strong><br>
            admin / Admin123! &nbsp;|&nbsp; teacher1 / Teacher123! &nbsp;|&nbsp; student1 / Student123!
        </div>
    </div>
</body>
</html>
