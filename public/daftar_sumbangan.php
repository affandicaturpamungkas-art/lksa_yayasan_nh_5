<?php
// Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Ambil semua data sumbangan dari database
// Menggunakan JOIN untuk mengambil nama Donatur dan User secara bersamaan
$sql = "SELECT s.*, d.Nama_Donatur, u.`Nama User` 
        FROM sumbangan s
        JOIN donatur d ON s.ID_donatur = d.ID_donatur
        JOIN user u ON s.ID_user = u.ID_user
        ORDER BY s.Tgl DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Semua Sumbangan</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>Admin Panel</h3>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="donatur.php"><i class="fas fa-users"></i> Manajemen Donatur</a></li>
            <li><a href="donasi.php"><i class="fas fa-donate"></i> Sumbangan</a></li>
            <li class="active"><a href="daftar_sumbangan.php"><i class="fas fa-chart-bar"></i> Pelaporan Sumbangan</a></li>
            <li><a href="verifikasi.php"><i class="fas fa-check-double"></i> Verifikasi Sumbangan</a></li>
            <li><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
            <li><a href="kelola_user.php"><i class="fas fa-user-cog"></i> Manajemen Pengguna</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Pelaporan Sumbangan</h1>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['nama_user']); ?></span>
                <a href="logout.php" class="logout-button"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <div class="donatur-content-box">
            <h3>Daftar Semua Sumbangan</h3>
            
            <?php if ($result && $result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Kwitansi</th>
                            <th>Nama Donatur</th>
                            <th>Tanggal</th>
                            <th>Jumlah Uang</th>
                            <th>Dicatat Oleh</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['ID_Kwitansi_ZIS']); ?></td>
                            <td><?php echo htmlspecialchars($row['Nama_Donatur']); ?></td>
                            <td><?php echo htmlspecialchars($row['Tgl']); ?></td>
                            <td>Rp <?php echo number_format($row['Zakat Profesi'] + $row['Zakat Maal'] + $row['Infaq'] + $row['Sedekah'] + $row['Fidyah'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($row['Nama User']); ?></td>
                            <td><?php echo htmlspecialchars(isset($row['status']) ? $row['status'] : ''); ?></td>
                            <td>
                                <a href="detail_sumbangan.php?id=<?php echo $row['ID_Kwitansi_ZIS']; ?>" class="button-action button-sm">Detail</a> | 
                                <a href="kwitansi.php?kwitansi_id=<?php echo $row['ID_Kwitansi_ZIS']; ?>" class="button-action button-sm button-edit">Cetak Kwitansi</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Belum ada data sumbangan yang tercatat.</p>
            <?php endif; ?>
        </div>

    </main>

</body>
</html>