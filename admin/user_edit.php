<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$errors = [];

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'Niepoprawne ID.');
    header('Location: users.php');
    exit;
}

$user = getUserById($id);
if (!$user) {
    setFlash('danger', 'Użytkownik nie znaleziony.');
    header('Location: users.php');
    exit;
}

$pageTitle = 'Edytuj użytkownika – Dziennik Elektroniczny';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name']  ?? '');
    $username   = trim($_POST['username']   ?? '');
    $email      = trim($_POST['email']      ?? '');
    $role       = $_POST['role'] ?? '';
    $password   = $_POST['password']  ?? '';
    $password2  = $_POST['password2'] ?? '';

    $errors = validateRequired(
        compact('first_name', 'last_name', 'username', 'email', 'role'),
        [
            'first_name' => 'First Name',
            'last_name'  => 'Last Name',
            'username'   => 'Username',
            'email'      => 'Email',
            'role'       => 'Role',
        ]
    );

    if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
        $errors[] = 'Wybierz odpowiednią rolę.';
    }

    if (!validateEmail($email)) {
        $errors[] = 'Wpisz poprawny adres email.';
    }

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Nazwa użytkownika powinna mieć od 3 do 50 znaków.';
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Nzwa użytkownika powinna zawierać tylko litery, cyfry oraz podkreślniki.';
    }

    $newHash = null;
    if ($password !== '') {
        $pwErrors = validatePassword($password);
        $errors = array_merge($errors, $pwErrors);
        if ($password !== $password2) {
            $errors[] = 'Hasła się nie zgadzają.';
        }
        if (empty($pwErrors) && $password === $password2) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $id]);
        if ($stmt->fetch()) {
            $errors[] = 'Login lub email jest zajęty.';
        } else {
            if ($newHash !== null) {
                $stmt = $pdo->prepare(
                    "UPDATE users SET first_name=?, last_name=?, username=?, email=?, role=?, password=? WHERE id=?"
                );
                $stmt->execute([$first_name, $last_name, $username, $email, $role, $newHash, $id]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE users SET first_name=?, last_name=?, username=?, email=?, role=? WHERE id=?"
                );
                $stmt->execute([$first_name, $last_name, $username, $email, $role, $id]);
            }
            setFlash('success', "Użytkownik \"{$username}\" został zaktualizowany.");
            header('Location: users.php');
            exit;
        }
    }

    $user['first_name'] = $first_name;
    $user['last_name']  = $last_name;
    $user['username']   = $username;
    $user['email']      = $email;
    $user['role']       = $role;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Edytuj użytkownika</h1>
    <div style="display:flex;gap:.6rem">
        <a href="user_view.php?id=<?= $id ?>" class="btn btn-info">Widok</a>
        <a href="users.php" class="btn btn-secondary">← Wróć</a>
    </div>
</div>

<div class="card" style="max-width:600px">
    <div class="card-body">
        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
                <div class="form-group">
                    <label for="first_name">Imię <span style="color:red">*</span></label>
                    <input type="text" id="first_name" name="first_name" class="form-control"
                           value="<?= e($user['first_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Nazwisko <span style="color:red">*</span></label>
                    <input type="text" id="last_name" name="last_name" class="form-control"
                           value="<?= e($user['last_name']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="username">Login <span style="color:red">*</span></label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= e($user['username']) ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email <span style="color:red">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($user['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="role">Rola <span style="color:red">*</span></label>
                <select id="role" name="role" class="form-control" required>
                    <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="teacher" <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="admin"   <?= $user['role'] === 'admin'   ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Nowe hasło <small style="color:var(--muted)">(pozostaw puste aby zachować aktualne)</small></label>
                <input type="password" id="password" name="password" class="form-control">
                <small style="color:var(--muted);font-size:.8rem">Minimum 8 znaków, małe oraz duże litery, cyfry</small>
            </div>
            <div class="form-group">
                <label for="password2">Potwierdź nowe hasło</label>
                <input type="password" id="password2" name="password2" class="form-control">
            </div>
            <div style="display:flex;gap:.8rem">
                <button type="submit" class="btn btn-warning">💾 Zapisz zmiany</button>
                <a href="users.php" class="btn btn-secondary">Anuluj</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
