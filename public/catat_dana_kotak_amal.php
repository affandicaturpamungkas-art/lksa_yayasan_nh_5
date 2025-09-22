<?php
// Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Ambil ID Kotak Amal dari URL
if (!isset($_GET['id'])) {
    die("ID Kotak Amal tidak ditemukan.");
}
$id_kotak_amal = $_GET['id'];

// Logika untuk menyimpan data dana kotak amal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_dana'])) {
    $jml_uang = $_POST['jml_uang'];
    $tgl_ambil = $_POST['tgl_ambil'];
    $id_user = $_SESSION['user_id'];
    $id_lksa = $_SESSION['id_lksa']; // Asumsikan ID_LKSA tersimpan di sesi

    $stmt = $conn->prepare("INSERT INTO dana_kotak_amal (ID_LKSA, ID_user, ID_KotakAmal, JmlUang, Tgl_Ambil) VALUES (?, ?, ?, ?, ?)");
    // Perbaikan: Ubah bind_param dari "sisis" menjadi "sisds"
    $stmt->bind_param("sisds", $id_lksa, $id_user, $id_kotak_amal, $jml_uang, $tgl_ambil);
    
    if ($stmt->execute()) {
        $message = "Dana sebesar Rp " . number_format($jml_uang, 0, ',', '.') . " berhasil dicatat.";
    } else {
        $error_message = "Terjadi kesalahan saat mencatat dana: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Catat Dana Kotak Amal</title>
</head>
<body>
    <h2>Catat Dana Kotak Amal</h2>
    
    <?php if ($message): ?>
        <p style="color: green;"><?php echo $message; ?></p>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <p style="color: red;"><?php echo $error_message; ?></p>
    <?php endif; ?>
    
    <p>Mencatat dana untuk Kotak Amal dengan ID: <strong><?php echo htmlspecialchars($id_kotak_amal); ?></strong></p>
    
    <form action="catat_dana_kotak_amal.php?id=<?php echo htmlspecialchars($id_kotak_amal); ?>" method="POST">
        <label for="jml_uang">Jumlah Uang (Rp):</label>
        <input type="number" id="jml_uang" name="jml_uang" required min="0"><br><br>
        
        <label for="tgl_ambil">Tanggal Pengambilan:</label>
        <input type="date" id="tgl_ambil" name="tgl_ambil" value="<?php echo date('Y-m-d'); ?>" required><br><br>
        
        <button type="submit" name="submit_dana">Simpan</button>
    </form>
    <a href="kotak_amal.php">Kembali ke Daftar Kotak Amal</a>
</body>
</html>