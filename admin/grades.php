<?php
session_start();
define('BASE_URL', '..');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$errors = [];
$pageTitle = 'Zarządzanie ocenami – Dziennik Elektroniczny';

$students = getStudents();
$subjects = getSubjects();
$currentUser = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $student_id = (int)($_POST['student_id'] ?? 0);
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $grade_val  = trim($_POST['grade'] ?? '');
    $comment    = trim($_POST['comment'] ?? '');
    $grade_id   = (int)($_POST['grade_id'] ?? 0);

    if ($student_id <= 0) { $errors[] = 'Wybierz ucznia.'; }
    if ($subject_id <= 0) { $errors[] = 'Wybierz przedmiot.'; }
    if ($grade_val === '') { $errors[] = 'Ocena jest wymagana.'; }
    if (!is_numeric($grade_val) || (float)$grade_val < 1 || (float)$grade_val > 6) {
        $errors[] = 'Ocena musi być od 1 do 6.';
    }

    if (empty($errors)) {
        $grade_val = (float)$grade_val;
        if ($action === 'add') {
            $stmt = $pdo->prepare(
                "INSERT INTO grades (student_id, teacher_id, subject_id, grade, comment) VALUES (?,?,?,?,?)"
            );
            $stmt->execute([$student_id, $currentUser['id'], $subject_id, $grade_val, $comment]);
            $newId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO grade_history (grade_id, student_id, teacher_id, subject_id, old_grade, new_grade, old_comment, new_comment, action, changed_by)
                 VALUES (?,?,?,?,NULL,?,NULL,?,'add',?)"
            );
            $stmt->execute([$newId, $student_id, $currentUser['id'], $subject_id, $grade_val, $comment, $currentUser['id']]);

            setFlash('success', 'Poprawnie dodano ocenę.');
        } elseif ($action === 'edit' && $grade_id > 0) {
            $stmtOld = $pdo->prepare("SELECT * FROM grades WHERE id = ?");
            $stmtOld->execute([$grade_id]);
            $oldGrade = $stmtOld->fetch();

            $stmt = $pdo->prepare(
                "UPDATE grades SET student_id=?, subject_id=?, grade=?, comment=?, teacher_id=? WHERE id=?"
            );
            $stmt->execute([$student_id, $subject_id, $grade_val, $comment, $currentUser['id'], $grade_id]);

            if ($oldGrade) {
                $stmt = $pdo->prepare(
                    "INSERT INTO grade_history (grade_id, student_id, teacher_id, subject_id, old_grade, new_grade, old_comment, new_comment, action, changed_by)
                     VALUES (?,?,?,?,?,?,?,?,'modify',?)"
                );
                $stmt->execute([
                    $grade_id, $student_id, $currentUser['id'], $subject_id,
                    $oldGrade['grade'], $grade_val,
                    $oldGrade['comment'], $comment,
                    $currentUser['id']
                ]);
            }
            setFlash('success', 'Poprawnie dodano ocenę.');
        }
        header('Location: grades.php');
        exit;
    }
}

if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmtDel = $pdo->prepare("SELECT * FROM grades WHERE id = ?");
    $stmtDel->execute([$del_id]);
    $delGrade = $stmtDel->fetch();
    if ($delGrade) {
        $stmt = $pdo->prepare(
            "INSERT INTO grade_history (grade_id, student_id, teacher_id, subject_id, old_grade, new_grade, old_comment, new_comment, action, changed_by)
             VALUES (?,?,?,?,?,NULL,?,NULL,'delete',?)"
        );
        $stmt->execute([
            $del_id, $delGrade['student_id'], $delGrade['teacher_id'],
            $delGrade['subject_id'], $delGrade['grade'], $delGrade['comment'], $currentUser['id']
        ]);
        $pdo->prepare("DELETE FROM grades WHERE id = ?")->execute([$del_id]);
        setFlash('success', 'Usunięto ocenę.');
    }
    header('Location: grades.php');
    exit;
}

$editGrade = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM grades WHERE id = ?");
    $stmt->execute([$edit_id]);
    $editGrade = $stmt->fetch() ?: null;
}

$filterStudent = (int)($_GET['student'] ?? 0);
$filterSubject = (int)($_GET['subject'] ?? 0);

$where = [];
$params = [];
if ($filterStudent > 0) { $where[] = "g.student_id = ?"; $params[] = $filterStudent; }
if ($filterSubject > 0) { $where[] = "g.subject_id = ?"; $params[] = $filterSubject; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT g.id, g.grade, g.comment, g.created_at, g.updated_at,
           s.name AS subject, s.id AS subject_id,
           CONCAT(st.first_name,' ',st.last_name) AS student_name, st.id AS student_id,
           CONCAT(t.first_name,' ',t.last_name) AS teacher_name
    FROM grades g
    JOIN subjects s  ON s.id  = g.subject_id
    JOIN users    st ON st.id = g.student_id
    JOIN users    t  ON t.id  = g.teacher_id
    $whereSql
    ORDER BY st.last_name, st.first_name, s.name
");
$stmt->execute($params);
$grades = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Zarządzanie ocenami</h1>
</div>

<div class="card" style="margin-bottom:1.5rem">
    <div class="card-header">
        <h2><?= $editGrade ? '✏️ Edytuj ocenę' : '➕ Dodaj ocenę' ?></h2>
        <?php if ($editGrade): ?>
            <a href="grades.php" class="btn btn-sm btn-secondary">Anuluj edycję</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
        <div class="form-errors">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
        <form method="post" novalidate>
            <input type="hidden" name="action" value="<?= $editGrade ? 'edit' : 'add' ?>">
            <?php if ($editGrade): ?><input type="hidden" name="grade_id" value="<?= $editGrade['id'] ?>"><?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr 2fr auto;gap:.8rem;align-items:end;flex-wrap:wrap">
                <div class="form-group" style="margin:0">
                    <label>Uczeń <span style="color:red">*</span></label>
                    <select name="student_id" class="form-control" required>
                        <option value="">-- Wybierz --</option>
                        <?php foreach ($students as $s): ?>
                        <option value="<?= $s['id'] ?>"
                            <?= ((int)($_POST['student_id'] ?? $editGrade['student_id'] ?? 0) === $s['id']) ? 'selected' : '' ?>>
                            <?= e($s['last_name'] . ', ' . $s['first_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0">
                    <label>Przedmiot <span style="color:red">*</span></label>
                    <select name="subject_id" class="form-control" required>
                        <option value="">-- Wybierz --</option>
                        <?php foreach ($subjects as $sub): ?>
                        <option value="<?= $sub['id'] ?>"
                            <?= ((int)($_POST['subject_id'] ?? $editGrade['subject_id'] ?? 0) === $sub['id']) ? 'selected' : '' ?>>
                            <?= e($sub['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0">
                    <label>Ocena (1–6) <span style="color:red">*</span></label>
                    <input type="number" name="grade" class="form-control" min="1" max="6" step="0.5"
                           value="<?= e($_POST['grade'] ?? ($editGrade ? $editGrade['grade'] : '')) ?>" required>
                </div>
                <div class="form-group" style="margin:0">
                    <label>Komentarz</label>
                    <input type="text" name="comment" class="form-control"
                           value="<?= e($_POST['comment'] ?? ($editGrade ? $editGrade['comment'] : '')) ?>">
                </div>
                <div>
                    <button type="submit" class="btn <?= $editGrade ? 'btn-warning' : 'btn-success' ?>">
                        <?= $editGrade ? '💾 Zapisz' : '➕ Dodaj' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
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
            <button type="submit" class="btn btn-primary">🔍 Filtruj</button>
            <?php if ($filterStudent || $filterSubject): ?>
                <a href="grades.php" class="btn btn-secondary">✕ Wyczyść</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Oceny (<?= count($grades) ?>)</h2></div>
    <div class="card-body" style="padding:0">
        <div class="table-responsive">
        <table>
            <thead><tr><th>#</th><th>Uczeń</th><th>Przedmiot</th><th>Ocena</th><th>Nauczyciel</th><th>Data</th><th>Komentarz</th><th>Akcje</th></tr></thead>
            <tbody>
            <?php if (empty($grades)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:2rem">Nie znaleziono ocen.</td></tr>
            <?php else: ?>
            <?php foreach ($grades as $i => $g): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($g['student_name']) ?></td>
                <td><?= e($g['subject']) ?></td>
                <td><strong><?= formatGrade((float)$g['grade']) ?></strong></td>
                <td><?= e($g['teacher_name']) ?></td>
                <td><?= e(date('Y-m-d', strtotime($g['created_at']))) ?></td>
                <td><?= e($g['comment'] ?? '') ?></td>
                <td>
                    <div class="actions">
                        <a href="grades.php?edit=<?= $g['id'] ?>" class="btn btn-sm btn-warning">Edytuj</a>
                        <a href="grades.php?delete=<?= $g['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this grade?')">Usuń</a>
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
