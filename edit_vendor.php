<?php
session_start();
include('db.php');

if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: admin_vendor.php");
    exit;
}

// Ambil data vendor
$stmt = $conn->prepare("SELECT * FROM vendors WHERE id = ?");
$stmt->execute([$id]);
$vendor = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$vendor) {
    echo "Vendor tidak ditemukan.";
    exit;
}

// Ambil semua ID order
$order_stmt = $conn->prepare("SELECT id FROM orders ORDER BY id DESC");
$order_stmt->execute();
$orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $vendor_name = $_POST['vendor_name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $commission = $_POST['commission'];
    $phone = $_POST['phone_number'];
    $address = $_POST['address'];
    $nota_filename = $vendor['nota'];

    // Jika upload nota baru
    if (isset($_FILES['nota']) && $_FILES['nota']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir);

        // Hapus file lama
        if ($nota_filename && file_exists($upload_dir . $nota_filename)) {
            unlink($upload_dir . $nota_filename);
        }

        $tmp_name = $_FILES['nota']['tmp_name'];
        $original_name = basename($_FILES['nota']['name']);
        $ext = pathinfo($original_name, PATHINFO_EXTENSION);
        $nota_filename = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($tmp_name, $upload_dir . $nota_filename);
    }

    $stmt = $conn->prepare("UPDATE vendors SET order_id=?, vendor_name=?, category=?, price=?, commission=?, nota=?, phone_number=?, address=? WHERE id=?");
    $stmt->execute([$order_id, $vendor_name, $category, $price, $commission, $nota_filename, $phone, $address, $id]);

    header("Location: admin_vendor.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Vendor</title>
</head>
<style>
        body { font-family: Arial; padding: 20px; }
        table, th, td { border: 1px solid #888; border-collapse: collapse; padding: 8px; }
        table { width: 100%; margin-top: 20px; }
    </style>
<body>
<h2>Edit Vendor</h2>
<form method="post" enctype="multipart/form-data">
    <label>ID Pesanan:</label>
    <select name="order_id" required>
        <?php foreach ($orders as $order): ?>
            <option value="<?= $order['id'] ?>" <?= $vendor['order_id'] == $order['id'] ? 'selected' : '' ?>>#<?= $order['id'] ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Nama Vendor:</label>
    <input type="text" name="vendor_name" value="<?= htmlspecialchars($vendor['vendor_name']) ?>" required><br><br>

    <label>Kategori:</label>
    <select name="category" required>
        <?php
        $categories = ['Dekorasi', 'Wedding Organizer', 'Make Up', 'Catering', 'Fotografer'];
        foreach ($categories as $cat):
        ?>
            <option value="<?= $cat ?>" <?= $vendor['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Harga (Rp):</label>
    <input type="number" name="price" value="<?= $vendor['price'] ?>" required><br><br>

    <label>Komisi (Rp):</label>
    <input type="number" name="commission" value="<?= $vendor['commission'] ?>"><br><br>

    <label>No Telepon:</label>
    <input type="text" name="phone_number" value="<?= $vendor['phone_number'] ?>" required><br><br>

    <label>Alamat:</label>
    <textarea name="address" rows="3" required><?= htmlspecialchars($vendor['address']) ?></textarea><br><br>

    <label>Upload Nota Baru (opsional):</label>
    <input type="file" name="nota" accept=".jpg,.jpeg,.png,.pdf"><br><br>

    <button type="submit">Simpan Perubahan</button>
    <a href="admin_vendor.php">Batal</a>
</form>
</body>
</html>
