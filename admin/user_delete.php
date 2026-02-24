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

$currentUser = getCurrentUser();
if ($currentUser && $currentUser['id'] === $id) {
    setFlash('danger', 'Nie możesz usunąć własnego konta.');
    header('Location: users.php');
    exit;
}

$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
setFlash('success', "Użytkownik \"{$user['username']}\" został usunięty.");
header('Location: users.php');
exit;
