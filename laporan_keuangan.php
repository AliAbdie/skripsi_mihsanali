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
            r.name AS room_name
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

// Ambil total biaya perbaikan dari repair_history
try {
    $sql_repair = "
        SELECT SUM(biaya_perbaikan) AS total_repair_cost 
        FROM repair_history 
        WHERE MONTH(tanggal_perbaikan) = :month AND YEAR(tanggal_perbaikan) = :year";
    $stmt_repair = $conn->prepare($sql_repair);
    $stmt_repair->bindParam(':month', $selected_month, PDO::PARAM_INT);
    $stmt_repair->bindParam(':year', $selected_year, PDO::PARAM_INT);
    $stmt_repair->execute();
    $repair = $stmt_repair->fetch(PDO::FETCH_ASSOC);

    $total_repair_cost = $repair['total_repair_cost'] ?: 0;

    // Update total expenses agar mencakup biaya perbaikan
    $total_expenses += $total_repair_cost;
} catch (PDOException $e) {
    die("Error (biaya perbaikan): " . $e->getMessage());
}

// 1) Siapkan array “ledger” yang menggabungkan orders, expenses, dan repair_history
$ledger = [];

// Tambahkan semua order sebagai debit
foreach ($orders as $o) {
    $ledger[] = [
        'date'  => $o['order_date'],
        'desc'  => "Pendapatan: {$o['room_name']} ({$o['customer_name']})",
        'debit' => $o['room_price'],
        'credit'=> 0,
    ];
}

// Ambil detail expense
$stmt_e = $conn->prepare(
    "SELECT expense_date, category, amount 
     FROM expenses 
     WHERE MONTH(expense_date)=:m AND YEAR(expense_date)=:y"
);
$stmt_e->bindParam(':m', $selected_month, PDO::PARAM_INT);
$stmt_e->bindParam(':y', $selected_year, PDO::PARAM_INT);
$stmt_e->execute();
while ($r = $stmt_e->fetch(PDO::FETCH_ASSOC)) {
    $ledger[] = [
        'date'   => $r['expense_date'],
        'desc'   => "Pengeluaran: {$r['category']}",
        'debit'  => 0,
        'credit' => $r['amount'],
    ];
}

// Ambil detail repair_history
$stmt_rh = $conn->prepare(
    "SELECT tanggal_perbaikan, catatan, biaya_perbaikan 
     FROM repair_history 
     WHERE MONTH(tanggal_perbaikan)=:m AND YEAR(tanggal_perbaikan)=:y"
);
$stmt_rh->bindParam(':m', $selected_month, PDO::PARAM_INT);
$stmt_rh->bindParam(':y', $selected_year, PDO::PARAM_INT);
$stmt_rh->execute();
while ($r = $stmt_rh->fetch(PDO::FETCH_ASSOC)) {
    $ledger[] = [
        'date'   => $r['tanggal_perbaikan'],
        'desc'   => "Perbaikan: {$r['catatan']}",
        'debit'  => 0,
        'credit' => $r['biaya_perbaikan'],
    ];
}
// Ambil detail penyusutan aset
$stmt_depreciation = $conn->prepare(
    "SELECT nama_aset, tanggal_perolehan, harga_aset, masa_manfaat_tahun 
     FROM assets"
);
$stmt_depreciation->execute();

while ($aset = $stmt_depreciation->fetch(PDO::FETCH_ASSOC)) {
    $tgl_perolehan = new DateTime($aset['tanggal_perolehan']);
    $laporan_bulan = new DateTime("{$selected_year}-{$selected_month}-01");

    // Jika aset belum diperoleh, skip
    if ($tgl_perolehan > $laporan_bulan) continue;

    // Hitung umur aset dalam bulan
    $selisih_bulan = ($laporan_bulan->format('Y') - $tgl_perolehan->format('Y')) * 12
                   + ($laporan_bulan->format('m') - $tgl_perolehan->format('m'));

    // Hitung batas penyusutan maksimal (dalam bulan)
    $maks_bulan = $aset['masa_manfaat_tahun'] * 12;

    // Jika umur aset lebih dari masa manfaat, skip
    if ($selisih_bulan >= $maks_bulan) continue;

    // Hitung penyusutan bulanan
    $penyusutan_bulanan = 0;
    if ($aset['masa_manfaat_tahun'] > 0) {
        $penyusutan_bulanan = $aset['harga_aset'] / ($aset['masa_manfaat_tahun'] * 12);
    }

    // Masukkan ke ledger
    $ledger[] = [
        'date'   => $laporan_bulan->format('Y-m-d'),
        'desc'   => "Penyusutan: {$aset['nama_aset']}",
        'debit'  => 0,
        'credit' => round($penyusutan_bulanan, 2),
    ];

    $total_expenses += $penyusutan_bulanan;
}



// 2) Urutkan berdasarkan tanggal
usort($ledger, function($a, $b){
    return strcmp($a['date'], $b['date']);
});

// 3) Hitung total debit & kredit
$total_debit  = array_sum(array_column($ledger, 'debit'));
$total_credit = array_sum(array_column($ledger, 'credit'));
$net_income   = $total_debit - $total_credit;

// Ambil total komisi vendor
try {
    $sql_commission = "
        SELECT SUM(v.commission) AS total_commission
        FROM vendors v
        JOIN orders o ON v.order_id = o.id
        WHERE MONTH(o.order_date) = :month AND YEAR(o.order_date) = :year";
    $stmt_commission = $conn->prepare($sql_commission);
    $stmt_commission->bindParam(':month', $selected_month, PDO::PARAM_INT);
    $stmt_commission->bindParam(':year', $selected_year, PDO::PARAM_INT);
    $stmt_commission->execute();
    $result_commission = $stmt_commission->fetch(PDO::FETCH_ASSOC);
    $total_commission = $result_commission['total_commission'] ?: 0;

    // Tambahkan komisi vendor ke total pendapatan
    $total_income += $total_commission;
} catch (PDOException $e) {
    die("Error (komisi vendor): " . $e->getMessage());
}
// Tambahkan komisi vendor ke ledger
$stmt_v = $conn->prepare("
    SELECT v.commission, v.vendor_name, o.order_date
    FROM vendors v
    JOIN orders o ON v.order_id = o.id
    WHERE MONTH(o.order_date) = :m AND YEAR(o.order_date) = :y
");
$stmt_v->bindParam(':m', $selected_month, PDO::PARAM_INT);
$stmt_v->bindParam(':y', $selected_year, PDO::PARAM_INT);
$stmt_v->execute();

while ($v = $stmt_v->fetch(PDO::FETCH_ASSOC)) {
    if ($v['commission'] > 0) {
        $ledger[] = [
            'date'  => $v['order_date'],
            'desc'  => "Komisi Vendor: {$v['vendor_name']}",
            'debit' => $v['commission'],
            'credit'=> 0,
        ];
    }
}
$net_income = $total_debit - $total_credit;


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
            text-align: left;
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
        }.kop-surat {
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
            <?php for ($i = $current_year - 5; $i <= $current_year + 10; $i++): ?>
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
    <thead>
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Uraian</th>
            <th>Debit (Rp)</th>
            <th>Kredit (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($ledger as $i => $row): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><?= date('d-m-Y', strtotime($row['date'])) ?></td>
            <td><?= htmlspecialchars($row['desc']) ?></td>
            <td style="text-align:right;">
                <?= $row['debit'] ? number_format($row['debit'],0,',','.') : '-' ?>
            </td>
            <td style="text-align:right;">
                <?= $row['credit'] ? number_format($row['credit'],0,',','.') : '-' ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <!-- Baris totals -->
        <tr style="font-weight:bold; background:#f2f2f2;">
            <td colspan="3" style="text-align:right;">Total</td>
            <td style="text-align:right;"><?= number_format($total_debit,0,',','.') ?></td>
            <td style="text-align:right;"><?= number_format($total_credit,0,',','.') ?></td>
        </tr>
        <tr style="font-weight:bold; background:#ddd;">
            <td colspan="3" style="text-align:right;">Laba Bersih</td>
            <td colspan="2" style="text-align:right; color:<?= $net_income>=0 ?>">
                <?= number_format($net_income,0,',','.') ?>
            </td>
        </tr>
    </tbody>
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