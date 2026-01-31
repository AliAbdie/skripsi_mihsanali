<?php
session_start();
require 'db.php';

if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

$order_id = $_GET['order_id'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$order_id) {
    header("Location: user_dashboard.php");
    exit;
}

// Ambil data pemesanan
$sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || $order['status'] !== 'pending') {
    echo "Pemesanan tidak ditemukan atau sudah diproses.";
    exit;
}

// Ambil daftar aula
$stmt_rooms = $conn->query("SELECT * FROM rooms");
$rooms = $stmt_rooms->fetchAll(PDO::FETCH_ASSOC);

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = $_POST['room_id'];
    $order_date = $_POST['order_date'];
    $payment_method = $_POST['payment_method'];
    $event_type = $_POST['event_type'];

    // Cek apakah tanggal baru bentrok dengan pesanan lain (kecuali dirinya sendiri)
    $stmt_check = $conn->prepare("SELECT COUNT(*) FROM orders WHERE room_id = ? AND order_date = ? AND id != ?");
    $stmt_check->execute([$room_id, $order_date, $order_id]);
    $conflict = $stmt_check->fetchColumn();

    if ($conflict > 0) {
        $error = "Tanggal yang dipilih sudah dipesan!";
    } else {
        $stmt_update = $conn->prepare("UPDATE orders SET room_id = ?, order_date = ?, payment_method = ?, event_type = ? WHERE id = ?");
        $stmt_update->execute([$room_id, $order_date, $payment_method, $event_type, $order_id]);

        header("Location: user_dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Pemesanan</title>
    <link rel="stylesheet" href="modern.css">
</head>
<body>
    <h2>Edit Pemesanan</h2>
    <?php if (isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST">
        <label>Aula:</label>
        <select name="room_id" required>
            <?php foreach ($rooms as $room): ?>
                <option value="<?= $room['id'] ?>" <?= $room['id'] == $order['room_id'] ? 'selected' : '' ?>>
                    <?= $room['name'] ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <label>Tanggal:</label>
        <input type="date" name="order_date" value="<?= $order['order_date'] ?>" required><br>

        <label>Metode Pembayaran:</label>
        <select name="payment_method" required>
            <option value="cash" <?= $order['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
            <option value="transfer" <?= $order['payment_method'] === 'transfer' ? 'selected' : '' ?>>Transfer</option>
        </select><br>

        <label>Jenis Acara:</label>
        <select name="event_type">
            <option value="pernikahan" <?= $order['event_type'] === 'pernikahan' ? 'selected' : '' ?>>Pernikahan</option>
            <option value="aqiqah" <?= $order['event_type'] === 'aqiqah' ? 'selected' : '' ?>>Aqiqah</option>
            <option value="seminar" <?= $order['event_type'] === 'seminar' ? 'selected' : '' ?>>Seminar</option>
            <option value="rapat" <?= $order['event_type'] === 'rapat' ? 'selected' : '' ?>>Rapat</option>
            <option value="lainnya" <?= $order['event_type'] === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
        </select><br><br>

        <button type="submit">Update Pemesanan</button>
        <a href="user_dashboard.php">Batal</a>
    </form>
</body>
</html>
