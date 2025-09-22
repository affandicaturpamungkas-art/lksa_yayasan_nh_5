<?php
// Mulai sesi
session_start();

// Sertakan file koneksi database
include_once '../includes/db_koneksi.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT Id_user, `Nama User`, Jabatan, `Id_lksa`, password FROM User WHERE username = ?");

    if ($stmt === false) {
        $error_message = "Query SQL gagal. Cek kembali nama tabel dan kolom di database Anda.";
    } else {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['Id_user'];
                $_SESSION['nama_user'] = $user['Nama User'];
                $_SESSION['role'] = $user['Jabatan'];
                $_SESSION['id_lksa'] = $user['Id_lksa'];
                
                // Tambahkan logika pengalihan berdasarkan jabatan
                if ($user['Jabatan'] === 'Admin' || $user['Jabatan'] === 'Pimpinan') {
                    header("Location: dashboard.php");
                } else {
                    header("Location: user_dashboard.php");
                }
                exit;
            } else {
                $error_message = "Username atau password salah.";
            }
        } else {
            $error_message = "Username atau password salah.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Sistem Donasi</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-bg">
    <div class="flex-container">
        <div class="site-title">
            <h1>LKSA YAYASAN NURHIDAYAH</h1>
            <p>Sistem Informasi ZIS & Kotak Amal</p>
        </div>
    
        <div class="login-container">
            <h2>Login Pengguna</h2>
            <?php if ($error_message): ?>
                <p class="message error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            <form method="POST" action="index.php">
                <div class="form-group">
                    <input type="text" id="username" name="username" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <input type="password" id="password" name="password" placeholder="Password" required>
                </div>
                <input type="submit" value="Login">
            </form>
        </div>
    </div>
</body>
</html>