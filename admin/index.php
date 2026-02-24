<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$pageTitle = 'Panel Admina – Dziennik Elektroniczny';

// Stats
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalTeachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
$totalGrades   = $pdo->query("SELECT COUNT(*) FROM grades")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Panel Admina</h1>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">👥</span>
        <span class="stat-label">Liczba użytkowników</span>
        <span class="stat-value"><?= (int)$totalUsers ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">🎓</span>
        <span class="stat-label">Uczniowie</span>
        <span class="stat-value"><?= (int)$totalStudents ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">📖</span>
        <span class="stat-label">Nauczyciele</span>
        <span class="stat-value"><?= (int)$totalTeachers ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">📝</span>
        <span class="stat-label">Wystawione oceny</span>
        <span class="stat-value"><?= (int)$totalGrades ?></span>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;flex-wrap:wrap">
    <div class="card">
        <div class="card-header"><h2>Szybki dostęp</h2></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:.7rem">
            <a href="users.php" class="btn btn-primary">👥 Zarządzaj użytkownikami</a>
            <a href="user_add.php" class="btn btn-success">➕ Dodaj nowego użytkownika</a>
            <a href="grades.php" class="btn btn-info">📝 Zarządzaj ocenami</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Ostatni użytkownicy</h2></div>
        <div class="card-body">
        <?php
        $recentUsers = $pdo->query(
            "SELECT first_name, last_name, role, created_at FROM users ORDER BY created_at DESC LIMIT 5"
        )->fetchAll();
        ?>
        <div class="table-responsive">
        <table>
            <thead><tr><th>Login</th><th>Rola</th><th>Dołączył</th></tr></thead>
            <tbody>
            <?php foreach ($recentUsers as $u): ?>
            <tr>
                <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                <td><span class="badge badge-<?= e($u['role']) ?>"><?= e(getRoleLabel($u['role'])) ?></span></td>
                <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
