<?php
// Set zona waktu ke WIB (Asia/Jakarta)
date_default_timezone_set('Asia/Jakarta');

// Base URL proyek (sesuaikan jika nama folder di htdocs berbeda)
define('BASE_URL', 'http://localhost/smart-warung');

// Mulai session hanya jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}