<?php
// Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Cek apakah user memiliki peran 'pimpinan'
if ($_SESSION['role'] != 'pimpinan') {
    header("Location: dashboard.php");
    exit;
}

$message = '';
$error_message = '';

// Logika untuk membuat user baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_user'])) {
    $nama_user = $_POST['nama_user'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Hashing password untuk keamanan
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO user (`Nama User`, username, password, Jabatan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nama_user, $username, $password_hash, $role);
    
    if ($stmt->execute()) {
        $message = "User baru berhasil dibuat.";
    } else {
        $error_message = "Terjadi kesalahan saat membuat user: " . $stmt->error;
    }
}

// Ambil semua data user untuk ditampilkan
$sql_users = "SELECT * FROM user ORDER BY `Nama User` ASC";
$result_users = $conn->query($sql_users);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen User</title>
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
            <li><a href="kotak_amal.php"><i class="fas fa-box-open"></i> Kotak Amal</a></li>
            <li class="active"><a href="manajemen_user.php"><i class="fas fa-user-cog"></i> Manajemen User</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="main-content-header">
            <h1>Manajemen User</h1>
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

        <div class="donatur-content-box">
            <h3>Buat User Baru</h3>
            <form action="manajemen_user.php" method="POST">
                <div class="form-group">
                    <label for="nama_user">Nama User:</label>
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
                    <label for="role">Jabatan:</label>
                    <select id="role" name="role" required>
                        <option value="admin">Admin</option>
                        <option value="pimpinan">Pimpinan</option>
                    </select>
                </div>
                <button type="submit" name="submit_user">Buat User</button>
            </form>
        </div>

        <div class="donatur-content-box">
            <h3>Daftar User</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID User</th>
                        <th>Nama User</th>
                        <th>Username</th>
                        <th>Jabatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_users && $result_users->num_rows > 0): ?>
                        <?php while($row = $result_users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['ID_user']); ?></td>
                                <td><?php echo htmlspecialchars($row['Nama User']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['Jabatan']); ?></td>
                                <td>
                                    <a href="#" class="button-action button-sm button-edit">Edit</a> |
                                    <a href="#" class="button-action button-sm button-delete">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">Belum ada user yang terdaftar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>