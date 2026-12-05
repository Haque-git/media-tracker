<?php
// Session helpers for login state.
session_start();

function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function require_login(): void {
    if (current_user_id() === null) {
        header('Location: login.php');
        exit;
    }
}