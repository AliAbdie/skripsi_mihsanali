<?php
$host = "localhost"; 
$username = "root"; 
$password = ""; 
$database = "user_system"; 

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil bulan dan tahun dari filter (default: bulan dan tahun sekarang)
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Query untuk mendapatkan total pengeluaran per kategori
$sql_summary = "SELECT category, SUM(amount) AS total_amount 
                FROM expenses 
                WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?
                GROUP BY category";
$stmt_summary = $conn->prepare($sql_summary);
$stmt_summary->bind_param("ii", $month, $year);
$stmt_summary->execute();
$result_summary = $stmt_summary->get_result();

// Query untuk mendapatkan total keseluruhan pengeluaran
$sql_total = "SELECT SUM(amount) AS total_expense 
              FROM expenses 
              WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?";
$stmt_total = $conn->prepare($sql_total);
$stmt_total->bind_param("ii", $month, $year);
$stmt_total->execute();
$result_total = $stmt_total->get_result();
$total_expense = $result_total->fetch_assoc()['total_expense'];

// Query untuk mendapatkan daftar pengeluaran secara detail
$sql_details = "SELECT category, amount, description, expense_date 
                FROM expenses 
                WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?
                ORDER BY expense_date ASC";
$stmt_details = $conn->prepare($sql_details);
$stmt_details->bind_param("ii", $month, $year);
$stmt_details->execute();
$result_details = $stmt_details->get_result();

// --- Query untuk Laporan Perbaikan ---
$sql_repairs = "SELECT tanggal_perbaikan, catatan, biaya_perbaikan 
                FROM repair_history
                WHERE MONTH(tanggal_perbaikan) = ? 
                  AND YEAR(tanggal_perbaikan) = ?
                ORDER BY tanggal_perbaikan ASC";
$stmt_repairs = $conn->prepare($sql_repairs);
$stmt_repairs->bind_param("ii", $month, $year);
$stmt_repairs->execute();
$result_repairs = $stmt_repairs->get_result();

// Hitung total biaya perbaikan
$sql_total_repair = "SELECT SUM(biaya_perbaikan) AS total_repair
                     FROM repair_history
                     WHERE MONTH(tanggal_perbaikan) = ? 
                       AND YEAR(tanggal_perbaikan) = ?";
$stmt_tr = $conn->prepare($sql_total_repair);
$stmt_tr->bind_param("ii", $month, $year);
$stmt_tr->execute();
$total_repair = $stmt_tr->get_result()->fetch_assoc()['total_repair'];

$grand_total = ($total_expense ?: 0) + ($total_repair ?: 0);
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pemeliharaan Gedung</title>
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
    .print-button {
        background-color: #007bff;
        color: white;
        margin-right: 10px;
        padding: 10px 15px;
        border-radius: 5px;
        cursor: pointer;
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

    /* Gaya khusus untuk cetak */
    @media print {
    body {
        margin: 0;
        padding: 0;
    }
    
    .print-button, .button, form {
        display: none; /* Sembunyikan tombol dan form filter saat cetak */
    }
    
    #printableTable {
        display: table; /* Pastikan semua elemen tetap dalam satu blok */
        width: 100%;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        page-break-inside: avoid; /* Hindari pemisahan tabel */
    }

    table th, table td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
        white-space: nowrap; /* Mencegah teks dalam sel terpotong */
    }

    .kop-surat, .footer {
        margin-bottom: 20px;
        page-break-inside: avoid; /* Mencegah pemisahan */
    }

    .kop-logo {
        width: 10%;
        margin-right: 20px;
    }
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

    <!-- Form Filter -->
    <form method="GET">
        <label for="month">Pilih Bulan:</label>
        <select name="month" id="month">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= str_pad($m, 2, '0', STR_PAD_LEFT) ?>" <?= ($month == $m) ? 'selected' : '' ?>>
                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                </option>
            <?php endfor; ?>
        </select>

        <label for="year">Pilih Tahun:</label>
        <select name="year" id="year">
            <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                <option value="<?= $y ?>" <?= ($year == $y) ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>

        <button type="submit">Tampilkan</button>
    </form>

    <h3>Laporan Pengeluaran (<?= date('F Y', mktime(0, 0, 0, $month, 1, $year)) ?>)</h3>
<table>
    <tr>
        <th>Tanggal</th>
        <th>Kategori</th>
        <th>Jumlah (Rp)</th>
        <th>Deskripsi</th>
    </tr>

    <?php 
    $currentCategory = null;
    while ($row = $result_details->fetch_assoc()): 
        // Jika kategori baru, tambahkan baris kategori ringkasan
        if ($currentCategory !== $row['category']) {
            $currentCategory = $row['category'];

            // Ambil total pengeluaran per kategori
            $stmt_category = $conn->prepare("SELECT SUM(amount) AS total FROM expenses WHERE category = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
            $stmt_category->bind_param("sii", $currentCategory, $month, $year);
            $stmt_category->execute();
            $result_category = $stmt_category->get_result();
            $total_category = $result_category->fetch_assoc()['total'];
    ?>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <td colspan="2"><?= htmlspecialchars($currentCategory) ?></td>
            <td>Rp <?= number_format($total_category, 0, ',', '.') ?></td>
            <td>Total per kategori</td>
        </tr>
    <?php } ?>

        <tr>
            <td><?= date('d-m-Y', strtotime($row['expense_date'])) ?></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td>Rp <?= number_format($row['amount'], 0, ',', '.') ?></td>
            <td><?= htmlspecialchars($row['description']) ?></td>
        </tr>
    <?php endwhile; ?>

    <!-- Baris total keseluruhan -->
    <tr style="background-color: #4CAF50; color: white; font-weight: bold;">
        <td colspan="2">Total Keseluruhan</td>
        <td>Rp <?= number_format($total_expense, 0, ',', '.') ?></td>
        <td></td>
    </tr>
</table>

<h3>Laporan Perbaikan (<?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>)</h3>
<table>
    <thead>
        <tr>
            <th>Tanggal Perbaikan</th>
            <th>Catatan</th>
            <th>Biaya Perbaikan (Rp)</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($result_repairs->num_rows): ?>
        <?php while ($row = $result_repairs->fetch_assoc()): ?>
        <tr>
            <td><?= date('d-m-Y', strtotime($row['tanggal_perbaikan'])) ?></td>
            <td><?= htmlspecialchars($row['catatan']) ?></td>
            <td><?= number_format($row['biaya_perbaikan'], 2, ',', '.') ?></td>
        </tr>
        <?php endwhile; ?>
        <tr style="font-weight:bold; background:#f2f2f2;">
            <td colspan="2" style="text-align:right;">Total Biaya Perbaikan</td>
            <td>Rp <?= number_format($total_repair ?: 0, 2, ',', '.') ?></td>
        </tr>
    <?php else: ?>
        <tr>
            <td colspan="3">Tidak ada data perbaikan ditemukan.</td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

<div style="border: 2px solidrgb(0, 0, 0); padding: 15px; margin-top: 20px; background-color: #f9f9f9;">
    <h3 style="text-align:right; margin: 0;">
        Total Keseluruhan Pengeluaran dan Perbaikan:
        <span>
            Rp <?= number_format($grand_total, 0, ',', '.') ?>
        </span>
    </h3>
</div>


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

<div>
    <button class="print-button" onclick="printTable()">Print</button>
    <a href="laporan.php">
        <button class="button" style="background-color: red;">Kembali</button>
    </a>
</div>

</body>
</html>

<?php
// Tutup koneksi database
$conn->close();
?>
