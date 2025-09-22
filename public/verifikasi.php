<?php
// 1. Sertakan file-file penting dan cek peran pengguna
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Cek apakah pengguna memiliki peran 'pimpinan'
if ($_SESSION['role'] != 'pimpinan') {
    // Jika tidak, arahkan kembali ke dashboard atau tampilkan pesan error
    header("Location: dashboard.php");
    exit();
}

$message = '';
$error_message = '';

// 2. Logika untuk memproses verifikasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_verifikasi'])) {
    $kwitansi_id = $_POST['kwitansi_id'];
    $status_baru = $_POST['status']; // 'terverifikasi' atau 'ditolak'
    $verifikator_id = $_SESSION['user_id'];
    
    // Perbarui status sumbangan di database
    // Perbaikan: Ubah 'id' menjadi 'ID_Kwitansi_ZIS' dan bind_param
    $stmt = $conn->prepare("UPDATE sumbangan SET status = ?, verifikator_id = ? WHERE ID_Kwitansi_ZIS = ?");
    $stmt->bind_param("sss", $status_baru, $verifikator_id, $kwitansi_id);
    
    if ($stmt->execute()) {
        $message = "Sumbangan dengan ID Kwitansi " . htmlspecialchars($kwitansi_id) . " berhasil diperbarui menjadi '" . htmlspecialchars($status_baru) . "'.";
    } else {
        $error_message = "Terjadi kesalahan saat memperbarui status: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verifikasi Sumbangan</title>
</head>
<body>
    <h2>Verifikasi Sumbangan</h2>
    
    <?php if ($message): ?>
        <p style="color: green;"><?php echo $message; ?></p>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <p style="color: red;"><?php echo $error_message; ?></p>
    <?php endif; ?>

    <hr>
    
    <h3>Daftar Sumbangan yang Menunggu Verifikasi</h3>
    <?php
    // 3. Ambil data sumbangan yang statusnya 'pending'
    $sql = "SELECT s.*, d.Nama_Donatur, u.Nama_User 
            FROM sumbangan s
            JOIN donatur d ON s.ID_donatur = d.ID_donatur
            JOIN user u ON s.ID_user = u.ID_user
            WHERE s.status = 'pending'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>ID Kwitansi</th><th>Donatur</th><th>Dicatat Oleh</th><th>Tanggal</th><th>Jumlah Zakat Profesi</th><th>Jumlah Infaq</th><th>Aksi</th></tr>";
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['ID_Kwitansi_ZIS']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Nama_Donatur']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Nama_User']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Tgl']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Zakat_Profesi']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Infaq']) . "</td>";
            echo "<td>";
            echo "<form method='POST' style='display:inline;'>";
            echo "<input type='hidden' name='kwitansi_id' value='" . htmlspecialchars($row['ID_Kwitansi_ZIS']) . "'>";
            echo "<input type='hidden' name='status' value='terverifikasi'>";
            echo "<button type='submit' name='submit_verifikasi'>Setujui</button>";
            echo "</form>";
            echo "<form method='POST' style='display:inline;'>";
            echo "<input type='hidden' name='kwitansi_id' value='" . htmlspecialchars($row['ID_Kwitansi_ZIS']) . "'>";
            echo "<input type='hidden' name='status' value='ditolak'>";
            echo "<button type='submit' name='submit_verifikasi'>Tolak</button>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Tidak ada sumbangan yang menunggu verifikasi.</p>";
    }
    ?>
</body>
</html>