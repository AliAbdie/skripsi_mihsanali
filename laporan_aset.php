<?php
// laporan_aset.php
$host = 'localhost';
$db   = 'user_system';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit("Connection failed: " . $e->getMessage());
}

// Ambil filter dari form
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';

// Query dasar
$sql = "SELECT * FROM assets WHERE 1";
$params = [];

// Tambahkan filter jika ada
if (!empty($bulan)) {
    $sql .= " AND MONTH(tanggal_perolehan) = :bulan";
    $params[':bulan'] = $bulan;
}
if (!empty($tahun)) {
    $sql .= " AND YEAR(tanggal_perolehan) = :tahun";
    $params[':tahun'] = $tahun;
}

$sql .= " ORDER BY tanggal_perolehan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$aset = $stmt->fetchAll();

// Ambil filter dari form
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';
$nama_aset = $_GET['nama_aset'] ?? '';
$lokasi = $_GET['lokasi'] ?? '';
$kondisi = $_GET['kondisi'] ?? '';

// Query dasar
$sql = "SELECT * FROM assets WHERE 1";
$params = [];

// Filter bulan dan tahun
if (!empty($bulan)) {
    $sql .= " AND MONTH(tanggal_perolehan) = :bulan";
    $params[':bulan'] = $bulan;
}
if (!empty($tahun)) {
    $sql .= " AND YEAR(tanggal_perolehan) = :tahun";
    $params[':tahun'] = $tahun;
}

// Filter nama aset
if (!empty($nama_aset)) {
    $sql .= " AND nama_aset LIKE :nama_aset";
    $params[':nama_aset'] = "%$nama_aset%";
}

// Filter lokasi
if (!empty($lokasi)) {
    $sql .= " AND lokasi LIKE :lokasi";
    $params[':lokasi'] = "%$lokasi%";
}

// Filter kondisi
if (!empty($kondisi)) {
    $sql .= " AND kondisi = :kondisi";
    $params[':kondisi'] = $kondisi;
}

$sql .= " ORDER BY tanggal_perolehan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$aset = $stmt->fetchAll();

$tahun_laporan = $_GET['tahun_laporan'] ?? date('Y');


?>

<!DOCTYPE html>
<html lang="id">
<head>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RESERVASI | Laporan Aset</title>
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
<h1>Laporan Data Aset</h1>
<form method="get">
    <label for="bulan">Bulan:</label>
    <select name="bulan" id="bulan">
        <option value="">-- Semua --</option>
        <?php
        for ($i = 1; $i <= 12; $i++) {
            $selected = ($bulan == $i) ? 'selected' : '';
            echo "<option value=\"$i\" $selected>" . date('F', mktime(0, 0, 0, $i, 10)) . "</option>";
        }
        ?>
    </select>

    <label for="tahun">Tahun:</label>
    <select name="tahun" id="tahun">
        <option value="">-- Semua --</option>
        <?php
        for ($y = 2024; $y <= 2040; $y++) {
    $selected = ($tahun == $y) ? 'selected' : '';
    echo "<option value=\"$y\" $selected>$y</option>";
}

        ?>
    </select>

    <label for="nama_aset">Nama Aset:</label>
    <input type="text" name="nama_aset" id="nama_aset" value="<?= htmlspecialchars($nama_aset) ?>">

    <label for="lokasi">Lokasi:</label>
    <input type="text" name="lokasi" id="lokasi" value="<?= htmlspecialchars($lokasi) ?>">

    <label for="kondisi">Kondisi:</label>
    <select name="kondisi" id="kondisi">
        <option value="">-- Semua --</option>
        <?php
        $opsi_kondisi = ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Tidak Diketahui'];
        foreach ($opsi_kondisi as $kond) {
            $selected = ($kondisi == $kond) ? 'selected' : '';
            echo "<option value=\"$kond\" $selected>$kond</option>";
        }
        ?>
    </select>

    <button type="submit">Tampilkan</button>

<label for="tahun_laporan">Tahun Laporan:</label>
<select name="tahun_laporan" id="tahun_laporan">
    <?php
    $tahun_laporan = $_GET['tahun_laporan'] ?? date('Y');
    for ($y = 2024; $y <= 2040; $y++) {
        $selected = ($tahun_laporan == $y) ? 'selected' : '';
        echo "<option value=\"$y\" $selected>$y</option>";
    }
    ?>
</select>


</form>

    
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
        <thead>
    <tr>
        <th>Kode Aset</th>
        <th>Nama Aset</th>
        <th>Spesifikasi</th>
        <th>Lokasi</th>
        <th>Kondisi</th>
        <th>Tanggal Perolehan</th>
        <th>Harga</th>
        <th>Penyusutan/Tahun</th>
        <th>Akumulasi Penyusutan</th>
        <th>Nilai Barang</th>
    </tr>
</thead>

        <tbody>
            <?php if ($aset): ?>
                <?php foreach ($aset as $a): 
    $hargaAset = $a['harga_aset'];
    $masaManfaat = $a['masa_manfaat_tahun'] ?? 5; // default 5 tahun kalau tidak ada
    $tahunPerolehan = date('Y', strtotime($a['tanggal_perolehan']));
    $tahunSekarang = $tahun_laporan;


    $penyusutanPerTahun = $hargaAset / $masaManfaat;
    $umurAset = max(0, $tahunSekarang - $tahunPerolehan);
    $akumulasiPenyusutan = min($umurAset, $masaManfaat) * $penyusutanPerTahun;
    $nilaiBuku = max(1, $hargaAset - $akumulasiPenyusutan);
?>
    <tr>
        <td><?= htmlspecialchars($a['kode_aset']) ?></td>
        <td><?= htmlspecialchars($a['nama_aset']) ?></td>
        <td><?= htmlspecialchars($a['spesifikasi']) ?></td>
        <td><?= htmlspecialchars($a['lokasi']) ?></td>
        <td><?= htmlspecialchars($a['kondisi']) ?></td>
        <td><?= htmlspecialchars($a['tanggal_perolehan']) ?></td>
        <td>Rp <?= number_format($hargaAset, 2, ',', '.') ?></td>
        <td>Rp <?= number_format($penyusutanPerTahun, 0, ',', '.') ?></td>
        <td>Rp <?= number_format($akumulasiPenyusutan, 0, ',', '.') ?></td>
        <td>Rp <?= number_format($nilaiBuku, 0, ',', '.') ?></td>
    </tr>
<?php endforeach; ?>

            <?php else: ?>
                <tr><td colspan="7">Tidak ada data aset ditemukan.</td></tr>
            <?php endif; ?>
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

<div>
    <button class="button print-button" onclick="printReport()">Print</button>
    <a href="laporan.php" class="button">Kembali ke Laporan</a>
</div>

</body>
</html>
