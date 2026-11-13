<?php
/**
 * Logout Handler
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
 */
require_once __DIR__ . '/koneksi.php';

// Hapus semua data sesi
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect ke login.php
header("Location: login.php?msg=logged_out");
exit;

