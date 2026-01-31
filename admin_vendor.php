<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('db.php');

// Pastikan hanya admin yang bisa mengakses
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Ambil semua ID pesanan untuk pilihan dropdown
$order_stmt = $conn->prepare("SELECT id FROM orders ORDER BY id DESC");
$order_stmt->execute();
$orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses form tambah vendor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $vendor_name = $_POST['vendor_name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $commission = $_POST['commission'];

    // Handle upload nota
$nota_filename = null;
if (isset($_FILES['nota']) && $_FILES['nota']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir);

    $tmp_name = $_FILES['nota']['tmp_name'];
    $original_name = basename($_FILES['nota']['name']);
    $ext = pathinfo($original_name, PATHINFO_EXTENSION);
    $nota_filename = time() . '_' . uniqid() . '.' . $ext;
    move_uploaded_file($tmp_name, $upload_dir . $nota_filename);
}

$phone_number = $_POST['phone_number'];
$address = $_POST['address'];

$stmt = $conn->prepare("INSERT INTO vendors (order_id, vendor_name, category, price, commission, nota, phone_number, address) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$order_id, $vendor_name, $category, $price, $commission, $nota_filename, $phone_number, $address]);



    header("Location: admin_vendor.php");
    exit;
}

// Ambil daftar vendor yang sudah ditambahkan
$stmt = $conn->prepare("SELECT * FROM vendors ORDER BY created_at DESC");
$stmt->execute();
$vendor_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses hapus vendor
if (isset($_GET['delete'])) {
    $vendor_id = $_GET['delete'];

    // Hapus file nota jika ada
    $stmt_nota = $conn->prepare("SELECT nota FROM vendors WHERE id = ?");
    $stmt_nota->execute([$vendor_id]);
    $file = $stmt_nota->fetchColumn();
    if ($file && file_exists("uploads/$file")) {
        unlink("uploads/$file");
    }

    $stmt_delete = $conn->prepare("DELETE FROM vendors WHERE id = ?");
    $stmt_delete->execute([$vendor_id]);

    header("Location: admin_vendor.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Vendor</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table, th, td { border: 1px solid #888; border-collapse: collapse; padding: 8px; }
        table { width: 100%; margin-top: 20px; }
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

<h1>Tambah Vendor Baru</h1>
<form method="post" enctype="multipart/form-data">

    <label for="order_id">ID Pesanan:</label>
    <select name="order_id" required>
        <option value="">-- Pilih ID Pesanan --</option>
        <?php foreach ($orders as $order): ?>
            <option value="<?= $order['id'] ?>">#<?= $order['id'] ?></option>
        <?php endforeach; ?>
    </select>
    <br><br>

    <label for="vendor_name">Nama Vendor:</label>
    <input type="text" name="vendor_name" required><br><br>

    <label for="category">Kategori:</label>
    <select name="category" required>
        <option value="Dekorasi">Dekorasi</option>
        <option value="Wedding Organizer">Wedding Organizer</option>
        <option value="Make Up">Make Up</option>
        <option value="Catering">Catering</option>
        <option value="Catering">Fotografer</option>
    </select><br><br>

    <label for="price">Harga (Rp):</label>
    <input type="number" name="price" required><br><br>

    <label for="commission">Komisi (Rp):</label>
<input type="number" name="commission"><br><br>

<label for="phone_number">No Telepon:</label>
<input type="text" name="phone_number" required><br><br>

<label for="address">Alamat:</label>
<textarea name="address" rows="3" cols="40" required></textarea><br><br>

    <label for="nota">Upload Nota:</label>
<input type="file" name="nota" accept=".jpg,.jpeg,.png,.pdf"><br><br>


    <button type="submit">Simpan Vendor</button>
</form>

<h2>Daftar Vendor Terkait Pesanan</h2>
<table>
    <tr>
        <th>ID</th>
        <th>ID Pesanan</th>
        <th>Vendor</th>
        <th>Kategori</th>
        <th>Harga</th>
        <th>Komisi</th>
        <th>No Telepon</th>
        <th>Alamat</th>
        <th>Nota</th>
        <th>Dibuat</th>
        <th>Aksi</th> <!-- Tambahkan ini -->
    </tr>

    <?php foreach ($vendor_list as $vendor): ?>
        <tr>
            <td><?= $vendor['id'] ?></td>
            <td>#<?= $vendor['order_id'] ?></td>
            <td><?= htmlspecialchars($vendor['vendor_name']) ?></td>
            <td><?= $vendor['category'] ?></td>
            <td>Rp <?= number_format($vendor['price'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($vendor['commission'], 0, ',', '.') ?></td>
            <td><?= htmlspecialchars($vendor['phone_number']) ?></td>
            <td><?= nl2br(htmlspecialchars($vendor['address'])) ?></td>
            <td>
                <?php if ($vendor['nota']): ?>
                    <a href="uploads/<?= $vendor['nota'] ?>" target="_blank">Lihat</a>
                <?php else: ?>
                    Tidak ada
                <?php endif; ?>
            </td>
            <td><?= $vendor['created_at'] ?></td>
            <td>
                <a href="edit_vendor.php?id=<?= $vendor['id'] ?>">Edit</a> |
                <a href="admin_vendor.php?delete=<?= $vendor['id'] ?>" onclick="return confirm('Yakin ingin menghapus vendor ini?')">Hapus</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>


</body>
</html>
