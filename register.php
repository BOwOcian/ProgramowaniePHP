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
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name']  ?? '');
    $username   = trim($_POST['username']   ?? '');
    $email      = trim($_POST['email']      ?? '');
    $password   = $_POST['password']   ?? '';
    $password2  = $_POST['password2']  ?? '';

    $errors = array_merge($errors, validateRequired(
        compact('first_name', 'last_name', 'username', 'email', 'password', 'password2'),
        [
            'first_name' => 'First Name',
            'last_name'  => 'Last Name',
            'username'   => 'Username',
            'email'      => 'Email',
            'password'   => 'Password',
            'password2'  => 'Confirm Password',
        ]
    ));

    if (!validateEmail($email)) {
        $errors[] = 'Proszę wpisać poprawny adres e-mail.';
    }

    $errors = array_merge($errors, validatePassword($password));

    if ($password !== $password2) {
        $errors[] = 'Hasła się nie zgadzają.';
    }

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Login powinien być o długości pomiędzy 3 a 50 znaków.';
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Login powinien zawierać tylko i wyłącznie litery, cyfry oraz podkreślniki.';
    }

    if (empty($errors)) {
        $pdo = getDB();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Nazwa użytkownika lub e-mail jest już zajęty.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, email, password, role, first_name, last_name) VALUES (?,?,?,'student',?,?)"
            );
            $stmt->execute([$username, $email, $hash, $first_name, $last_name]);
            header('Location: index.php?registered=1');
            exit;
        }
    }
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
    <div class="auth-card" style="max-width:500px">
        <h1>Stwórz konto</h1>
        <p class="subtitle">Zarejestruj jako uczeń</p>

        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
                <div class="form-group">
                    <label for="first_name">Imię</label>
                    <input type="text" id="first_name" name="first_name" class="form-control"
                           value="<?= e($_POST['first_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Nazwisko</label>
                    <input type="text" id="last_name" name="last_name" class="form-control"
                           value="<?= e($_POST['last_name'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="username">Login</label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= e($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Hasło</label>
                <input type="password" id="password" name="password" class="form-control" required>
                <small style="color:var(--muted);font-size:.8rem">Mininum 8 znaków, duża oraz mała litera, liczba</small>
            </div>
            <div class="form-group">
                <label for="password2">Potwierdź Hasło</label>
                <input type="password" id="password2" name="password2" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Zarejestruj</button>
        </form>

        <div class="auth-footer">
            Posiadasz już konto? <a href="index.php">Zaloguj się</a>
        </div>
    </div>
</body>
</html>
