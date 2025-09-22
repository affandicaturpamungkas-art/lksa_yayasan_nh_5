<?php
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

$nama_user = $_SESSION['nama_user'];
$role = $_SESSION['role'];
$id_lksa = $_SESSION['id_lksa'];

// Logika untuk mengambil 5 donasi terbaru
$stmt_donasi = $conn->prepare("SELECT s.*, d.Nama_Donatur, u.`Nama User` FROM sumbangan s JOIN donatur d ON s.ID_donatur = d.ID_donatur JOIN user u ON s.ID_user = u.Id_user WHERE s.ID_LKSA = ? ORDER BY s.Tgl DESC LIMIT 5");
$stmt_donasi->bind_param("s", $id_lksa);
$stmt_donasi->execute();
$result_donasi = $stmt_donasi->get_result();
$stmt_donasi->close();

$total_donatur = 0;
$total_donasi_bulan = 0;
$total_donasi_tahun = 0;
$total_kotak_amal = 0;
$total_dana_ka = 0;

$stmt_donatur_count = $conn->prepare("SELECT COUNT(*) AS total_donatur FROM Donatur WHERE ID_LKSA = ?");
$stmt_donatur_count->bind_param("s", $id_lksa);
$stmt_donatur_count->execute();
$result_donatur_count = $stmt_donatur_count->get_result();
if ($result_donatur_count) {
    $total_donatur = $result_donatur_count->fetch_assoc()['total_donatur'];
}
$stmt_donatur_count->close();

$bulan_ini = date('Y-m');
$stmt_bulan_ini = $conn->prepare("SELECT SUM(`Zakat Profesi` + `Zakat Maal` + Infaq + Sedekah + Fidyah) AS total_donasi_bulan FROM sumbangan WHERE Tgl LIKE CONCAT(?, '%') AND ID_LKSA = ?");
$stmt_bulan_ini->bind_param("ss", $bulan_ini, $id_lksa);
$stmt_bulan_ini->execute();
$result_bulan_ini = $stmt_bulan_ini->get_result();
if ($result_bulan_ini) {
    $total_donasi_bulan = $result_bulan_ini->fetch_assoc()['total_donasi_bulan'] ?? 0;
}
$stmt_bulan_ini->close();

$tahun_ini = date('Y');
$stmt_tahun_ini = $conn->prepare("SELECT SUM(`Zakat Profesi` + `Zakat Maal` + Infaq + Sedekah + Fidyah) AS total_donasi_tahun FROM sumbangan WHERE Tgl LIKE CONCAT(?, '%') AND ID_LKSA = ?");
$stmt_tahun_ini->bind_param("ss", $tahun_ini, $id_lksa);
$stmt_tahun_ini->execute();
$result_tahun_ini = $stmt_tahun_ini->get_result();
if ($result_tahun_ini) {
    $total_donasi_tahun = $result_tahun_ini->fetch_assoc()['total_donasi_tahun'] ?? 0;
}
$stmt_tahun_ini->close();

$stmt_kotak_amal_count = $conn->prepare("SELECT COUNT(*) AS total_kotak_amal FROM `Kotak Amal` WHERE ID_LKSA = ?");
$stmt_kotak_amal_count->bind_param("s", $id_lksa);
$stmt_kotak_amal_count->execute();
$result_kotak_amal_count = $stmt_kotak_amal_count->get_result();
if ($result_kotak_amal_count) {
    $total_kotak_amal = $result_kotak_amal_count->fetch_assoc()['total_kotak_amal'] ?? 0;
}
$stmt_kotak_amal_count->close();

$stmt_dana_ka = $conn->prepare("SELECT SUM(JmlUang) AS total_dana_ka FROM `Dana Kotak Amal` WHERE Tgl_Ambil LIKE CONCAT(?, '%') AND ID_LKSA = ?");
$stmt_dana_ka->bind_param("ss", $bulan_ini, $id_lksa);
$stmt_dana_ka->execute();
$result_dana_ka = $stmt_dana_ka->get_result();
if ($result_dana_ka) {
    $total_dana_ka = $result_dana_ka->fetch_assoc()['total_dana_ka'] ?? 0;
}
$stmt_dana_ka->close();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>Admin Panel</h3>
        </div>
        <ul class="sidebar-menu">
            <li class="active"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="donatur.php"><i class="fas fa-users"></i> Manajemen Donatur</a></li>
            <li><a href="donasi.php"><i class="fas fa-donate"></i> Sumbangan</a></li>
            <li><a href="daftar_sumbangan.php"><i class="fas fa-chart-bar"></i> Pelaporan Sumbangan</a></li>
            <li><a href="verifikasi.php"><i class="fas fa-check-double"></i> Verifikasi Sumbangan</a></li>
            <li><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
            <li><a href="kelola_user.php"><i class="fas fa-user-cog"></i> Manajemen Pengguna</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Dashboard</h1>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($nama_user); ?></span>
                <a href="logout.php" class="logout-button"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <section class="stat-cards">
            <div class="stat-card">
                <i class="icon fas fa-dollar-sign"></i>
                <div class="info">
                    <h4>Rp <?php echo number_format($total_donasi_bulan, 0, ',', '.'); ?></h4>
                    <p>Donasi Bulan Ini</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="icon fas fa-dollar-sign"></i>
                <div class="info">
                    <h4>Rp <?php echo number_format($total_donasi_tahun, 0, ',', '.'); ?></h4>
                    <p>Donasi Tahun Ini</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="icon fas fa-users"></i>
                <div class="info">
                    <h4><?php echo number_format($total_donatur, 0, ',', '.'); ?></h4>
                    <p>Total Donatur</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="icon fas fa-box"></i>
                <div class="info">
                    <h4><?php echo number_format($total_kotak_amal, 0, ',', '.'); ?></h4>
                    <p>Kotak Amal Aktif</p>
                </div>
            </div>
        </section>

        <section class="latest-donations">
            <div class="card">
                <h3>Donasi Terbaru</h3>
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background-color: #f2f2f2;">
                            <th style="padding: 10px; text-align: left;">Donatur</th>
                            <th style="padding: 10px; text-align: left;">Tanggal</th>
                            <th style="padding: 10px; text-align: left;">Jenis</th>
                            <th style="padding: 10px; text-align: right;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_donasi && $result_donasi->num_rows > 0): ?>
                            <?php while($donasi = $result_donasi->fetch_assoc()): ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($donasi['Nama_Donatur']); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo date('d-m-Y', strtotime($donasi['Tgl'])); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;">
                                        <?php
                                            $jenis_sumbangan = [];
                                            if ($donasi['Zakat Profesi'] > 0) $jenis_sumbangan[] = "Zakat Profesi";
                                            if ($donasi['Zakat Maal'] > 0) $jenis_sumbangan[] = "Zakat Maal";
                                            if ($donasi['Infaq'] > 0) $jenis_sumbangan[] = "Infaq";
                                            if ($donasi['Sedekah'] > 0) $jenis_sumbangan[] = "Sedekah";
                                            echo implode(", ", $jenis_sumbangan);
                                        ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right;">
                                        Rp <?php echo number_format(
                                            $donasi['Zakat Profesi'] + 
                                            $donasi['Zakat Maal'] + 
                                            $donasi['Infaq'] + 
                                            $donasi['Sedekah'] + 
                                            $donasi['Fidyah'], 0, ',', '.'); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 20px;">Belum ada donasi yang tercatat.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>