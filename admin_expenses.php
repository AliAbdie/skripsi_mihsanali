<?php
session_start();
include('db.php');

// Pastikan hanya admin yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Proses tambah data pengeluaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category'], $_POST['amount'], $_POST['expense_date'])) {
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];
    $expense_date = $_POST['expense_date'];

    // Upload file bukti bayar
    $bukti_nama = null;
    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/pengeluaran/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $tmp_name = $_FILES['bukti_bayar']['tmp_name'];
        $nama_file = basename($_FILES['bukti_bayar']['name']);
        $nama_file_unik = time() . '_' . $nama_file;

        move_uploaded_file($tmp_name, $upload_dir . $nama_file_unik);
        $bukti_nama = $nama_file_unik;
    }

    $sql = "INSERT INTO expenses (category, amount, description, expense_date, bukti_bayar) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$category, $amount, $description, $expense_date, $bukti_nama]);

    header("Location: admin_expenses.php");
    exit;
}


// Ambil semua data pengeluaran untuk ditampilkan
$sql = "SELECT * FROM expenses ORDER BY expense_date DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hapus data pengeluaran jika ada parameter delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Hapus file jika ada
    $stmt = $conn->prepare("SELECT bukti_bayar FROM expenses WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetchColumn();
    if ($file && file_exists("uploads/pengeluaran/$file")) {
        unlink("uploads/pengeluaran/$file");
    }

    // Hapus data dari database
    $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ?");
    $stmt->execute([$id]);

    header("Location: admin_expenses.php");
    exit;
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengeluaran Admin</title>
    <link rel="stylesheet" href="pengeluaran.css">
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

    <h1>Kelola Pengeluaran</h1>

    <h2>Tambah Pengeluaran Baru</h2>
    <form method="post" enctype="multipart/form-data">
        <label for="category">Kategori:</label>
        <select id="category" name="category" required>
            <option value="Listrik">Listrik</option>
            <option value="PDAM">PDAM</option>
            <option value="Perawatan">Perawatan</option>
            <option value="Lainnya">Lainnya</option>
        </select>
        <br><br>

        <label for="amount">Jumlah (Rp):</label>
        <input type="number" id="amount" name="amount" step="0.01" required>
        <br><br>

        <label for="description">Deskripsi (Opsional):</label>
        <textarea id="description" name="description" rows="3"></textarea>
        <br><br>

        <label for="expense_date">Tanggal Pengeluaran:</label>
        <input type="date" id="expense_date" name="expense_date" required>
        <br><br>

        <label for="bukti_bayar">Upload Bukti Bayar (PDF/JPG/PNG):</label>
<input type="file" id="bukti_bayar" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf">
<br><br>

        <button type="submit">Simpan Pengeluaran</button>
    </form>

    <hr>

    <h2>Daftar Pengeluaran</h2>
    <?php if (count($expenses) > 0): ?>
        <table>
    <tr>
        <th>ID</th>
        <th>Kategori</th>
        <th>Jumlah (Rp)</th>
        <th>Deskripsi</th>
        <th>Tanggal</th>
        <th>Dibuat Pada</th>
        <th>Nota</th>
        <th>Aksi</th> <!-- Tambahan -->
    </tr>
    <?php foreach ($expenses as $expense): ?>
        <tr>
            <td><?= htmlspecialchars($expense['id']) ?></td>
            <td><?= htmlspecialchars($expense['category']) ?></td>
            <td>Rp <?= number_format($expense['amount'], 2, ',', '.') ?></td>
            <td><?= htmlspecialchars($expense['description']) ?></td>
            <td><?= htmlspecialchars($expense['expense_date']) ?></td>
            <td><?= htmlspecialchars($expense['created_at']) ?></td>
            <td>
                <?php if ($expense['bukti_bayar']): ?>
                    <a href="uploads/pengeluaran/<?= htmlspecialchars($expense['bukti_bayar']) ?>" target="_blank">Lihat</a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
            <td>
                <a href="edit_expense.php?id=<?= $expense['id'] ?>">Edit</a> |
                <a href="admin_expenses.php?delete=<?= $expense['id'] ?>" onclick="return confirm('Yakin ingin menghapus pengeluaran ini?')">Hapus</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

    <?php else: ?>
        <p>Tidak ada data pengeluaran.</p>
    <?php endif; ?>

</body>
</html>
