<?php
session_start();
include('db.php');

if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: admin_expenses.php");
    exit;
}

// Ambil data
$stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
$stmt->execute([$id]);
$expense = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$expense) {
    echo "Data tidak ditemukan.";
    exit;
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];
    $expense_date = $_POST['expense_date'];
    $bukti_nama = $expense['bukti_bayar'];

    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/pengeluaran/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        if ($bukti_nama && file_exists($upload_dir . $bukti_nama)) {
            unlink($upload_dir . $bukti_nama);
        }

        $tmp_name = $_FILES['bukti_bayar']['tmp_name'];
        $nama_file = basename($_FILES['bukti_bayar']['name']);
        $bukti_nama = time() . '_' . $nama_file;

        move_uploaded_file($tmp_name, $upload_dir . $bukti_nama);
    }

    $stmt = $conn->prepare("UPDATE expenses SET category=?, amount=?, description=?, expense_date=?, bukti_bayar=? WHERE id=?");
    $stmt->execute([$category, $amount, $description, $expense_date, $bukti_nama, $id]);

    header("Location: admin_expenses.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Pengeluaran</title>
</head>
<body>
<h2>Edit Data Pengeluaran</h2>
<form method="post" enctype="multipart/form-data">
    <label for="category">Kategori:</label>
    <select name="category" required>
        <?php
        $categories = ['Listrik', 'PDAM', 'Perawatan', 'Lainnya'];
        foreach ($categories as $cat) {
            $selected = $expense['category'] === $cat ? 'selected' : '';
            echo "<option value='$cat' $selected>$cat</option>";
        }
        ?>
    </select><br><br>

    <label>Jumlah (Rp):</label>
    <input type="number" name="amount" step="0.01" value="<?= $expense['amount'] ?>" required><br><br>

    <label>Deskripsi:</label>
    <textarea name="description" rows="3"><?= htmlspecialchars($expense['description']) ?></textarea><br><br>

    <label>Tanggal Pengeluaran:</label>
    <input type="date" name="expense_date" value="<?= $expense['expense_date'] ?>" required><br><br>

    <label>Upload Bukti Bayar Baru (Opsional):</label>
    <input type="file" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf"><br><br>

    <button type="submit">Simpan Perubahan</button>
    <a href="admin_expenses.php">Batal</a>
</form>
</body>
</html>
