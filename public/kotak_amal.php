<?php
// Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Ambil ID LKSA dari sesi
$id_lksa = $_SESSION['id_lksa'];

// Inisialisasi variabel untuk pesan
$message = '';
$error_message = '';
$action = $_GET['action'] ?? 'list';

// Logika untuk menyimpan data Kotak Amal baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_kotak_amal'])) {
    $nama_toko = $_POST['nama_toko'];
    $alamat_toko = $_POST['alamat_toko'];
    $nama_pemilik = $_POST['nama_pemilik'];
    $wa_pemilik = $_POST['wa_pemilik'];
    $email = $_POST['email'];
    $jadwal_pengambilan = $_POST['jadwal_pengambilan'];
    $keterangan = $_POST['keterangan'];

    // ID unik otomatis
    $id_kotak_amal = 'KA_LKSA_NH_' . date('YmdHis') . '_' . rand(100, 999);

    $stmt = $conn->prepare("INSERT INTO `Kotak Amal` (ID_KotakAmal, ID_LKSA, `Nama Toko`, `Alamat Toko`, `Nama Pemilik`, `WA Pemilik`, Email, `Jadwal Pengambilan`, Ket) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssss", $id_kotak_amal, $id_lksa, $nama_toko, $alamat_toko, $nama_pemilik, $wa_pemilik, $email, $jadwal_pengambilan, $keterangan);
    
    if ($stmt->execute()) {
        $message = "Kotak Amal di " . $nama_toko . " berhasil didaftarkan.";
    } else {
        $error_message = "Terjadi kesalahan saat mendaftarkan Kotak Amal: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Kotak Amal</title>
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
            <li><a href="daftar_sumbangan.php"><i class="fas fa-chart-bar"></i> Pelaporan Sumbangan</a></li>
            <li><a href="verifikasi.php"><i class="fas fa-check-double"></i> Verifikasi Sumbangan</a></li>
            <li class="active"><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
            <li><a href="kelola_user.php"><i class="fas fa-user-cog"></i> Manajemen Pengguna</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Manajemen Kotak Amal</h1>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['nama_user']); ?></span>
                <a href="logout.php" class="logout-button"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <?php if ($message): ?>
            <p class="success-message"><?php echo $message; ?></p>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <p class="error-message"><?php echo $error_message; ?></p>
        <?php endif; ?>
        
        <div class="tab-menu-container">
            <a href="kotak_amal.php?action=list" class="tab-menu-item <?php echo ($action == 'list') ? 'active' : ''; ?>">Daftar Kotak Amal</a>
            <a href="kotak_amal.php?action=input" class="tab-menu-item <?php echo ($action == 'input') ? 'active' : ''; ?>">Input Kotak Amal Baru</a>
        </div>
        
        <?php if ($action == 'list'): ?>
            <div class="donatur-content-box">
                <h3>Daftar Kotak Amal</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Kotak Amal</th>
                            <th>Nama Toko</th>
                            <th>Alamat Toko</th>
                            <th>Nama Pemilik</th>
                            <th>Jadwal Pengambilan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Ambil semua data kotak amal dari database
                        $stmt = $conn->prepare("SELECT `ID_KotakAmal`, `Nama Toko`, `Alamat Toko`, `Nama Pemilik`, `Jadwal Pengambilan` FROM `Kotak Amal` WHERE ID_LKSA = ?");
                        $stmt->bind_param("s", $id_lksa);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();

                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['ID_KotakAmal']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['Nama Toko']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['Alamat Toko']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['Nama Pemilik']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['Jadwal Pengambilan']) . "</td>";
                                echo "<td><a href='catat_dana_kotak_amal.php?id=" . $row['ID_KotakAmal'] . "' class='button-action button-sm'>Catat Dana</a></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6'>Belum ada Kotak Amal yang terdaftar.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="donatur-content-box">
                <h3>Daftar Kotak Amal Baru</h3>
                <form action="kotak_amal.php" method="POST">
                    <div class="form-group">
                        <label for="nama_toko">Nama Toko:</label>
                        <input type="text" id="nama_toko" name="nama_toko" required>
                    </div>
                    <div class="form-group">
                        <label for="alamat_toko">Alamat Toko:</label>
                        <textarea id="alamat_toko" name="alamat_toko"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="nama_pemilik">Nama Pemilik:</label>
                        <input type="text" id="nama_pemilik" name="nama_pemilik">
                    </div>
                    <div class="form-group">
                        <label for="wa_pemilik">Nomor WA Pemilik:</label>
                        <input type="text" id="wa_pemilik" name="wa_pemilik">
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email">
                    </div>
                    <div class="form-group">
                        <label for="jadwal_pengambilan">Jadwal Pengambilan:</label>
                        <input type="text" id="jadwal_pengambilan" name="jadwal_pengambilan">
                    </div>
                    <div class="form-group">
                        <label for="keterangan">Keterangan:</label>
                        <textarea id="keterangan" name="keterangan"></textarea>
                    </div>
                    <button type="submit" name="submit_kotak_amal">Daftarkan Kotak Amal</button>
                </form>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>