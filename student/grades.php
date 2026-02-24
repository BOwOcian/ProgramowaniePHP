<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('student');

$pdo = getDB();
$currentUser = getCurrentUser();
$pageTitle = 'Moje oceny – Dziennik Elektroniczny';

$subjects = getSubjects();
$filterSubject = (int)($_GET['subject'] ?? 0);

$where = ["g.student_id = ?"];
$params = [$currentUser['id']];
if ($filterSubject > 0) { $where[] = "g.subject_id = ?"; $params[] = $filterSubject; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT g.id, g.grade, g.comment, g.created_at, g.updated_at,
           s.name AS subject,
           CONCAT(t.first_name,' ',t.last_name) AS teacher_name
    FROM grades g
    JOIN subjects s ON s.id = g.subject_id
    JOIN users    t ON t.id = g.teacher_id
    $whereSql
    ORDER BY s.name, g.created_at DESC
");
$stmt->execute($params);
$grades = $stmt->fetchAll();

$bySubject = [];
foreach ($grades as $g) {
    $bySubject[$g['subject']][] = $g;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Moje Oceny</h1>
</div>

<div class="card" style="margin-bottom:1rem">
    <div class="card-body">
        <form method="get" style="display:flex;gap:.8rem;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="flex:1;min-width:180px;margin:0">
                <label>Przedmiot</label>
                <select name="subject" class="form-control">
                    <option value="">Wszystkie przedmioty</option>
                    <?php foreach ($subjects as $sub): ?>
                    <option value="<?= $sub['id'] ?>" <?= $filterSubject === $sub['id'] ? 'selected' : '' ?>>
                        <?= e($sub['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Filtruj</button>
            <?php if ($filterSubject): ?>
                <a href="grades.php" class="btn btn-secondary">✕ Wyczyść</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if (empty($grades)): ?>
<div class="card">
    <div class="card-body" style="text-align:center;color:var(--muted);padding:3rem">
        Nie znaleziono ocen.
    </div>
</div>
<?php else: ?>

<?php foreach ($bySubject as $subjectName => $subGrades): ?>
<?php $avg = array_sum(array_column($subGrades, 'grade')) / count($subGrades); ?>
<div class="card" style="margin-bottom:1rem">
    <div class="card-header">
        <h2><?= e($subjectName) ?></h2>
        <span style="color:var(--muted);font-size:.9rem">Średnia: <strong><?= number_format($avg, 2) ?></strong></span>
    </div>
    <div class="card-body" style="padding:0">
    <div class="table-responsive">
    <table>
        <thead><tr><th>Oceny</th><th>Nauczyciel</th><th>Data</th><th>Komentarz</th></tr></thead>
        <tbody>
        <?php foreach ($subGrades as $g): ?>
        <tr>
            <td><strong style="font-size:1.1rem"><?= formatGrade((float)$g['grade']) ?></strong></td>
            <td><?= e($g['teacher_name']) ?></td>
            <td><?= e(date('Y-m-d', strtotime($g['created_at']))) ?></td>
            <td><?= e($g['comment'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
