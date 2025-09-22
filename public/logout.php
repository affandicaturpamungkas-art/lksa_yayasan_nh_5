<?php
// Mulai sesi jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hancurkan semua data sesi
session_destroy();

// Hapus semua variabel sesi
$_SESSION = array();

// Arahkan pengguna kembali ke halaman login
header("Location: index.php");
exit;
?>