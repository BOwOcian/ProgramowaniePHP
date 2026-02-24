<?php

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function validateRequired(array $data, array $fields): array {
    $errors = [];
    foreach ($fields as $field => $label) {
        if (empty($data[$field]) || trim($data[$field]) === '') {
            $errors[] = "Pole \"{$label}\" jest wymagane.";
        }
    }
    return $errors;
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword(string $password): array {
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = 'Hasło musi posiadać przynajmniej 8 znaków.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Hasło musi posiadać przynajmniej jedną wielką literę.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Hasło musi posiadać przynajmniej jedną małą literę.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Hasło musi zawierać przynajmniej jedną cyfrę.';
    }
    return $errors;
}

function formatGrade(float $grade): string {
    return number_format($grade, 1);
}

function getRoleLabel(string $role): string {
    return match($role) {
        'admin'   => 'Administrator',
        'teacher' => 'Teacher',
        'student' => 'Student',
        default   => $role,
    };
}

function getStudents(): array {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, first_name, last_name, username FROM users WHERE role = 'student' ORDER BY last_name, first_name");
    return $stmt->fetchAll();
}

function getSubjects(): array {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, name FROM subjects ORDER BY name");
    return $stmt->fetchAll();
}

function getUserById(int $id): ?array {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, username, email, role, first_name, last_name, created_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    return $user ?: null;
}
