<?php
session_start();
include('db.php');

// Tampilkan error untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Pastikan hanya admin yang bisa mengakses halaman ini
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    die("Akses ditolak. Anda bukan admin.");
}

// Fungsi untuk logout
if (isset($_GET['logout'])) {
    session_unset(); // Menghapus semua data sesi
    session_destroy(); // Menghancurkan sesi
    header("Location: login.php");
    exit;
}

// Kueri untuk mengambil data feedback dan pesanan
try {
    $sql = "SELECT 
                u.username, 
                r.name AS room_name, 
                f.rating, 
                f.suggestion, 
                f.image_path
            FROM feedback f
            JOIN orders o ON f.order_id = o.id
            JOIN users u ON o.user_id = u.id
            JOIN rooms r ON o.room_id = r.id
            ORDER BY f.id DESC"; // Urutkan berdasarkan ID feedback terbaru

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Feedback Pengguna</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 20px;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        table th {
            background-color: #4CAF50;
            color: white;
        }
        h1 {
            text-align: center;
        }
        .button {
            display: inline-block;
            padding: 10px 15px;
            margin-top: 10px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .button:hover {
            background-color: #45a049;
        }
        .filter-form {
            text-align: center;
            margin-bottom: 20px;
        }
        .filter-form select, .filter-form button {
            padding: 10px;
            font-size: 16px;
            margin: 5px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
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

<h1>Laporan Feedback Pengguna</h1>

<!-- Tabel Feedback Pengguna -->
<div id="printableTable">
    <table>
        <tr>
            <th>Nama Pengguna</th>
            <th>Aula yang Dipesan</th>
            <th>Rating</th>
            <th>Saran</th>
            <th>Gambar</th>
        </tr>
        <?php if (!empty($feedbacks)): ?>
            <?php foreach ($feedbacks as $feedback): ?>
                <tr>
                    <td><?= htmlspecialchars($feedback['username']) ?></td>
                    <td><?= htmlspecialchars($feedback['room_name']) ?></td>
                    <td><?= htmlspecialchars($feedback['rating']) ?> / 5</td>
                    <td><?= htmlspecialchars($feedback['suggestion']) ?></td>
                    <td>
                        <?php if ($feedback['image_path']): ?>
                            <img src="<?= htmlspecialchars($feedback['image_path']) ?>" alt="Feedback Image" style="width: 100px; height: 100px;">
                        <?php else: ?>
                            No image
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="5">Tidak ada feedback yang tersedia.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>

<div style="text-align: center; margin: 20px;">
    <a href="laporan.php" class="button">Kembali ke Laporan</a>
</div>

</body>
</html>
