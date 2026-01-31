<?php
session_start();
include('db.php');

// Pastikan hanya admin yang bisa mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Fungsi untuk logout
if (isset($_GET['logout'])) {
    session_unset(); // Menghapus semua data sesi
    session_destroy(); // Menghancurkan sesi
    header("Location: login.php"); // Arahkan ke halaman login
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Admin</title>
    <style>
        body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 800px;
    margin: 0; /* Hapus margin auto untuk meletakkan kontainer di kiri */
    padding: 20px;
}

.header {
    margin-bottom: 30px;
    text-align: left; /* Teks header rata kiri */
}

.button {
    display: block;
    width: 75%;
    padding: 15px;
    margin: 10px 0;
    background-color: rgb(56, 167, 210);
    color: white;
    border: none;
    font-size: 18px;
    text-align: center;
    cursor: pointer;
    border-radius: 30px; /* Sudut melengkung 30px */
    transition: transform 0.3s ease, background-color 0.3s ease; /* Tambahkan efek hover */
}

.button:hover {
    background-color: rgb(56, 140, 190); /* Warna lebih gelap saat hover */
    transform: scale(1.05); /* Sedikit memperbesar tombol saat hover */
}

    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Laporan Admin</h1>
        <p>Silakan pilih laporan yang ingin dilihat.</p>
    </div>

    <!-- Tombol-tombol laporan -->
    <a href="laporan_pemesanan.php">
        <button class="button">LAPORAN PEMESANAN</button>
    </a>

    <a href="laporan_kepuasan.php">
        <button class="button">LAPORAN KEPUASAN PELANGGAN</button>
    </a>

    <a href="laporan_data_pelanggan.php">
        <button class="button">LAPORAN DATA PELANGGAN</button>
    </a>

    <a href="laporan_pembayaran.php">
        <button class="button">LAPORAN PEMBAYARAN</button>
    </a>

    <a href="laporan_keuangan.php">
        <button class="button">LAPORAN KEUANGAN</button>
    </a>

    <a href="laporangedung.php">
        <button class="button">LAPORAN GEDUNG</button>
    </a>

    <a href="laporan_pemeliharaan.php">
        <button class="button">LAPORAN PEMELIHARAAN GEDUNG</button>
    </a>

    <a href="laporan_aset.php">
        <button class="button">LAPORAN ASET</button>
    </a>

    <!-- Tombol Kembali -->
    <a href="admin_dashboard.php">
        <button class="button" style="background-color: red;">KEMBALI</button>
    </a>
</div>

</body>
</html>
