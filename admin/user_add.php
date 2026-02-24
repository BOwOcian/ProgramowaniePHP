<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$errors = [];
$pageTitle = 'Dodaj Użytkownika – Dziennik Elektroniczny';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name']  ?? '');
    $username   = trim($_POST['username']   ?? '');
    $email      = trim($_POST['email']      ?? '');
    $role       = $_POST['role']       ?? '';
    $password   = $_POST['password']   ?? '';
    $password2  = $_POST['password2']  ?? '';

    $errors = validateRequired(
        compact('first_name', 'last_name', 'username', 'email', 'role', 'password', 'password2'),
        [
            'first_name' => 'First Name',
            'last_name'  => 'Last Name',
            'username'   => 'Username',
            'email'      => 'Email',
            'role'       => 'Role',
            'password'   => 'Password',
            'password2'  => 'Confirm Password',
        ]
    );

    if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
        $errors[] = 'Wybierz odpowiednią rolę.';
    }

    if (!validateEmail($email)) {
        $errors[] = 'Wpisz poprawny adres email.';
    }

    $errors = array_merge($errors, validatePassword($password));

    if ($password !== $password2) {
        $errors[] = 'Hasła się nie zgadzają.';
    }

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Nazwa użytkownika powinna mieć od 3 do 50 znaków.';
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Nzwa użytkownika powinna zawierać tylko litery, cyfry oraz podkreślniki.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Nazwa użytkownika lub e-mail jest zajęty.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, email, password, role, first_name, last_name) VALUES (?,?,?,?,?,?)"
            );
            $stmt->execute([$username, $email, $hash, $role, $first_name, $last_name]);
            setFlash('success', "Użytkownik \"{$username}\" został poprawnie utworzony.");
            header('Location: users.php');
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Dodaj nowego użytkownika</h1>
    <a href="users.php" class="btn btn-secondary">← Powrót do użytkowników</a>
</div>

<div class="card" style="max-width:600px">
    <div class="card-body">
        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <ul><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
                <div class="form-group">
                    <label for="first_name">Imię <span style="color:red">*</span></label>
                    <input type="text" id="first_name" name="first_name" class="form-control"
                           value="<?= e($_POST['first_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Nazwisko <span style="color:red">*</span></label>
                    <input type="text" id="last_name" name="last_name" class="form-control"
                           value="<?= e($_POST['last_name'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="username">Login <span style="color:red">*</span></label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= e($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email <span style="color:red">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="role">Rola <span style="color:red">*</span></label>
                <select id="role" name="role" class="form-control" required>
                    <option value="">-- Wybierz rolę --</option>
                    <option value="student" <?= ($_POST['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="teacher" <?= ($_POST['role'] ?? '') === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="admin"   <?= ($_POST['role'] ?? '') === 'admin'   ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Hasło <span style="color:red">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required>
                <small style="color:var(--muted);font-size:.8rem">Minimum 8 znaków, duża oraz mała litera, liczba</small>
            </div>
            <div class="form-group">
                <label for="password2">Hasło <span style="color:red">*</span></label>
                <input type="password" id="password2" name="password2" class="form-control" required>
            </div>
            <div style="display:flex;gap:.8rem">
                <button type="submit" class="btn btn-success">➕ Utwórz użytkownika</button>
                <a href="users.php" class="btn btn-secondary">Anuluj</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
