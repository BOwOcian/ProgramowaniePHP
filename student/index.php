<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('student');

$pdo = getDB();
$currentUser = getCurrentUser();
$pageTitle = 'Pulpit ucznia – Dziennik Elektroniczny';

$totalGrades = $pdo->prepare("SELECT COUNT(*) FROM grades WHERE student_id = ?");
$totalGrades->execute([$currentUser['id']]);
$totalGrades = (int)$totalGrades->fetchColumn();

$avgGrade = $pdo->prepare("SELECT ROUND(AVG(grade),2) FROM grades WHERE student_id = ?");
$avgGrade->execute([$currentUser['id']]);
$avgGrade = $avgGrade->fetchColumn();

$stmt = $pdo->prepare("
    SELECT g.grade, g.comment, g.created_at,
           s.name AS subject,
           CONCAT(t.first_name,' ',t.last_name) AS teacher_name
    FROM grades g
    JOIN subjects s ON s.id = g.subject_id
    JOIN users t    ON t.id = g.teacher_id
    WHERE g.student_id = ?
    ORDER BY g.created_at DESC
    LIMIT 6
");
$stmt->execute([$currentUser['id']]);
$recentGrades = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Panel studenta</h1>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">📝</span>
        <span class="stat-label">Wszystkie oceny</span>
        <span class="stat-value"><?= $totalGrades ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">⭐</span>
        <span class="stat-label">Średnia ocen</span>
        <span class="stat-value"><?= $avgGrade !== null ? number_format((float)$avgGrade, 2) : '–' ?></span>
    </div>
</div>

<div style="display:grid;grid-template-columns:auto 1fr;gap:1.5rem">
    <div class="card" style="align-self:start">
        <div class="card-header"><h2>Szybkie akcje</h2></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:.7rem;min-width:200px">
            <a href="grades.php" class="btn btn-primary">📊 Moje oceny</a>
            <a href="history.php" class="btn btn-info">📋 Historia ocen</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Ostatnie oceny</h2></div>
        <div class="card-body" style="padding:0">
        <div class="table-responsive">
        <table>
            <thead><tr><th>Przedmiot</th><th>Ocena</th><th>Nauczyciel</th><th>Data</th></tr></thead>
            <tbody>
            <?php if (empty($recentGrades)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:2rem">Brak ocen.</td></tr>
            <?php else: ?>
            <?php foreach ($recentGrades as $g): ?>
            <tr>
                <td><?= e($g['subject']) ?></td>
                <td><strong><?= formatGrade((float)$g['grade']) ?></strong></td>
                <td><?= e($g['teacher_name']) ?></td>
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
