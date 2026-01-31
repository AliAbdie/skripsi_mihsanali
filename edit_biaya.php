<?php
session_start();
include('db.php');

// Batasi akses hanya admin
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: admin_biaya.php");
    exit;
}

// Ambil data biaya
$stmt = $conn->prepare("SELECT * FROM biaya_tambahan WHERE id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo "Data tidak ditemukan.";
    exit;
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];
    $harga = $_POST['harga'];
    $nota = $data['nota'];

    // Cek jika ada upload baru
    if (isset($_FILES['nota']) && $_FILES['nota']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/biayatambahan/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        if ($nota && file_exists($upload_dir . $nota)) {
            unlink($upload_dir . $nota); // Hapus lama
        }

        $tmp_name = $_FILES['nota']['tmp_name'];
        $filename = time() . '_' . basename($_FILES['nota']['name']);
        move_uploaded_file($tmp_name, $upload_dir . $filename);
        $nota = $filename;
    }

    // Simpan update
    $stmt = $conn->prepare("UPDATE biaya_tambahan SET nama=?, deskripsi=?, harga=?, nota=? WHERE id=?");
    $stmt->execute([$nama, $deskripsi, $harga, $nota, $id]);

    header("Location: admin_biaya.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Biaya Tambahan</title>
</head>
<body>
<h2>Edit Biaya Tambahan</h2>
<form method="post" enctype="multipart/form-data">
    <label>Nama:</label>
    <input type="text" name="nama" value="<?= htmlspecialchars($data['nama']) ?>" required><br><br>

    <label>Deskripsi:</label>
    <textarea name="deskripsi" rows="3"><?= htmlspecialchars($data['deskripsi']) ?></textarea><br><br>

    <label>Harga (Rp):</label>
    <input type="number" name="harga" value="<?= $data['harga'] ?>" required><br><br>

    <label>Upload Nota Baru (opsional):</label>
    <input type="file" name="nota" accept=".jpg,.jpeg,.png,.pdf"><br><br>

    <button type="submit">Simpan Perubahan</button>
    <a href="admin_biaya.php">Batal</a>
</form>
</body>
</html>
