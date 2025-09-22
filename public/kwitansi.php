<?php
// 1. Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// 2. Ambil ID Kwitansi dari URL
if (!isset($_GET['kwitansi_id'])) {
    die("ID Kwitansi tidak ditemukan.");
}
$kwitansi_id = $_GET['kwitansi_id'];

// Ambil data sumbangan dan donatur
$sql = "SELECT s.*, d.Nama_Donatur, d.NO_WA, l.Alamat AS Alamat_Lembaga
        FROM sumbangan s
        JOIN lksa l ON s.ID_LKSA = l.Id_lksa
        JOIN donatur d ON s.ID_donatur = d.ID_donatur
        WHERE s.ID_Kwitansi_ZIS = ?";

$stmt = $conn->prepare($sql);

// Tambahkan penanganan eror untuk menampilkan pesan SQL
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

$stmt->bind_param("s", $kwitansi_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows === 0) {
    die("Data kwitansi tidak ditemukan.");
}

$data = $result->fetch_assoc();

// Tentukan URL dashboard berdasarkan peran pengguna
$dashboard_url = ($_SESSION['role'] === 'Admin' || $_SESSION['role'] === 'Pimpinan') ? 'dashboard.php' : 'user_dashboard.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi #<?php echo htmlspecialchars($kwitansi_id); ?></title>
    <style>
        body { font-family: sans-serif; margin: 20px; }
        .kwitansi-container { border: 1px solid #000; padding: 20px; max-width: 600px; margin: auto; }
        .header, .footer { text-align: center; }
        .details { margin-top: 20px; }
        .details p { margin: 5px 0; }
        .total-box { border: 1px solid #000; padding: 10px; margin-top: 20px; text-align: right; }
        @media print {
            body { font-size: 12pt; }
            .print-button { display: none; }
        }
    </style>
</head>
<body>

<div class="kwitansi-container">
    <div class="header">
        <h2>KWITANSI SUMBANGAN ZIS</h2>
        <p>Lembaga Kesejahteraan Sosial Anak (LKSA)</p>
        <p><?php echo htmlspecialchars($data['Alamat_Lembaga']); ?></p>
        <hr>
    </div>
    
    <div class="details">
        <p><strong>Nomor Kwitansi:</strong> <?php echo htmlspecialchars($kwitansi_id); ?></p>
        <p><strong>Tanggal:</strong> <?php echo date('d M Y', strtotime($data['Tgl'])); ?></p>
        <p><strong>Telah diterima dari:</strong> <?php echo htmlspecialchars($data['Nama_Donatur']); ?></p>
        <p><strong>Jumlah:</strong></p>
        <ul>
            <?php 
            $total_uang = 0;
            if ($data['Zakat Profesi'] > 0) { 
                echo "<li>Zakat Profesi: Rp " . number_format($data['Zakat Profesi'], 0, ',', '.') . "</li>";
                $total_uang += $data['Zakat Profesi'];
            }
            if ($data['Zakat Maal'] > 0) {
                echo "<li>Zakat Maal: Rp " . number_format($data['Zakat Maal'], 0, ',', '.') . "</li>";
                $total_uang += $data['Zakat Maal'];
            }
            if ($data['Infaq'] > 0) {
                echo "<li>Infaq: Rp " . number_format($data['Infaq'], 0, ',', '.') . "</li>";
                $total_uang += $data['Infaq'];
            }
            if ($data['Sedekah'] > 0) {
                echo "<li>Sedekah: Rp " . number_format($data['Sedekah'], 0, ',', '.') . "</li>";
                $total_uang += $data['Sedekah'];
            }
            if ($data['Fidyah'] > 0) {
                echo "<li>Fidyah: Rp " . number_format($data['Fidyah'], 0, ',', '.') . "</li>";
                $total_uang += $data['Fidyah'];
            }
            if (!empty($data['Natura'])) {
                echo "<li>Natura: " . htmlspecialchars($data['Natura']) . "</li>";
            }
            ?>
        </ul>
        <div class="total-box">
            <p><strong>Total Uang: Rp <?php echo number_format($total_uang, 0, ',', '.'); ?></strong></p>
        </div>
    </div>
    
    <div class="footer">
        <p>Terima kasih atas kepedulian Anda.</p>
    </div>
</div>

<div style="text-align: center; margin-top: 20px;">
    <button class="print-button" onclick="window.print()">Cetak Kwitansi</button>
    <a href="<?php echo htmlspecialchars($dashboard_url); ?>" class="button-action">Kembali ke Dashboard</a>
</div>

</body>
</html>