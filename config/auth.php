<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']);
}

function currentAdmin(): ?array {
    if (!isAdminLoggedIn()) return null;
    return [
        'id'       => (int)$_SESSION['admin_id'],
        'name'     => $_SESSION['admin_name'] ?? 'Administrator',
        'username' => $_SESSION['admin_username'] ?? 'admin',
    ];
}

function requireAdminAuth(): void {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}
