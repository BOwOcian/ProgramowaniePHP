<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');

$pdo = getDB();
$currentUser = getCurrentUser();
$pageTitle = 'Pulpit Nauczyciela – Dziennik Elektroniczny';

$myGradesCount = $pdo->prepare("SELECT COUNT(*) FROM grades WHERE teacher_id = ?");
$myGradesCount->execute([$currentUser['id']]);
$myGradesCount = (int)$myGradesCount->fetchColumn();

$studentCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();

// Recent grades I entered
$stmt = $pdo->prepare("
    SELECT g.grade, g.created_at, s.name AS subject,
           CONCAT(st.first_name,' ',st.last_name) AS student_name
    FROM grades g
    JOIN subjects s  ON s.id  = g.subject_id
    JOIN users    st ON st.id = g.student_id
    WHERE g.teacher_id = ?
    ORDER BY g.created_at DESC
    LIMIT 8
");
$stmt->execute([$currentUser['id']]);
$recentGrades = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Panel nauczyciela</h1>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">📝</span>
        <span class="stat-label">Wystawione oceny</span>
        <span class="stat-value"><?= $myGradesCount ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">🎓</span>
        <span class="stat-label">Liczba uczniów</span>
        <span class="stat-value"><?= $studentCount ?></span>
    </div>
</div>

<div style="display:grid;grid-template-columns:auto 1fr;gap:1.5rem">
    <div class="card" style="align-self:start">
        <div class="card-header"><h2>Szybkiej akcje</h2></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:.7rem;min-width:200px">
            <a href="grades.php" class="btn btn-primary">📝 Zarządzaj ocenami</a>
            <a href="history.php" class="btn btn-info">📋 Historia ocen</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Ostatnio dodane oceny</h2></div>
        <div class="card-body" style="padding:0">
        <div class="table-responsive">
        <table>
            <thead><tr><th>Uczeń</th><th>Przedmiot</th><th>Ocena</th><th>Data</th></tr></thead>
            <tbody>
            <?php if (empty($recentGrades)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:2rem">Brak ocen.</td></tr>
            <?php else: ?>
            <?php foreach ($recentGrades as $g): ?>
            <tr>
                <td><?= e($g['student_name']) ?></td>
                <td><?= e($g['subject']) ?></td>
                <td><strong><?= formatGrade((float)$g['grade']) ?></strong></td>
                <td><?= e(date('Y-m-d', strtotime($g['created_at']))) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
