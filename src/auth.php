<?php
// Session helpers for login state.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function require_login(): void {
    if (current_user_id() === null) {
        header('Location: login.php');
        exit;
    }
}

// Escape text before printing it into HTML (prevents XSS).
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// One-time message shown on the next page load.
function flash(string $message): void {
    $_SESSION['flash'] = $message;
}
