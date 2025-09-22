<?php
// 1. Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Inisialisasi variabel untuk pesan dan kontrol
$error_message = '';
$success_message = '';
$role = $_SESSION['role'];
$id_lksa = $_SESSION['id_lksa'];

// Cek apakah data donatur untuk user ini sudah ada
$stmt_donatur = $conn->prepare("SELECT * FROM donatur WHERE Nama_Donatur = ? AND ID_LKSA = ?");
$stmt_donatur->bind_param("ss", $_SESSION['nama_user'], $id_lksa);
$stmt_donatur->execute();
$result_donatur = $stmt_donatur->get_result();

$donatur_data_exists = ($result_donatur->num_rows > 0);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>User Panel</h3>
        </div>
        <ul class="sidebar-menu">
            <li class="active"><a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <?php if (!$donatur_data_exists): ?>
                <li><a href="donatur.php"><i class="fas fa-user-circle"></i> Lengkapi Data Donatur</a></li>
            <?php else: ?>
                <li><a href="donasi.php"><i class="fas fa-donate"></i> Buat Sumbangan</a></li>
            <?php endif; ?>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Dashboard User</h1>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['nama_user']); ?></span>
                <a href="logout.php" class="logout-button"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <div class="dashboard-card">
            <?php if (!$donatur_data_exists): ?>
                <h2>Selamat Datang!</h2>
                <p>Silakan lengkapi data donatur Anda untuk bisa melakukan sumbangan.</p>
                <a href="donatur.php" class="button">Lengkapi Data Donatur</a>
            <?php else: ?>
                <h2>Selamat Datang Kembali!</h2>
                <p>Terima kasih telah melengkapi data donatur Anda. Sekarang Anda sudah bisa melakukan sumbangan.</p>
                <a href="donasi.php" class="button">Buat Sumbangan</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>