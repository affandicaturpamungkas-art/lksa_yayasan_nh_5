<?php
// Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

$error_message = '';
$success_message = '';
$action = $_GET['action'] ?? 'list';
$edit_user_id = $_GET['edit_id'] ?? null;
$user_data = [];
$id_lksa = $_SESSION['id_lksa'] ?? 'Solo_Laweyan_NH_XXX';

// Logika untuk menambahkan atau mengedit user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_user'])) {
    $id_user = $_POST['id_user'] ?? null;
    $nama_user = $_POST['nama_user'];
    $username = $_POST['username'];
    $jabatan = $_POST['jabatan'];
    $password_plain = $_POST['password'];

    if ($id_user) {
        // Logika untuk mengedit user
        $sql_update = "UPDATE `User` SET `Nama User` = ?, `Jabatan` = ?, `username` = ?";
        $params = "sss";
        $values = [$nama_user, $jabatan, $username];
        
        if (!empty($password_plain)) {
            $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);
            $sql_update .= ", password = ?";
            $params .= "s";
            $values[] = $password_hash;
        }

        // Cek apakah ada file foto yang diunggah
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            // Hapus foto lama jika ada
            $stmt_old_photo = $conn->prepare("SELECT Foto FROM `User` WHERE `Id_user` = ?");
            $stmt_old_photo->bind_param("s", $id_user);
            $stmt_old_photo->execute();
            $result_old_photo = $stmt_old_photo->get_result();
            if ($result_old_photo->num_rows > 0) {
                $old_photo = $result_old_photo->fetch_assoc()['Foto'];
                if (!empty($old_photo) && file_exists($old_photo)) {
                    unlink($old_photo);
                }
            }
            $stmt_old_photo->close();
            
            // Unggah foto baru
            $file_tmp = $_FILES['foto']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $new_file_name = $id_user . '.' . $file_ext;
            $upload_dir = 'img/user/';
            $destination = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $destination)) {
                $foto_path = $destination;
                $sql_update .= ", `Foto` = ?";
                $params .= "s";
                $values[] = $foto_path;
            } else {
                $error_message = "Gagal mengunggah file foto.";
            }
        }

        $sql_update .= " WHERE `Id_user` = ? AND `Id_lksa` = ?";
        $params .= "ss";
        $values[] = $id_user;
        $values[] = $id_lksa;
        
        $stmt = $conn->prepare($sql_update);
        if ($stmt) {
            $stmt->bind_param($params, ...$values);
            if ($stmt->execute()) {
                $success_message = "User " . htmlspecialchars($nama_user) . " berhasil diperbarui.";
                header("Location: kelola_user.php?action=list");
                exit();
            } else {
                $error_message = "Terjadi kesalahan saat memperbarui user: " . $stmt->error;
            }
        } else {
             $error_message = "Terjadi kesalahan SQL saat memperbarui user: " . $conn->error;
        }
        $stmt->close();

    } else {
        // Logika untuk membuat user baru
        $sql_last_id_user = "SELECT `Id_user` FROM `User` ORDER BY `Id_user` DESC LIMIT 1";
        $result_last_id_user = $conn->query($sql_last_id_user);

        $last_id_num_user = 0;
        if ($result_last_id_user && $result_last_id_user->num_rows > 0) {
            $row_user = $result_last_id_user->fetch_assoc();
            $last_id_user = $row_user['Id_user'];
            $last_id_num_user = (int)substr($last_id_user, -4);
        }
        
        $new_id_num_user = $last_id_num_user + 1;
        $new_id_formatted_user = sprintf('%04d', $new_id_num_user);
        $id_user = 'LKSA_NH_' . $new_id_formatted_user;
        
        $foto_path = null;

        // Periksa apakah ada file foto yang diunggah
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['foto']['tmp_name'];
            $file_name = $_FILES['foto']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $new_file_name = $id_user . '.' . $file_ext;
            $upload_dir = 'img/user/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $destination = $upload_dir . $new_file_name;
            if (move_uploaded_file($file_tmp, $destination)) {
                $foto_path = $destination;
            } else {
                $error_message = "Gagal mengunggah file foto.";
            }
        }
    
        if (empty($error_message)) {
            $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO `User` (`Id_user`, `Id_lksa`, `Nama User`, `Jabatan`, `password`, `username`, `Foto`) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $id_user, $id_lksa, $nama_user, $jabatan, $password_hash, $username, $foto_path);
            
            if ($stmt->execute()) {
                $success_message = "User baru berhasil ditambahkan: " . htmlspecialchars($nama_user);
                header("Location: kelola_user.php?action=list");
                exit();
            } else {
                $error_message = "Terjadi kesalahan saat menambahkan user: " . $stmt->error;
            }
            $stmt->close();
        }
    }

} else if ($edit_user_id) {
    // Logika untuk menampilkan formulir edit
    $stmt = $conn->prepare("SELECT * FROM `User` WHERE `Id_user` = ?");
    $stmt->bind_param("s", $edit_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $user_data = $result->fetch_assoc();
        $action = 'edit';
    } else {
        $error_message = "Data pengguna tidak ditemukan.";
        $action = 'list';
    }
    $stmt->close();
}


// Mengambil semua data user untuk ditampilkan
$sql_all_users = "SELECT `Id_user`, `Nama User`, `Jabatan`, `username`, `Foto` FROM `User` ORDER BY `Nama User` ASC";
$result_all_users = $conn->query($sql_all_users);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Pengguna</title>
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
            <li><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
            <li class="active"><a href="kelola_user.php"><i class="fas fa-user-cog"></i> Manajemen Pengguna</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Manajemen Pengguna</h1>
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
        
        <div class="tab-menu-container">
            <a href="kelola_user.php?action=list" class="tab-menu-item <?php echo ($action == 'list' && !$edit_user_id) ? 'active' : ''; ?>">Daftar Pengguna</a>
            <a href="kelola_user.php?action=input" class="tab-menu-item <?php echo ($action == 'input') ? 'active' : ''; ?>">Tambah Pengguna Baru</a>
            <?php if ($action == 'edit'): ?>
                <a href="#" class="tab-menu-item active">Edit Pengguna</a>
            <?php endif; ?>
        </div>

        <?php if ($action == 'list'): ?>
            <div class="donatur-content-box">
                <h3>Daftar Semua Pengguna</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID User</th>
                            <th>Foto</th>
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Jabatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_all_users && $result_all_users->num_rows > 0): ?>
                            <?php while($row = $result_all_users->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['Id_user']); ?></td>
                                    <td>
                                        <?php if (!empty($row['Foto'])): ?>
                                            <img src="<?php echo htmlspecialchars($row['Foto']); ?>" alt="Foto Pengguna" style="width: 50px; height: 50px; border-radius: 50%;">
                                        <?php else: ?>
                                            Tidak Ada
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['Nama User']); ?></td>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo htmlspecialchars($row['Jabatan']); ?></td>
                                    <td>
                                        <a href="kelola_user.php?action=edit&edit_id=<?php echo htmlspecialchars($row['Id_user']); ?>" class="button-action button-sm button-edit">Edit</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5">Belum ada pengguna yang terdaftar.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($action == 'edit'): ?>
            <div class="donatur-content-box">
                <h3>Edit Pengguna</h3>
                <form action="kelola_user.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_user" value="<?php echo htmlspecialchars($user_data['Id_user'] ?? ''); ?>">
                    <div class="form-group">
                        <label for="nama_user">Nama Lengkap:</label>
                        <input type="text" id="nama_user" name="nama_user" value="<?php echo htmlspecialchars($user_data['Nama User'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password (isi untuk mengubah):</label>
                        <input type="password" id="password" name="password">
                    </div>
                    <div class="form-group">
                        <label for="jabatan">Jabatan:</label>
                        <select id="jabatan" name="jabatan" required>
                            <option value="Admin" <?php if(isset($user_data['Jabatan']) && $user_data['Jabatan'] == 'Admin') echo 'selected'; ?>>Admin</option>
                            <option value="Pimpinan" <?php if(isset($user_data['Jabatan']) && $user_data['Jabatan'] == 'Pimpinan') echo 'selected'; ?>>Pimpinan</option>
                            <option value="Fundraising" <?php if(isset($user_data['Jabatan']) && $user_data['Jabatan'] == 'Fundraising') echo 'selected'; ?>>Fundraising</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="foto">Foto Profil:</label>
                        <input type="file" id="foto" name="foto">
                        <?php if (!empty($user_data['Foto'])): ?>
                            <p>Foto saat ini:</p>
                            <img src="<?php echo htmlspecialchars($user_data['Foto']); ?>" alt="Foto Pengguna" style="width: 100px; height: 100px; border-radius: 50%; margin-top: 10px;">
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="submit_user">Perbarui Pengguna</button>
                </form>
            </div>
        <?php else: ?>
            <div class="donatur-content-box">
                <h3>Tambah Pengguna Baru</h3>
                <form action="kelola_user.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="nama_user">Nama Lengkap:</label>
                        <input type="text" id="nama_user" name="nama_user" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="jabatan">Jabatan:</label>
                        <select id="jabatan" name="jabatan" required>
                            <option value="">-- Pilih Jabatan --</option>
                            <option value="Admin">Admin</option>
                            <option value="Pimpinan">Pimpinan</option>
                            <option value="Fundraising">Fundraising</option>
                        </select>
                    </div>
                     <div class="form-group">
                        <label for="foto">Foto Profil:</label>
                        <input type="file" id="foto" name="foto">
                    </div>
                    <button type="submit" name="submit_user">Simpan Pengguna</button>
                </form>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>