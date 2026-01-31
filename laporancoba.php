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

// Menangani filter bulan dan tahun
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Ambil data pesanan dan harga dari database dengan filter bulan dan tahun
try {
    $sql = "
        SELECT 
            o.id AS order_id,
            u.username AS customer_name,
            o.order_date AS order_date,
            r.price AS room_price,
            r.name AS room_name,
            o.event_type AS event_type
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN rooms r ON o.room_id = r.id
        WHERE MONTH(o.order_date) = :month AND YEAR(o.order_date) = :year
        ORDER BY o.order_date ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':month', $selected_month, PDO::PARAM_INT);
    $stmt->bindParam(':year', $selected_year, PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hitung total pendapatan
    $total_income = 0;
    foreach ($orders as $order) {
        $total_income += $order['room_price'];
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Mendapatkan data bulan dan tahun untuk dropdown
$months = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$current_year = date('Y');

// Ambil total pengeluaran berdasarkan kategori dan filter bulan dan tahun
try {
    $sql_expenses = "
        SELECT 
            SUM(CASE WHEN category = 'listrik' THEN amount ELSE 0 END) AS electricity_expenses,
            SUM(CASE WHEN category = 'pdam' THEN amount ELSE 0 END) AS pdam_expenses,
            SUM(CASE WHEN category = 'perawatan' THEN amount ELSE 0 END) AS maintenance_expenses
        FROM expenses 
        WHERE MONTH(expense_date) = :month AND YEAR(expense_date) = :year";
    $stmt_expenses = $conn->prepare($sql_expenses);
    $stmt_expenses->bindParam(':month', $selected_month, PDO::PARAM_INT);
    $stmt_expenses->bindParam(':year', $selected_year, PDO::PARAM_INT);
    $stmt_expenses->execute();
    $expenses = $stmt_expenses->fetch(PDO::FETCH_ASSOC);

    $electricity_expenses = $expenses['electricity_expenses'] ?: 0;
    $pdam_expenses = $expenses['pdam_expenses'] ?: 0;
    $maintenance_expenses = $expenses['maintenance_expenses'] ?: 0;

    $total_expenses = $electricity_expenses + $pdam_expenses + $maintenance_expenses;
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Hitung laba bersih
$net_income = $total_income - $total_expenses;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RESERVASI | Laporan Keuangan</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 20px;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
            vertical-align: middle;
        }
        table th {
            background-color: #4CAF50;
            color: white;
        }
        h1 {
            text-align: center;
        }
        .total {
            font-weight: bold;
            text-align: right;
            margin-top: 10px;
        }
        .button {
            display: inline-block;
            padding: 10px 15px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        .button:hover {
            background-color: #45a049;
        }
        .filter-form {
            text-align: center;
            margin-bottom: 20px;
        }
        .filter-form select {
            padding: 5px;
            margin: 5px;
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

            // Reload halaman untuk mengembalikan event listener dan elemen lainnya
            window.location.reload();
        }
    </script>
</head>
<body>

<h1>Laporan Keuangan</h1>

<!-- Filter Form -->
<div class="filter-form">
    <form method="get" action="">
        <label for="month">Pilih Bulan:</label>
        <select name="month" id="month">
            <?php foreach ($months as $key => $month): ?>
                <option value="<?= $key ?>" <?= ($key == $selected_month) ? 'selected' : '' ?>><?= $month ?></option>
            <?php endforeach; ?>
        </select>

        <label for="year">Pilih Tahun:</label>
        <select name="year" id="year">
            <?php for ($i = $current_year - 5; $i <= $current_year + 5; $i++): ?>
                <option value="<?= $i ?>" <?= ($i == $selected_year) ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
        </select>

        <button type="submit" class="button">Filter</button>
    </form>
</div>

<!-- Tabel Data -->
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
    <table>
    <tr>
        <th>No</th>
        <th>Nama Pelanggan</th>
        <th>Tanggal</th>
        <th>Nama Aula dan Jenis Acara</th>
        <th>Debet </th>
        <th>Kredit </th>
    </tr>
    <?php if (!empty($orders)): ?>
        <?php foreach ($orders as $index => $order): ?>
            <tr>
                <td rowspan="2"><?= htmlspecialchars($order['order_id']) ?></td>
                <td rowspan="2"><?= htmlspecialchars($order['customer_name']) ?></td>
                <td rowspan="2"><?= htmlspecialchars($order['order_date']) ?></td>
                <td><?= htmlspecialchars($order['room_name']) ?></td>
                <td></td>
                <td rowspan="2"><?= number_format($order['room_price'], 0, ',', '.') ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars($order['event_type'] ?? '-') ?></td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="4">Listrik:</td>
            <td><?= number_format($electricity_expenses, 0, ',', '.') ?></td>
            <td></td>
        </tr>
        <tr>
            <td colspan="4">PDAM:</td>
            <td><?= number_format($pdam_expenses, 0, ',', '.') ?></td>
            <td></td>
        </tr>
        <tr>
            <td colspan="4">Perawatan:</td>
            <td><?= number_format($maintenance_expenses, 0, ',', '.') ?></td>
            <td></td>
        </tr>
        <tr>
            <td colspan="4" class="total">Total Pendapatan:</td>
            <td></td>
            <td class="total">Rp <?= number_format($total_income, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="4" class="total">Total Pengeluaran:</td>
            <td class="total">Rp <?= number_format($total_expenses, 0, ',', '.') ?></td>
            <td></td>
        </tr>
        <tr>
            <td colspan="4" class="total">Laba Bersih:</td>
            <td></td>
            <td class="total">Rp <?= number_format($net_income, 0, ',', '.') ?></td>
        </tr>
    <?php else: ?>
        <tr>
            <td colspan="6">Tidak ada data keuangan.</td>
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

<!-- Tombol Cetak -->
<button onclick="printTable()" class="button">Cetak Tabel</button>
<a href="laporan.php" class="button">Kembali ke Laporan</a>

</body>
</html>
