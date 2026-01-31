<?php
session_start();
include('db.php');

// Pastikan hanya user yang bisa mengakses
if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['order_id'])) {
    echo "ID pesanan tidak ditemukan.";
    exit;
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Ambil data pesanan
$sql = "SELECT o.id, o.order_date, o.payment_method, o.status, o.event_type, r.name AS room_name, u.username
        FROM orders o
        JOIN rooms r ON o.room_id = r.id
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "Pesanan tidak ditemukan.";
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Bukti Pemesanan</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .bukti { border: 1px solid #000; padding: 20px; width: 600px; margin: 50px auto; }
        h2 { text-align: center; }
        .print-btn { text-align: center; margin-top: 20px; }
        @media print {
            .print-btn { display: none; }
        }
        .kop-surat {
            text-align: center;
            border-bottom: 2px solid black;
            padding-bottom: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .kop-logo {
            width: 10%;
            margin-right: 20px;
        }

        .kop-content {
            text-align: center;
            width: 80%;
        }

        .kop-content h1 {
            margin: 0;
            margin-right: 45px;
            font-size: 22px;
            text-transform: uppercase;
        }

        .kop-content h2 {
            margin: 0;
            margin-right: 50px;
            font-size: 20px;
        }

        .kop-content p {
            margin: 5px 0;
            margin-right: 40px;
            font-size: 16px;
        }

        img {
            width: 100%;
            max-width: 70px;
        }

        .judul-laporan {
            text-align: center;
            margin: 20px 0;
            margin-left: 35px;
            font-size: 22px;
            font-weight: bold;
        }
        .footer {
            margin-top: 40px;
            text-align: right;
        }
        .footer .signature {
            text-align: right;
            margin-right: 50px;
        }
        .date {
            text-align: right;
            margin-top: 20px;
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
        .print-button {
            background-color: #007bff;
            color: white;
            margin-right: 10px;
        }
        .print-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div id="printableTable">
 <!-- Kop Surat -->
 <div class="kop-surat">
        <img src="logo_b.png" alt="Logo Provinsi" class="kop-logo">
        <div class="kop-content">
            <h1>PEMERINTAH PROVINSI KALIMANTAN SELATAN</h1>
            <h2>DINAS KESEHATAN</h2>
            <h2>BALAI PELATIHAN KESEHATAN</h2>
            <p>Jalan H.Mistar Tjokrokusumo No.5A Banjarbaru Kode Pos 70714</p>
            <p>Telepon: (0511) 4772017</p>
            <p>Email: info@bapelkes.kalselprov.go.id &nbsp; | &nbsp;Website: www.bapelkes.kalselprov.go.id</p>
        </div>
    </div>
    <div class="bukti">
        <h2>Bukti Pemesanan Aula</h2>
        <p><strong>ID Pemesanan:</strong> <?= $order['id'] ?></p>
        <p><strong>Nama Pengguna:</strong> <?= htmlspecialchars($order['username']) ?></p>
        <p><strong>Nama Aula:</strong> <?= $order['room_name'] ?></p>
        <p><strong>Tanggal Pemesanan:</strong> <?= $order['order_date'] ?></p>
        <p><strong>Metode Pembayaran:</strong> <?= ucfirst($order['payment_method']) ?></p>
        <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
        <p><strong>Jenis Acara:</strong> <?= $order['event_type'] ?: '-' ?></p>
        
        <div class="print-btn">
            <button onclick="window.print()">Cetak Bukti</button>
            <a href="user_dashboard.php" class="button">Kembali</a>
        </div>
    </div>
</body>
</html>
