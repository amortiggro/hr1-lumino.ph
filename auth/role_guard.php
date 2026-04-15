<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireRole($roles = [])
{
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $roles)) {
        header("Location: ../index.php");
        exit();
    }
}

$conn = $pdo->open();