<?php
// auth/session.php – session helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_user_role(): string {
    return $_SESSION['role'] ?? '';
}

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /auth/login.php');
        exit();
    }
}

function require_role(string $role): void {
    require_login();
    if (current_user_role() !== $role) {
        // Redirect to appropriate dashboard or deny
        $role = current_user_role();
        switch ($role) {
            case 'admin':   header('Location: /admin/dashboard.php'); break;
            case 'teacher': header('Location: /teacher/dashboard.php'); break;
            case 'student': header('Location: /student/dashboard.php'); break;
            case 'parent':  header('Location: /parent/dashboard.php'); break;
            default:        header('Location: /auth/login.php');
        }
        exit();
    }
}

function current_user(): array {
    static $user = null;
    if ($user === null && is_logged_in()) {
        require_once __DIR__ . '/../config/db.php';
        global $pdo;
        $stmt = $pdo->prepare('SELECT id, name, email, role, avatar, bio FROM users WHERE id = ?');
        $stmt->execute([current_user_id()]);
        $user = $stmt->fetch() ?: [];
    }
    return $user ?? [];
}

function user_initials(): string {
    $name = current_user()['name'] ?? 'U';
    $parts = explode(' ', trim($name));
    $initials = '';
    foreach ($parts as $p) {
        if ($p) $initials .= strtoupper($p[0]);
    }
    return substr($initials, 0, 2);
}
