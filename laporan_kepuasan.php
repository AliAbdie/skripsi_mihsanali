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

// Ambil bulan dan tahun dari input GET
$month = isset($_GET['month']) ? $_GET['month'] : '';
$year = isset($_GET['year']) ? $_GET['year'] : '';

// Kueri untuk mengambil data feedback dan pesanan
try {
    $sql = "SELECT 
            u.username, 
            u.phone_number,
            r.name AS room_name, 
            f.rating, 
            f.suggestion, 
            f.image_path
        FROM feedback f
        JOIN orders o ON f.order_id = o.id
        JOIN users u ON o.user_id = u.id
        JOIN rooms r ON o.room_id = r.id";


    // Jika bulan dan tahun dipilih, tambahkan filter pada query
    if (!empty($month) && !empty($year)) {
        $sql .= " WHERE MONTH(o.order_date) = :month AND YEAR(o.order_date) = :year";
    }

    $sql .= " ORDER BY f.id DESC"; // Urutkan berdasarkan ID feedback terbaru

    $stmt = $conn->prepare($sql);

    // Bind parameter jika bulan dan tahun dipilih
    if (!empty($month) && !empty($year)) {
        $stmt->bindParam(':month', $month, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year, PDO::PARAM_INT);
    }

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
    <title>RESERVASI | Laporan Feedback Pengguna</title>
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
        .print-button {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            border: none;
        }
        .print-button:hover {
            background-color: #0056b3;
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
    </style>
    <script>
        function printTable() {
            // Ambil elemen tabel
            const tableContents = document.getElementById('printableTable').outerHTML;

            // Simpan konten halaman asli
            const originalContents = document.body.innerHTML;

            // Ganti konten halaman dengan elemen tabel saja
            document.body.innerHTML = `<html><head><title>Cetak Laporan</title></head><body>${tableContents}</body></html>`;

            // Panggil fungsi cetak browser
            window.print();

            // Kembalikan konten halaman asli
            document.body.innerHTML = originalContents;
        }
    </script>
</head>
<body>
<!-- Filter Form -->
<div class="filter-form">
    <form method="GET" action="">
        <label for="month">Pilih Bulan:</label>
        <select name="month" id="month">
            <option value="">Semua Bulan</option>
            <option value="01" <?= ($month == '01') ? 'selected' : '' ?>>Januari</option>
            <option value="02" <?= ($month == '02') ? 'selected' : '' ?>>Februari</option>
            <option value="03" <?= ($month == '03') ? 'selected' : '' ?>>Maret</option>
            <option value="04" <?= ($month == '04') ? 'selected' : '' ?>>April</option>
            <option value="05" <?= ($month == '05') ? 'selected' : '' ?>>Mei</option>
            <option value="06" <?= ($month == '06') ? 'selected' : '' ?>>Juni</option>
            <option value="07" <?= ($month == '07') ? 'selected' : '' ?>>Juli</option>
            <option value="08" <?= ($month == '08') ? 'selected' : '' ?>>Agustus</option>
            <option value="09" <?= ($month == '09') ? 'selected' : '' ?>>September</option>
            <option value="10" <?= ($month == '10') ? 'selected' : '' ?>>Oktober</option>
            <option value="11" <?= ($month == '11') ? 'selected' : '' ?>>November</option>
            <option value="12" <?= ($month == '12') ? 'selected' : '' ?>>Desember</option>
        </select>

        <label for="year">Pilih Tahun:</label>
        <select name="year" id="year">
            <?php
            // Menampilkan tahun dari 2020 hingga 2050
            for ($i = 2024; $i <= 2040; $i++) {
                echo "<option value='$i' " . (($year == $i) ? 'selected' : '') . ">$i</option>";
            }
            ?>
        </select>

        <button type="submit">Filter</button>
    </form>
</div>
<div id="printableTable">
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
<!-- Tabel Feedback Pengguna -->
    <table>
    <tr>
        <th>Nama Pengguna</th>
        <th>No. Telepon</th>
        <th>Aula yang Dipesan</th>
        <th>Rating</th>
        <th>Saran</th>
        <th>Gambar</th>
    </tr>
    <?php if (!empty($feedbacks)): ?>
        <?php foreach ($feedbacks as $feedback): ?>
            <tr>
                <td><?= htmlspecialchars($feedback['username']) ?></td>
                <td><?= htmlspecialchars($feedback['phone_number']) ?></td>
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
            <td colspan="6">Tidak ada feedback yang tersedia.</td>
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
</div>

<div style="text-align: center; margin: 20px;">
    <button onclick="printTable()" class="print-button">Print Tabel</button>
    <a href="laporan.php" class="button">Kembali ke Laporan</a>
</div>

</body>
</html>
