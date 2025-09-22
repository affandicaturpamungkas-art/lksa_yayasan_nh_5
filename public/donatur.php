<?php
// 1. Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Ambil ID LKSA dan peran dari sesi
$id_lksa = $_SESSION['id_lksa'];
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Inisialisasi variabel untuk pesan dan kontrol
$error_message = '';
$success_message = '';
$donatur_id_edit = null;
$data_donatur = [];
$search_keyword = $_GET['cari_donatur'] ?? '';
$search_term = $_GET['search_term'] ?? '';
$action = $_GET['action'] ?? 'list';

// Logika untuk menyimpan atau mengedit data Donatur
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_donatur'])) {
    $nama_donatur = $_POST['nama_donatur'];
    $no_wa = $_POST['no_wa'];
    $alamat_lengkap = $_POST['alamat_lengkap'];
    $email = $_POST['email'];
    $status_donatur = $_POST['status_donatur'];
    $tgl_rutinitas = $_POST['tgl_rutinitas'] ?? null;
    $keterangan = $_POST['keterangan'];
    $donatur_id_edit = $_POST['donatur_id_edit'] ?? null;

    if ($donatur_id_edit) {
        $stmt = $conn->prepare("UPDATE donatur SET Nama_Donatur = ?, NO_WA = ?, Alamat_Lengkap = ?, Email = ?, Status = ?, Tgl_Rutinitas = ?, Keterangan = ? WHERE ID_donatur = ? AND ID_LKSA = ?");
        if ($stmt === false) {
            $error_message = "Terjadi kesalahan SQL saat mengubah data: " . $conn->error;
        } else {
            $stmt->bind_param("sssssssss", $nama_donatur, $no_wa, $alamat_lengkap, $email, $status_donatur, $tgl_rutinitas, $keterangan, $donatur_id_edit, $id_lksa);
            if ($stmt->execute()) {
                $success_message = "Data donatur berhasil diubah.";
                // Redirect ke halaman donasi setelah update berhasil
                header("Location: donasi.php");
                exit();
            } else {
                $error_message = "Terjadi kesalahan saat mengubah data: " . $stmt->error;
            }
        }
    } else {
        // Logika untuk membuat ID donatur otomatis
        $tanggal_sekarang = date('Ymd');
        $id_prefix = 'LKSA_NH_' . $tanggal_sekarang;
        
        $sql_last_id = "SELECT MAX(CAST(SUBSTR(ID_donatur, -3) AS UNSIGNED)) AS last_num FROM donatur WHERE ID_donatur LIKE CONCAT(?, '%')";
        $stmt_last_id = $conn->prepare($sql_last_id);
        $stmt_last_id->bind_param("s", $id_prefix);
        $stmt_last_id->execute();
        $result_last_id = $stmt_last_id->get_result();
        $row_last_id = $result_last_id->fetch_assoc();
        $last_num = $row_last_id['last_num'] ?? 0;
        
        $new_num = $last_num + 1;
        $new_id_formatted = sprintf('%03d', $new_num);
        $new_id_donatur = $id_prefix . '_' . $new_id_formatted;
        
        $stmt = $conn->prepare("INSERT INTO donatur (ID_donatur, ID_LKSA, Nama_Donatur, NO_WA, Alamat_Lengkap, Email, Status, Tgl_Rutinitas, Keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt === false) {
             $error_message = "Terjadi kesalahan SQL saat menyimpan data: " . $conn->error;
        } else {
            $stmt->bind_param("sssssssss", $new_id_donatur, $id_lksa, $nama_donatur, $no_wa, $alamat_lengkap, $email, $status_donatur, $tgl_rutinitas, $keterangan);
            
            if ($stmt->execute()) {
                $success_message = "Data donatur baru berhasil disimpan.";
                header("Location: donasi.php?donatur_id=" . $new_id_donatur);
                exit();
            } else {
                $error_message = "Terjadi kesalahan saat menyimpan data: " . $stmt->error;
            }
        }
    }
} else {
    // Logika untuk mengambil data donatur yang akan diedit (untuk admin/pimpinan)
    if ($role === 'Admin' || $role === 'Pimpinan') {
        if (isset($_GET['edit_id'])) {
            $donatur_id_edit = $_GET['edit_id'];
            $stmt = $conn->prepare("SELECT * FROM donatur WHERE ID_donatur = ? AND ID_LKSA = ?");
            if ($stmt) {
                $stmt->bind_param("ss", $donatur_id_edit, $id_lksa);
                $stmt->execute();
                $result_edit = $stmt->get_result();
                if ($result_edit->num_rows > 0) {
                    $data_donatur = $result_edit->fetch_assoc();
                    $action = 'input';
                } else {
                    $error_message = "Data donatur tidak ditemukan.";
                }
            } else {
                $error_message = "Terjadi kesalahan SQL: " . $conn->error;
            }
        }
    } else {
        // Logika untuk pengguna biasa
        $action = 'user_input';
        
        // Logika untuk mencari user dan mengisi form
        if ($search_term) {
            $stmt_user = $conn->prepare("SELECT `Nama User` FROM `User` WHERE `Nama User` LIKE ? AND `Id_lksa` = ?");
            $search_param = '%' . $search_term . '%';
            $stmt_user->bind_param("ss", $search_param, $id_lksa);
            $stmt_user->execute();
            $result_user = $stmt_user->get_result();
            
            if ($result_user->num_rows > 0) {
                $user_data = $result_user->fetch_assoc();
                $data_donatur['Nama_Donatur'] = $user_data['Nama User'];
                
                // Cek apakah data donatur untuk user ini sudah ada
                $stmt_donatur = $conn->prepare("SELECT * FROM donatur WHERE Nama_Donatur = ? AND ID_LKSA = ?");
                $stmt_donatur->bind_param("ss", $user_data['Nama User'], $id_lksa);
                $stmt_donatur->execute();
                $result_donatur = $stmt_donatur->get_result();
                
                if ($result_donatur->num_rows > 0) {
                    $data_donatur = $result_donatur->fetch_assoc();
                    $donatur_id_edit = $data_donatur['ID_donatur'];
                    $success_message = "Data donatur ditemukan. Silakan lengkapi atau ubah.";
                } else {
                    $success_message = "Data pengguna ditemukan. Silakan isi data donatur Anda.";
                }
            } else {
                $error_message = "Data pengguna tidak ditemukan.";
            }
        }
    }
}

// Mengambil semua data donatur untuk ditampilkan, dengan atau tanpa filter pencarian
// Tambahkan kondisi untuk role Admin dan Pimpinan
$sql_all_donatur = "SELECT * FROM donatur WHERE ID_LKSA = ?";
$params = "s";
$values = [$id_lksa];

if ($role === 'Admin' || $role === 'Pimpinan') {
    $sql_all_donatur = "SELECT * FROM donatur";
    $params = "";
    $values = [];
}

if ($search_keyword) {
    $sql_all_donatur .= " AND (Nama_Donatur LIKE ? OR NO_WA LIKE ?)";
    $search_param = '%' . $search_keyword . '%';
    $params .= "ss";
    $values[] = $search_param;
    $values[] = $search_param;
}
$sql_all_donatur .= " ORDER BY Nama_Donatur ASC";
$stmt_all_donatur = $conn->prepare($sql_all_donatur);
if ($stmt_all_donatur) {
    if (!empty($params)) {
        $stmt_all_donatur->bind_param($params, ...$values);
    }
    $stmt_all_donatur->execute();
    $result_all_donatur = $stmt_all_donatur->get_result();
} else {
    $error_message = "Terjadi kesalahan SQL saat mengambil data donatur: " . $conn->error;
    $result_all_donatur = false;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Donatur</title>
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
                <li class="active"><a href="donatur.php"><i class="fas fa-users"></i> Manajemen Donatur</a></li>
                <li><a href="donasi.php"><i class="fas fa-donate"></i> Sumbangan</a></li>
                <li><a href="daftar_sumbangan.php"><i class="fas fa-chart-bar"></i> Pelaporan Sumbangan</a></li>
                <li><a href="verifikasi.php"><i class="fas fa-check-double"></i> Verifikasi Sumbangan</a></li>
                <li><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
                <li><a href="kelola_user.php"><i class="fas fa-user-cog"></i> Manajemen Pengguna</a></li>
            <?php else: ?>
                <li><a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="active"><a href="donatur.php"><i class="fas fa-user-circle"></i> Lengkapi Data Donatur</a></li>
                <li><a href="donasi.php"><i class="fas fa-donate"></i> Buat Sumbangan</a></li>
            <?php endif; ?>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1><?php echo ($role === 'Admin' || $role === 'Pimpinan') ? 'Manajemen Donatur' : 'Lengkapi Data Donatur'; ?></h1>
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

        <?php if ($role === 'Admin' || $role === 'Pimpinan'): ?>
            <div class="tab-menu-container">
                <a href="donatur.php?action=list" class="tab-menu-item <?php echo ($action == 'list' && !$donatur_id_edit) ? 'active' : ''; ?>">Daftar Donatur</a>
                <a href="donatur.php?action=input" class="tab-menu-item <?php echo ($action == 'input' || $donatur_id_edit) ? 'active' : ''; ?>">Input Data Baru</a>
            </div>

            <?php if ($action == 'list' && ($role === 'Admin' || $role === 'Pimpinan')): ?>
                <div class="donatur-content-box">
                    <div class="table-header-flex">
                        <h3>Daftar Semua Donatur</h3>
                        <form action="donatur.php" method="GET" class="search-form-inline">
                            <input type="hidden" name="action" value="list">
                            <input type="text" name="cari_donatur" placeholder="Cari donatur..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                            <button type="submit">Cari</button>
                        </form>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID Donatur</th>
                                <th>Nama Donatur</th>
                                <th>Nomor WA</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_all_donatur->num_rows > 0): ?>
                                <?php while($row = $result_all_donatur->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['ID_donatur']); ?></td>
                                        <td><?php echo htmlspecialchars($row['Nama_Donatur']); ?></td>
                                        <td><?php echo htmlspecialchars($row['NO_WA']); ?></td>
                                        <td><?php echo htmlspecialchars($row['Status']); ?></td>
                                        <td>
                                            <a href="donasi.php?donatur_id=<?php echo $row['ID_donatur']; ?>" class="button-action button-sm">Sumbang</a>
                                            <a href="donatur.php?edit_id=<?php echo $row['ID_donatur']; ?>" class="button-action button-sm button-edit">Edit</a>
                                            <a href="#" class="button-action button-sm button-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus donatur ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5">Belum ada donatur yang terdaftar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="donatur-content-box">
                    <h3><?php echo ($donatur_id_edit ? 'Edit Data Donatur' : 'Input Data Donatur Baru'); ?></h3>
                    <form action="donatur.php" method="POST">
                        <input type="hidden" name="donatur_id_edit" value="<?php echo htmlspecialchars($donatur_id_edit ?? ''); ?>">
                        <div class="form-group">
                            <label for="nama_donatur">Nama Lengkap Donatur:</label>
                            <input type="text" id="nama_donatur" name="nama_donatur" value="<?php echo htmlspecialchars($data_donatur['Nama_Donatur'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="no_wa">Nomor WA:</label>
                            <input type="text" id="no_wa" name="no_wa" value="<?php echo htmlspecialchars($data_donatur['NO_WA'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_lengkap">Alamat Lengkap:</label>
                            <textarea id="alamat_lengkap" name="alamat_lengkap"><?php echo htmlspecialchars($data_donatur['Alamat_Lengkap'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($data_donatur['Email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="status_donatur">Status Donatur:</label>
                            <select id="status_donatur" name="status_donatur">
                                <option value="Rutin" <?php if(isset($data_donatur['Status']) && $data_donatur['Status'] == 'Rutin') echo 'selected'; ?>>Rutin</option>
                                <option value="Insidental" <?php if(isset($data_donatur['Status']) && $data_donatur['Status'] == 'Insidental') echo 'selected'; ?>>Insidental</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="tgl_rutinitas">Tanggal Rutinitas:</label>
                            <input type="date" id="tgl_rutinitas" name="tgl_rutinitas" value="<?php echo htmlspecialchars($data_donatur['Tgl_Rutinitas'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="keterangan">Keterangan:</label>
                            <textarea id="keterangan" name="keterangan"><?php echo htmlspecialchars($data_donatur['Keterangan'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="submit_donatur">Simpan Donatur</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="donatur-content-box">
                <p>Silakan isi nama Anda untuk mulai melengkapi data donatur.</p>
                <form action="donatur.php" method="GET" class="search-form-inline">
                    <label for="search_term">Nama Lengkap:</label>
                    <input type="text" id="search_term" name="search_term" placeholder="Cari nama Anda..." value="<?php echo htmlspecialchars($search_term); ?>" required>
                    <button type="submit">Cari</button>
                </form>
            </div>
            
            <?php if ($search_term && $action === 'user_input'): ?>
                <div class="donatur-content-box">
                    <?php if ($success_message): ?>
                        <p class="success-message"><?php echo $success_message; ?></p>
                    <?php endif; ?>
                    <?php if ($error_message): ?>
                        <p class="error-message"><?php echo $error_message; ?></p>
                    <?php endif; ?>
                    
                    <h3>Lengkapi Data Donatur</h3>
                    <form action="donatur.php" method="POST">
                        <input type="hidden" name="donatur_id_edit" value="<?php echo htmlspecialchars($donatur_id_edit ?? ''); ?>">
                        <div class="form-group">
                            <label for="nama_donatur">Nama Lengkap Donatur:</label>
                            <input type="text" id="nama_donatur" name="nama_donatur" value="<?php echo htmlspecialchars($data_donatur['Nama_Donatur'] ?? ''); ?>" required readonly>
                        </div>
                        <div class="form-group">
                            <label for="no_wa">Nomor WA:</label>
                            <input type="text" id="no_wa" name="no_wa" value="<?php echo htmlspecialchars($data_donatur['NO_WA'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_lengkap">Alamat Lengkap:</label>
                            <textarea id="alamat_lengkap" name="alamat_lengkap"><?php echo htmlspecialchars($data_donatur['Alamat_Lengkap'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($data_donatur['Email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="status_donatur">Status Donatur:</label>
                            <select id="status_donatur" name="status_donatur">
                                <option value="Rutin" <?php if(isset($data_donatur['Status']) && $data_donatur['Status'] == 'Rutin') echo 'selected'; ?>>Rutin</option>
                                <option value="Insidental" <?php if(isset($data_donatur['Status']) && $data_donatur['Status'] == 'Insidental') echo 'selected'; ?>>Insidental</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="tgl_rutinitas">Tanggal Rutinitas:</label>
                            <input type="date" id="tgl_rutinitas" name="tgl_rutinitas" value="<?php echo htmlspecialchars($data_donatur['Tgl_Rutinitas'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="keterangan">Keterangan:</label>
                            <textarea id="keterangan" name="keterangan"><?php echo htmlspecialchars($data_donatur['Keterangan'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="submit_donatur">Simpan Donatur</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>