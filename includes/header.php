<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = getCurrentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dziennik Elektroniczny') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a href="<?= BASE_URL ?>/" class="site-logo"> Dziennik Elektroniczny</a>
        <?php if ($user): ?>
        <nav class="main-nav">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/index.php">Pulpit</a>
                <a href="<?= BASE_URL ?>/admin/users.php">Użytkownicy</a>
                <a href="<?= BASE_URL ?>/admin/grades.php">Oceny</a>
            <?php elseif ($user['role'] === 'teacher'): ?>
                <a href="<?= BASE_URL ?>/teacher/index.php">Pulpit</a>
                <a href="<?= BASE_URL ?>/teacher/grades.php">Oceny</a>
                <a href="<?= BASE_URL ?>/teacher/history.php">Historia</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/student/index.php">Pulpit</a>
                <a href="<?= BASE_URL ?>/student/grades.php">Moje oceny</a>
                <a href="<?= BASE_URL ?>/student/history.php">Historia</a>
            <?php endif; ?>
        </nav>
        <div class="user-info">
            <span class="user-name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></span>
            <span class="user-role badge badge-<?= e($user['role']) ?>"><?= e(getRoleLabel($user['role'])) ?></span>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline">Wyloguj</a>
        </div>
        <?php endif; ?>
    </div>
</header>
<main class="main-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>
