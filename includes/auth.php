<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/gradebook/index.php');
        exit;
    }
}


function requireRole(string|array $roles): void {
    requireLogin();
    $roles = (array)$roles;
    if (!in_array($_SESSION['user_role'], $roles, true)) {
        header('Location: ' . BASE_URL . '/gradebook/index.php?error=access_denied');
        exit;
    }
}

function getCurrentUser(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'         => $_SESSION['user_id'],
        'username'   => $_SESSION['user_username'],
        'role'       => $_SESSION['user_role'],
        'first_name' => $_SESSION['user_first_name'],
        'last_name'  => $_SESSION['user_last_name'],
    ];
}

function hasRole(string $role): bool {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

function redirectByRole(string $role): void {
    switch ($role) {
        case 'admin':
            header('Location: ' . BASE_URL . '/gradebook/admin/index.php');
            break;
        case 'teacher':
            header('Location: ' . BASE_URL . '/gradebook/teacher/index.php');
            break;
        default:
            header('Location: ' . BASE_URL . '/gradebook/student/index.php');
            break;
    }
    exit;
}
