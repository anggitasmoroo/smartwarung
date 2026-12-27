<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireRole($allowedRoles = []) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }
    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
        http_response_code(403);
        die("Akses ditolak: Anda tidak memiliki izin untuk halaman ini.");
    }
}

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp' . number_format($angka, 0, ',', '.');
}