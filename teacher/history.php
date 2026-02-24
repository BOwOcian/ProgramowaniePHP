<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');

$pdo = getDB();
$currentUser = getCurrentUser();
$pageTitle = 'Historia Ocena – Dziennik Elektroniczny';

$students = getStudents();
$subjects = getSubjects();

$filterStudent = (int)($_GET['student'] ?? 0);
$filterSubject = (int)($_GET['subject'] ?? 0);
$filterAction  = $_GET['action_filter'] ?? '';

$where = ["gh.teacher_id = ?"];
$params = [$currentUser['id']];
if ($filterStudent > 0) { $where[] = "gh.student_id = ?"; $params[] = $filterStudent; }
if ($filterSubject > 0) { $where[] = "gh.subject_id = ?"; $params[] = $filterSubject; }
if (in_array($filterAction, ['add', 'modify', 'delete'], true)) {
    $where[] = "gh.action = ?";
    $params[] = $filterAction;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT gh.id, gh.action, gh.old_grade, gh.new_grade, gh.old_comment, gh.new_comment,
           gh.changed_at,
           s.name  AS subject,
           CONCAT(st.first_name,' ',st.last_name) AS student_name,
           CONCAT(cb.first_name,' ',cb.last_name) AS changed_by_name
    FROM grade_history gh
    JOIN subjects s  ON s.id  = gh.subject_id
    JOIN users    st ON st.id = gh.student_id
    JOIN users    cb ON cb.id = gh.changed_by
    $whereSql
    ORDER BY gh.changed_at DESC
");
$stmt->execute($params);
$history = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Historia zmian oceny</h1>
</div>

<div class="card" style="margin-bottom:1rem">
    <div class="card-body">
        <form method="get" style="display:flex;gap:.8rem;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="flex:1;min-width:160px;margin:0">
                <label>Uczeń</label>
                <select name="student" class="form-control">
                    <option value="">Wszyscy uczniowie</option>
                    <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $filterStudent === $s['id'] ? 'selected' : '' ?>>
                        <?= e($s['last_name'] . ', ' . $s['first_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex:1;min-width:160px;margin:0">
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
            <div class="form-group" style="min-width:130px;margin:0">
                <label>Status</label>
                <select name="action_filter" class="form-control">
                    <option value="">Wszystkie statusy</option>
                    <option value="add"    <?= $filterAction === 'add'    ? 'selected' : '' ?>>Dodana</option>
                    <option value="modify" <?= $filterAction === 'modify' ? 'selected' : '' ?>>Zmodifikowana</option>
                    <option value="delete" <?= $filterAction === 'delete' ? 'selected' : '' ?>>Usunięta</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Filtruj</button>
            <?php if ($filterStudent || $filterSubject || $filterAction): ?>
                <a href="history.php" class="btn btn-secondary">✕ Wyczyść</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Historia (<?= count($history) ?> wpisów)</h2></div>
    <div class="card-body" style="padding:0">
    <div class="table-responsive">
    <table>
        <thead><tr><th>#</th><th>Data</th><th>Uczeń</th><th>Przedmiot</th><th>Status</th><th>Stara Ocena</th><th>Nowa Ocena</th><th>Zmieniona przez</th></tr></thead>
        <tbody>
        <?php if (empty($history)): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:2rem">Brak historii dla wpisu.</td></tr>
        <?php else: ?>
        <?php foreach ($history as $i => $h): ?>
        <?php
            $actionBadge = match($h['action']) {
                'add'    => '<span class="badge badge-success">Added</span>',
                'modify' => '<span class="badge" style="background:#d97706;color:#fff">Modified</span>',
                'delete' => '<span class="badge badge-danger">Deleted</span>',
                default  => e($h['action']),
            };
        ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e(date('Y-m-d H:i', strtotime($h['changed_at']))) ?></td>
            <td><?= e($h['student_name']) ?></td>
            <td><?= e($h['subject']) ?></td>
            <td><?= $actionBadge ?></td>
            <td><?= $h['old_grade'] !== null ? formatGrade((float)$h['old_grade']) : '–' ?></td>
            <td><?= $h['new_grade'] !== null ? formatGrade((float)$h['new_grade']) : '–' ?></td>
            <td><?= e($h['changed_by_name']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
