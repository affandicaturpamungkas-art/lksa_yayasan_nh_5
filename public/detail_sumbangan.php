<?php
// Sertakan file-file penting
include_once '../includes/auth_check.php';
include_once '../includes/db_koneksi.php';

// Ambil ID Kwitansi dari URL
if (!isset($_GET['id'])) {
    die("ID Sumbangan tidak ditemukan.");
}
$kwitansi_id = $_GET['id'];

// Ambil data sumbangan dan donatur
$sql = "SELECT s.*, d.Nama_Donatur, d.NO_WA, u.`Nama User`
        FROM sumbangan s
        JOIN donatur d ON s.ID_donatur = d.ID_donatur
        JOIN user u ON s.ID_user = u.ID_user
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
    die("Data sumbangan tidak ditemukan.");
}

$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Sumbangan #<?php echo htmlspecialchars($kwitansi_id); ?></title>
</head>
<body>
    <h2>Detail Sumbangan</h2>
    
    <table border="0" cellpadding="5" cellspacing="0">
        <tr>
            <td><strong>ID Kwitansi</strong></td>
            <td>:</td>
            <td><?php echo htmlspecialchars($data['ID_Kwitansi_ZIS']); ?></td>
        </tr>
        <tr>
            <td><strong>Donatur</strong></td>
            <td>:</td>
            <td><?php echo htmlspecialchars($data['Nama_Donatur']); ?></td>
        </tr>
        <tr>
            <td><strong>Nomor WA</strong></td>
            <td>:</td>
            <td><?php echo htmlspecialchars($data['NO_WA']); ?></td>
        </tr>
        <tr>
            <td><strong>Tanggal</strong></td>
            <td>:</td>
            <td><?php echo htmlspecialchars($data['Tgl']); ?></td>
        </tr>
        <tr>
            <td><strong>Dicatat Oleh</strong></td>
            <td>:</td>
            <td><?php echo htmlspecialchars($data['Nama User']); ?></td>
        </tr>
        <tr>
            <td><strong>Status</strong></td>
            <td>:</td>
            <td><?php echo htmlspecialchars(isset($data['status']) ? $data['status'] : 'N/A'); ?></td>
        </tr>
    </table>
    
    <hr>
    
    <h3>Rincian Dana ZIS</h3>
    <table border="1" cellpadding="5" cellspacing="0" style="width:50%;">
        <tr>
            <th>Jenis Sumbangan</th>
            <th>Jumlah (Rp)</th>
        </tr>
        <tr>
            <td>Zakat Profesi</td>
            <td><?php echo number_format(isset($data['Zakat Profesi']) ? $data['Zakat Profesi'] : 0, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td>Zakat Maal</td>
            <td><?php echo number_format(isset($data['Zakat Maal']) ? $data['Zakat Maal'] : 0, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td>Infaq</td>
            <td><?php echo number_format(isset($data['Infaq']) ? $data['Infaq'] : 0, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td>Sedekah</td>
            <td><?php echo number_format(isset($data['Sedekah']) ? $data['Sedekah'] : 0, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td>Fidyah</td>
            <td><?php echo number_format(isset($data['Fidyah']) ? $data['Fidyah'] : 0, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <td>Natura</td>
            <td><?php echo htmlspecialchars(isset($data['Natura']) ? $data['Natura'] : ''); ?></td>
        </tr>
    </table>
    
    <hr>
    
    <a href="daftar_sumbangan.php">Kembali ke Daftar Sumbangan</a>
    <?php if (isset($data['status']) && $data['status'] == 'terverifikasi'): ?>
        <a href="kwitansi.php?kwitansi_id=<?php echo $kwitansi_id; ?>">Cetak Kwitansi</a>
    <?php endif; ?>

</body>
</html>