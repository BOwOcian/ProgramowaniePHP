<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$pageTitle = 'Zarządzanie użytkownikami – Dziennik Elektroniczny';

// Search/filter
$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(username LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if (in_array($roleFilter, ['student', 'teacher', 'admin'], true)) {
    $where[] = "role = ?";
    $params[] = $roleFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT id, username, email, role, first_name, last_name, created_at FROM users $whereSql ORDER BY last_name, first_name");
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Zarządzanie użytkownikami</h1>
    <a href="user_add.php" class="btn btn-success">➕ Dodaj użytkownika</a>
</div>

<div class="card" style="margin-bottom:1.5rem">
    <div class="card-body">
        <form method="get" style="display:flex;gap:.8rem;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="flex:1;min-width:180px;margin:0">
                <label>Wyszukaj</label>
                <input type="text" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Imie, login, email…">
            </div>
            <div class="form-group" style="min-width:140px;margin:0">
                <label>Rola</label>
                <select name="role" class="form-control">
                    <option value="">Wszystkie role</option>
                    <option value="student"  <?= $roleFilter === 'student'  ? 'selected' : '' ?>>Student</option>
                    <option value="teacher"  <?= $roleFilter === 'teacher'  ? 'selected' : '' ?>>Teacher</option>
                    <option value="admin"    <?= $roleFilter === 'admin'    ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Filtruj</button>
            <?php if ($search !== '' || $roleFilter !== ''): ?>
                <a href="users.php" class="btn btn-secondary">✕ Wyczyść</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Użytkownicy (<?= count($users) ?>)</h2>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Imię</th>
                    <th>Login</th>
                    <th>Email</th>
                    <th>Rola</th>
                    <th>Dołączył</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:2rem">Nie znaleziono użykowników.</td></tr>
            <?php else: ?>
            <?php foreach ($users as $i => $u): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong></td>
                <td><?= e($u['username']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><span class="badge badge-<?= e($u['role']) ?>"><?= e(getRoleLabel($u['role'])) ?></span></td>
                <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
                <td>
                    <div class="actions">
                        <a href="user_view.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-info">Widok</a>
                        <a href="user_edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-warning">Edytuj</a>
                        <a href="user_delete.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete user <?= e($u['username']) ?>?')">Usuń</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
