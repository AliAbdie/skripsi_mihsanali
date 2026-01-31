<?php
require 'db.php'; // Pastikan koneksi database

// Ambil bulan dan tahun dari input atau default ke bulan ini
$month = isset($_GET['month']) ? (int) $_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int) $_GET['year'] : date('Y');

// Ambil jumlah hari dalam bulan yang dipilih
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);

// Ambil daftar ruangan
$rooms_query = $conn->query("SELECT id, name FROM rooms");
$rooms = $rooms_query->fetchAll(PDO::FETCH_ASSOC);

// Inisialisasi array untuk menyimpan data
$availability = [];

// Loop setiap tanggal dalam bulan yang dipilih
for ($day = 1; $day <= $days_in_month; $day++) {
    $date = sprintf("%04d-%02d-%02d", $year, $month, $day);
    $availability[$date] = [];

    foreach ($rooms as $room) {
        $room_id = $room['id'];

        // Cek apakah tanggal ini sudah dipesan
        $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE room_id = :room_id AND order_date = :date");
        $stmt->bindParam(":room_id", $room_id, PDO::PARAM_INT);
        $stmt->bindParam(":date", $date, PDO::PARAM_STR);
        $stmt->execute();
        $is_booked = $stmt->fetchColumn() > 0;

        // Simpan status ketersediaan
        $availability[$date][$room['name']] = $is_booked ? 'Sudah Dipesan' : 'Tersedia';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Ketersediaan Ruangan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 20px;
            text-align: center;
        }
        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            color: #333;
        }
        select, button {
            padding: 10px;
            font-size: 16px;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #007BFF;
            color: white;
        }
        .available {
            background-color: #d4edda;
            color: #155724;
        }
        .full {
            background-color: #f8d7da;
            color: #721c24;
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
        // Panggil fungsi cetak browser
        window.print();
    }
</script>
</head>
<body>

<div class="container">
    <h2>Laporan Ketersediaan Ruangan</h2>

    <!-- Form Pilihan Bulan dan Tahun -->
    <form method="GET">
        <label for="month">Pilih Bulan:</label>
        <select name="month" id="month">
            <?php
            for ($m = 1; $m <= 12; $m++) {
                $selected = ($m == $month) ? "selected" : "";
                echo "<option value='$m' $selected>" . date("F", mktime(0, 0, 0, $m, 1)) . "</option>";
            }
            ?>
        </select>

        <label for="year">Pilih Tahun:</label>
        <select name="year" id="year">
            <?php
            for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++) {
                $selected = ($y == $year) ? "selected" : "";
                echo "<option value='$y' $selected>$y</option>";
            }
            ?>
        </select>

        <button type="submit">Lihat Laporan</button>
    </form>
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

    <h2>Laporan Ketersediaan Ruangan</h2>

    <table>
        <tr>
            <th>Tanggal</th>
            <?php foreach ($rooms as $room): ?>
                <th><?= htmlspecialchars($room['name']) ?></th>
            <?php endforeach; ?>
        </tr>
        
        <?php foreach ($availability as $date => $room_statuses): ?>
            <tr>
                <td><?= $date ?></td>
                <?php foreach ($room_statuses as $status): ?>
                    <td class="<?= $status === 'Tersedia' ? 'available' : 'full' ?>">
                        <?= $status ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>

    <!-- Tambahkan Footer ke dalam #printableTable -->
    <div class="footer">
        <p>Banjarbaru, <span id="current-date"></span></p>
        <div class="signature">
            <br>
            <p>Kepala Balai Pelatihan Kesehatan</p>
            <br><br><br>
            <p>.....................................................</p>
        </div>
    </div>
</div>

<div>
    <button class="print-button" onclick="printTable()">Print</button>
    <a href="laporan.php">
        <button class="button" style="background-color: red;">Kembali</button>
    </a>
</div>

<script>
function printTable() {
    var printContents = document.getElementById('printableTable').innerHTML;
    var originalContents = document.body.innerHTML;

    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
}

// Menampilkan tanggal saat ini di footer
const dateElement = document.getElementById('current-date');
const today = new Date();
const options = { day: '2-digit', month: 'long', year: 'numeric' };
dateElement.textContent = today.toLocaleDateString('id-ID', options);
</script>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #printableTable, #printableTable * {
        visibility: visible;
    }
    #printableTable {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
}
</style>
<script>
function printTable() {
    var printContents = document.getElementById('printableTable').innerHTML;
    var originalContents = document.body.innerHTML;

    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
}
</script>

</body>
</html>
