<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();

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

$pageTitle = 'Przegląd użytkowników – Dziennik Elektroniczny';

$grades = [];
if ($user['role'] === 'student') {
    $stmt = $pdo->prepare("
        SELECT g.grade, g.comment, g.created_at, g.updated_at,
               s.name AS subject,
               CONCAT(t.first_name,' ',t.last_name) AS teacher_name
        FROM grades g
        JOIN subjects s ON s.id = g.subject_id
        JOIN users   t ON t.id = g.teacher_id
        WHERE g.student_id = ?
        ORDER BY s.name, g.created_at
    ");
    $stmt->execute([$id]);
    $grades = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Profil użytkownika</h1>
    <div style="display:flex;gap:.6rem">
        <a href="user_edit.php?id=<?= $id ?>" class="btn btn-warning">Edytuj</a>
        <a href="users.php" class="btn btn-secondary">← Wróć</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;flex-wrap:wrap">
    <div class="card" style="align-self:start">
        <div class="card-header"><h2>Sczegóły</h2></div>
        <div class="card-body">
            <table style="width:100%">
                <tbody>
                <tr><td style="color:var(--muted);padding:.4rem 0"><strong>Imię</strong></td><td><?= e($user['first_name'] . ' ' . $user['last_name']) ?></td></tr>
                <tr><td style="color:var(--muted);padding:.4rem 0"><strong>Login</strong></td><td><?= e($user['username']) ?></td></tr>
                <tr><td style="color:var(--muted);padding:.4rem 0"><strong>Email</strong></td><td><?= e($user['email']) ?></td></tr>
                <tr><td style="color:var(--muted);padding:.4rem 0"><strong>Rola</strong></td><td><span class="badge badge-<?= e($user['role']) ?>"><?= e(getRoleLabel($user['role'])) ?></span></td></tr>
                <tr><td style="color:var(--muted);padding:.4rem 0"><strong>Dołączył</strong></td><td><?= e($user['created_at']) ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($user['role'] === 'student'): ?>
    <div class="card">
        <div class="card-header"><h2>Oceny</h2></div>
        <div class="card-body" style="padding:0">
            <div class="table-responsive">
            <table>
                <thead><tr><th>Przedmiot</th><th>Oceny</th><th>Nauczyciel</th><th>Data</th><th>Komentarz</th></tr></thead>
                <tbody>
                <?php if (empty($grades)): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:2rem">Brak ocen.</td></tr>
                <?php else: ?>
                <?php foreach ($grades as $g): ?>
                <tr>
                    <td><?= e($g['subject']) ?></td>
                    <td><strong><?= formatGrade((float)$g['grade']) ?></strong></td>
                    <td><?= e($g['teacher_name']) ?></td>
                    <td><?= e(date('Y-m-d', strtotime($g['created_at']))) ?></td>
                    <td><?= e($g['comment'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
