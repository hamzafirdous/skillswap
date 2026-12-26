<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';

function isLoggedIn(): bool { return !empty($_SESSION['user_id']); }
function currentUserId(): ?int { return isLoggedIn() ? (int) $_SESSION['user_id'] : null; }
function isAdmin(): bool { return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin'; }
function requireLogin(): void { if (!isLoggedIn()) { header('Location: login.php'); exit; } }
function requireAdmin(): void { if (!isAdmin()) { header('Location: login.php'); exit; } }
