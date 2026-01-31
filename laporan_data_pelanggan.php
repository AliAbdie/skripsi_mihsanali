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

// Ambil data pengguna dengan role 'user' dari database
try {
    $sql = "SELECT id, username, phone_number, address, nik, role FROM users WHERE role = 'user'";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RESERVASI | Laporan Data Pelanggan</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th,
        td {
            border: 1px solid black;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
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
    <script>
    function printReport() {
        // Ambil elemen tabel yang ingin dicetak
        const tableContents = document.getElementById('printableTable').outerHTML;

        // Simpan konten halaman asli
        const originalContents = document.body.innerHTML;

        // Ganti konten halaman dengan tabel saja
        document.body.innerHTML = `<html><head><title>Cetak Laporan</title></head><body>${tableContents}</body></html>`;

        // Panggil fungsi cetak browser
        window.print();

        // Kembalikan konten halaman asli setelah selesai mencetak
        document.body.innerHTML = originalContents;
        
        // Reload halaman agar semua elemen kembali seperti semula
        window.location.reload();
    }
</script>

</head>
<body>

<!-- Tabel Laporan Data Pelanggan -->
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
    <table>
    <tr>
        <th>ID Pengguna</th>
        <th>Username</th>
        <th>No Telepon</th>
        <th>Alamat</th>
        <th>nik</th>
    </tr>
    <?php if (!empty($users)): ?>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['id']) ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['phone_number']) ?></td>
                <td><?= htmlspecialchars($user['address']) ?></td>
                <td><?= htmlspecialchars($user['nik']) ?></td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="4">Tidak ada data pelanggan.</td>
        </tr>
    <?php endif; ?>
</table>


    <div class="footer">
        <p>Banjarbaru, <span id="current-date"></span></p>
        <div class="signature">
            <br>
            <p>Kepala Balai Pelatihan Kesehatan</p>
            <br><br><br>
            <p>.....................................................</p>
        </div>
    </div>
        </div id="printableTable">
    <script>
        // Mengisi tanggal saat ini
        const dateElement = document.getElementById('current-date');
        const today = new Date();
        const options = { day: '2-digit', month: 'long', year: 'numeric' };
        dateElement.textContent = today.toLocaleDateString('id-ID', options);
    </script>

<div>
    <button class="button print-button" onclick="printReport()">Print</button>
    <a href="laporan.php" class="button">Kembali ke Laporan</a>
</div>

</body>
</html>

