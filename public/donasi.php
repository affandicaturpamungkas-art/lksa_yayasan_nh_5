<?php
// 1. Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

$donatur_id = null;
$donatur_data = null;
$error_message = '';
$success_message = '';
$id_lksa = $_SESSION['id_lksa'];
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Cek apakah data donatur sudah ada untuk user yang login
$stmt_check_donatur = $conn->prepare("SELECT ID_donatur FROM donatur WHERE Nama_Donatur = ? AND ID_LKSA = ?");
$stmt_check_donatur->bind_param("ss", $_SESSION['nama_user'], $id_lksa);
$stmt_check_donatur->execute();
$result_check_donatur = $stmt_check_donatur->get_result();
$donatur_data_exists = ($result_check_donatur->num_rows > 0);
$stmt_check_donatur->close();

// 2. Ambil data Donatur dari URL (menggunakan $_GET)
if (isset($_GET['donatur_id'])) {
    $donatur_id = $_GET['donatur_id'];

    // Ambil data donatur dari database berdasarkan ID
    // Jika peran Admin atau Pimpinan, tidak perlu filter ID_LKSA
    if ($role === 'Admin' || $role === 'Pimpinan') {
        $stmt = $conn->prepare("SELECT * FROM donatur WHERE ID_donatur = ?");
        $stmt->bind_param("s", $donatur_id);
    } else {
        $stmt = $conn->prepare("SELECT * FROM donatur WHERE ID_donatur = ? AND ID_LKSA = ?");
        $stmt->bind_param("ss", $donatur_id, $id_lksa);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $donatur_data = $result->fetch_assoc();
    } else {
        $error_message = "Donatur tidak ditemukan. Silakan kembali ke halaman donatur.";
    }
    $stmt->close();
} else {
    // Jika tidak ada ID donatur, cari berdasarkan Nama User yang login jika perannya bukan Admin/Pimpinan
    if ($role !== 'Admin' && $role !== 'Pimpinan') {
        $nama_user = $_SESSION['nama_user'];
        $stmt = $conn->prepare("SELECT * FROM donatur WHERE Nama_Donatur = ? AND ID_LKSA = ?");
        $stmt->bind_param("ss", $nama_user, $id_lksa);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $donatur_data = $result->fetch_assoc();
            $donatur_id = $donatur_data['ID_donatur'];
        } else {
            $error_message = "Anda belum melengkapi data donatur. Silakan lengkapi data Anda terlebih dahulu.";
        }
        $stmt->close();
    } else {
        $error_message = "ID Donatur tidak valid. Silakan mulai dari halaman donatur.";
    }
}

// 3. Logika untuk menyimpan data Sumbangan (sesuai 'Sumbangan' di flowchart)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_sumbangan'])) {
    $id_user = $_SESSION['user_id'];
    $donatur_id = $_POST['donatur_id'];
    $zakat_profesi = $_POST['zakat_profesi'] ?: 0;
    $zakat_maal = $_POST['zakat_maal'] ?: 0;
    $infaq = $_POST['infaq'] ?: 0;
    $sedekah = $_POST['sedekah'] ?: 0;
    $fidyah = $_POST['fidyah'] ?: 0;
    $natura = $_POST['natura'] ?: null;
    $tanggal = date('Y-m-d H:i:s');
    
    // Generate ID Kwitansi sesuai format
    $tanggal_kwitansi = date('Ymd');
    $sql_last_id = "SELECT MAX(SUBSTRING(`ID_Kwitansi_ZIS`, -3)) AS last_num FROM `sumbangan` WHERE `ID_Kwitansi_ZIS` LIKE 'KWZIS_{$tanggal_kwitansi}%'";
    $result_last_id = $conn->query($sql_last_id);
    $row_last_id = $result_last_id->fetch_assoc();
    $last_num = $row_last_id['last_num'] ?? 0;
    $new_num = $last_num + 1;
    $new_id_formatted = sprintf('%03d', $new_num);
    $new_id_kwitansi = 'KWZIS_' . $tanggal_kwitansi . '_' . $new_id_formatted;


    // Masukkan data sumbangan ke tabel 'sumbangan'
    $stmt = $conn->prepare("INSERT INTO sumbangan (`ID_Kwitansi_ZIS`, `ID_user`, `ID_LKSA`, `ID_donatur`, `Zakat Profesi`, `Zakat Maal`, `Infaq`, `Sedekah`, `Fidyah`, `Natura`, `Tgl`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssssddddsss", $new_id_kwitansi, $id_user, $id_lksa, $donatur_id, $zakat_profesi, $zakat_maal, $infaq, $sedekah, $fidyah, $natura, $tanggal);
        if ($stmt->execute()) {
            $success_message = "Sumbangan berhasil dicatat. ID Kwitansi ZIS: " . $new_id_kwitansi . ".";
            
            header("Location: kwitansi.php?kwitansi_id=" . $new_id_kwitansi);
            exit();
        } else {
            $error_message = "Terjadi kesalahan saat mencatat sumbangan: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Terjadi kesalahan pada kueri: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pencatatan Sumbangan</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <div class="sidebar-header">
            <h3><?php echo ($role === 'Admin' || $role === 'Pimpinan') ? 'Admin Panel' : 'User Panel'; ?></h3>
        </div>
        <ul class="sidebar-menu">
            <?php if ($role === 'Admin' || $role === 'Pimpinan'): ?>
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="donatur.php"><i class="fas fa-users"></i> Manajemen Donatur</a></li>
                <li class="active"><a href="donasi.php"><i class="fas fa-donate"></i> Sumbangan</a></li>
                <li><a href="daftar_sumbangan.php"><i class="fas fa-chart-bar"></i> Pelaporan Sumbangan</a></li>
                <li><a href="verifikasi.php"><i class="fas fa-check-double"></i> Verifikasi Sumbangan</a></li>
                <li><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
                <li><a href="kelola_user.php"><i class="fas fa-user-cog"></i> Manajemen Pengguna</a></li>
            <?php else: ?>
                <li><a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <?php if (!$donatur_data_exists): ?>
                    <li><a href="donatur.php"><i class="fas fa-user-circle"></i> Lengkapi Data Donatur</a></li>
                <?php else: ?>
                    <li class="active"><a href="donasi.php"><i class="fas fa-donate"></i> Buat Sumbangan</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Pencatatan Sumbangan</h1>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['nama_user']); ?></span>
                <a href="logout.php" class="logout-button"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <?php if ($success_message): ?>
            <p class="success-message"><?php echo $success_message; ?></p>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <p class="error-message"><?php echo $error_message; ?></p>
        <?php endif; ?>

        <?php if ($donatur_data): ?>
            <div class="donasi-form-container">
                <h3>Informasi Donatur</h3>
                <div class="donasi-info-display">
                    <p><strong>Nama Donatur:</strong> <?php echo htmlspecialchars($donatur_data['Nama_Donatur']); ?></p>
                    <p><strong>Nomor WA:</strong> <?php echo htmlspecialchars($donatur_data['NO_WA']); ?></p>
                    <?php if ($role === 'Admin' || $role === 'Pimpinan'): ?>
                        <a href="donatur.php" class="button-action button-sm">Ganti Donatur</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="donasi-form-container">
                <h3>Formulir Sumbangan ZIS</h3>
                <form action="donasi.php" method="POST">
                    <input type="hidden" name="donatur_id" value="<?php echo htmlspecialchars($donatur_id); ?>">
                    <div class="form-group">
                        <label for="zakat_profesi">Zakat Profesi:</label>
                        <input type="number" id="zakat_profesi" name="zakat_profesi" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label for="zakat_maal">Zakat Maal:</label>
                        <input type="number" id="zakat_maal" name="zakat_maal" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label for="infaq">Infaq:</label>
                        <input type="number" id="infaq" name="infaq" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label for="sedekah">Sedekah:</label>
                        <input type="number" id="sedekah" name="sedekah" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label for="fidyah">Fidyah:</label>
                        <input type="number" id="fidyah" name="fidyah" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label for="natura">Natura:</label>
                        <input type="text" id="natura" name="natura" placeholder="Deskripsi barang">
                    </div>
                    <button type="submit" name="submit_sumbangan">Simpan Sumbangan</button>
                </form>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>