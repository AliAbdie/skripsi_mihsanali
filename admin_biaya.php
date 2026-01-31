<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('db.php');

// Batasi akses hanya untuk admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Proses input data biaya tambahan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];
    $harga = $_POST['harga'];
    $nota_file = '';

    // Upload nota jika ada
    if (isset($_FILES['nota']) && $_FILES['nota']['error'] == 0) {
        $upload_dir = 'uploads/biayatambahan/';
        $filename = time() . '_' . basename($_FILES['nota']['name']);
        $target_path = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['nota']['tmp_name'], $target_path)) {
            $nota_file = $filename;
        }
    }

    // Simpan ke database
    $stmt = $conn->prepare("INSERT INTO biaya_tambahan (nama, deskripsi, harga, nota) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nama, $deskripsi, $harga, $nota_file]);

    header("Location: admin_biaya.php");
    exit;
}

// Ambil semua data untuk ditampilkan
$stmt = $conn->prepare("SELECT * FROM biaya_tambahan ORDER BY created_at DESC");
$stmt->execute();
$biaya_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses hapus data
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Hapus file jika ada
    $stmt = $conn->prepare("SELECT nota FROM biaya_tambahan WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetchColumn();
    if ($file && file_exists("uploads/biayatambahan/$file")) {
        unlink("uploads/biayatambahan/$file");
    }

    // Hapus data dari DB
    $stmt = $conn->prepare("DELETE FROM biaya_tambahan WHERE id = ?");
    $stmt->execute([$id]);

    header("Location: admin_biaya.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Biaya Tambahan</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table, th, td { border: 1px solid #888; border-collapse: collapse; padding: 8px; }
        table { width: 100%; margin-top: 20px; }
        input, textarea, select { width: 100%; }
    </style>
</head>
<body>
    <div style="background-color: #333; padding: 10px;">
    <a href="admin_dashboard.php" style="color: white; margin-right: 15px;">Pesanan</a>
    <a href="admin_expenses.php" style="color: white; margin-right: 15px;">Pengeluaran</a>
    <a href="pengelolaan.php" style="color: white; margin-right: 15px;">Pengelolaan</a>
    <a href="laporan.php" style="color: white; margin-right: 15px;">Laporan</a>
    <a href="admin_vendor.php" style="color: white; margin-right: 15px;">Vendor</a>
    <a href="admin_biaya.php" style="color: white; margin-right: 15px;">Tambahan Biaya</a>
    <a href="perbaikan.php" style="color: white; margin-right: 15px;">Perbaikan Aset</a>
    <a href="login.php" style="color: white;">Logout</a>
</div>
    <h1>Input Biaya Tambahan</h1>
    <form method="post" enctype="multipart/form-data">
        <label for="nama">Nama Pelanggan:</label>
        <input type="text" name="nama" required><br><br>

        <label for="deskripsi">Deskripsi:</label>
        <textarea name="deskripsi" rows="3"></textarea><br><br>

        <label for="harga">Harga (Rp):</label>
        <input type="number" name="harga" required><br><br>

        <label for="nota">Upload Nota (Opsional):</label>
        <input type="file" name="nota" accept=".jpg,.jpeg,.png,.pdf"><br><br>

        <button type="submit">Simpan</button>
    </form>

    <h2>Daftar Biaya Tambahan</h2>
    <table>
    <tr>
        <th>ID</th>
        <th>Nama</th>
        <th>Deskripsi</th>
        <th>Harga</th>
        <th>Nota</th>
        <th>Tanggal</th>
        <th>Aksi</th> <!-- Tambahan -->
    </tr>
    <?php foreach ($biaya_list as $row): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['nama']) ?></td>
        <td><?= nl2br(htmlspecialchars($row['deskripsi'])) ?></td>
        <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
        <td>
            <?php if ($row['nota']): ?>
                <a href="uploads/biayatambahan/<?= $row['nota'] ?>" target="_blank">Lihat Nota</a>
            <?php else: ?>
                Tidak ada
            <?php endif; ?>
        </td>
        <td><?= $row['created_at'] ?></td>
        <td>
            <a href="edit_biaya.php?id=<?= $row['id'] ?>">Edit</a> |
            <a href="admin_biaya.php?delete=<?= $row['id'] ?>" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
