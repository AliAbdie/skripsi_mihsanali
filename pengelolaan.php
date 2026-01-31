<?php
// asset_management/index.php
// Config dan koneksi database tetap sama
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

// =======================
// PROSES INPUT ASET BARU
// =======================
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_aset'])) {
    $kode     = $_POST['kode_aset'] ?? '';
    $nama     = $_POST['nama_aset'] ?? '';
    $spec     = $_POST['spesifikasi'] ?? '';
    $lokasi   = $_POST['lokasi'] ?? '';
    $kondisi  = $_POST['kondisi'] ?? '';
    $tgl      = $_POST['tanggal_perolehan'] ?? '';
    $harga    = $_POST['harga_aset'] ?? 0;

    // Upload foto nota
    $notaPath = null;
    if (isset($_FILES['nota_photo']) && $_FILES['nota_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $tmpName = $_FILES['nota_photo']['tmp_name'];
        $filename = time() . '_' . basename($_FILES['nota_photo']['name']);
        $target = $uploadDir . $filename;
        if (move_uploaded_file($tmpName, $target)) {
            $notaPath = 'uploads/' . $filename;
        } else {
            $message = 'Upload foto gagal.';
        }
    }

    // Insert ke database
    $sql = "INSERT INTO assets 
(kode_aset, nama_aset, jenis_aset, spesifikasi, lokasi, kondisi, tanggal_perolehan, harga_aset, nota_photo, masa_manfaat_tahun)
VALUES (:kode, :nama, :jenis, :spec, :lokasi, :kondisi, :tgl, :harga, :nota, :manfaat)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':kode'   => $kode,
        ':nama'   => $nama,
        ':jenis'  => $_POST['jenis_aset'] ?? '',
        ':spec'   => $spec,
        ':lokasi' => $lokasi,
        ':kondisi'=> $kondisi,
        ':tgl'    => $tgl,
        ':harga'  => $harga,
        ':nota'   => $notaPath,
        ':manfaat'=> $_POST['masa_manfaat_tahun'] ?? 5,
    ]);

    $message = 'Data aset berhasil disimpan.';
}

// =======================
// FILTER DATA ASET
// =======================
$filter_bulan = $_GET['bulan'] ?? '';
$filter_tahun = $_GET['tahun'] ?? '';

$sql = "SELECT * FROM assets WHERE masa_manfaat_tahun = 5";
$params = [];

if (!empty($filter_bulan)) {
    $sql .= " AND MONTH(tanggal_perolehan) = :bulan";
    $params[':bulan'] = $filter_bulan;
}
if (!empty($filter_tahun)) {
    $sql .= " AND YEAR(tanggal_perolehan) = :tahun";
    $params[':tahun'] = $filter_tahun;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$asetList = $stmt->fetchAll();

$tahunSekarang = date('Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Pengelolaan Aset</title>
<style>
body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f8f9fa;
        color: #333;
        margin: 0;
        padding: 20px;
    }

    h1, h2 {
        color: #2c3e50;
    }

    form {
        background-color: #fff;
        border: 1px solid #ddd;
        padding: 20px;
        margin-bottom: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    label {
        display: block;
        margin-top: 10px;
        font-weight: 500;
    }

    input[type="text"],
    input[type="date"],
    input[type="number"],
    textarea,
    select {
        width: 100%;
        padding: 10px;
        margin-top: 5px;
        border: 1px solid #ccc;
        border-radius: 8px;
        box-sizing: border-box;
        font-size: 14px;
    }

    textarea {
        resize: vertical;
    }

    button {
        margin-top: 15px;
        padding: 10px 18px;
        background-color: #007bff;
        color: #fff;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    button:hover {
        background-color: #0056b3;
    }

    .message {
        padding: 10px;
        margin-bottom: 15px;
        background-color: #dff0d8;
        border: 1px solid #d0e9c6;
        color: #3c763d;
        border-radius: 8px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        background-color: #fff;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    table th, table td {
        padding: 12px 15px;
        border-bottom: 1px solid #dee2e6;
        text-align: left;
    }

    table thead {
        background-color: #007bff;
        color: #fff;
    }

    table tr:hover {
        background-color: #f1f1f1;
    }

    .aksi a {
        color: #007bff;
        text-decoration: none;
        margin-right: 10px;
    }

    .aksi a:hover {
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        input, select, textarea, button {
            font-size: 16px;
        }

        table, thead, tbody, th, td, tr {
            display: block;
        }

        table thead {
            display: none;
        }

        table tr {
            margin-bottom: 15px;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
        }

        table td {
            padding: 10px;
            text-align: right;
            position: relative;
        }

        table td::before {
            content: attr(data-label);
            position: absolute;
            left: 10px;
            top: 10px;
            font-weight: bold;
            text-align: left;
        }
    }
</style>
</head>
<body>
    <div style="background-color: #333; padding: 10px;">
    <a href="admin_dashboard.php" style="color: white; margin-right: 15px;">Pesanan</a>
    <a href="admin_expenses.php" style="color: white; margin-right: 15px;">Pengeluaran</a>
    <a href="pengelolaan.php" style="color: white; margin-right: 15px;">Pengelolaan</a>
    <a href="laporan.php" style="color: white; margin-right: 15px;">Laporan</a>
    <a href="admin_vendor.php" style="color: white; margin-right: 15px;">Vendor</a>
    <a href="admin_biaya.php" style="color: white; margin-right: 15px;">Tambahan Biaya</a>
    <a href="perbaikan.php" style="color: white; margin-right: 15px;">Perbaikan Aset</a>
    <a href="login.php" style="color: white;">Logout</a>
</div>
<!-- ===================== -->
<!-- FORM INPUT ASET BARU -->
<!-- ===================== -->
<h1 style="display: flex; justify-content: space-between; align-items: center;"> 
    Input Data Aset Baru <a href="riwayat_aset.php" style="background-color: #28a745; color: white; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-size: 14px;"> Riwayat Aset Aset </a> </h1>
<?php if ($message): ?>
<p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<form action="" method="post" enctype="multipart/form-data">
    <input type="hidden" name="submit_aset" value="1">

    <label for="kode_aset">Kode Aset:</label>
    <input type="text" name="kode_aset" id="kode_aset" required>

    <label for="nama_aset">Nama Aset:</label>
    <input type="text" name="nama_aset" id="nama_aset" required>

    <label for="jenis_aset">Jenis Aset:</label>
    <select name="jenis_aset" id="jenis_aset" required>
        <option value="">-- Pilih Jenis Aset --</option>
        <option value="Elektronik">Elektronik</option>
        <option value="Perabotan">Furnitur</option>
        <option value="Bangunan">Peralatan</option>
        <option value="Kendaraan">Kendaraan</option>
        <option value="Lainnya">Lainnya</option>
    </select>

    <label for="spesifikasi">Spesifikasi:</label>
    <textarea name="spesifikasi" id="spesifikasi" rows="4"></textarea>

    <label for="lokasi">Lokasi:</label>
    <input type="text" name="lokasi" id="lokasi">

    <label for="kondisi">Kondisi:</label>
    <select name="kondisi" id="kondisi">
        <option value="Baru">Baru</option>
        <option value="Baik">Baik</option>
        <option value="Rusak Ringan">Rusak Ringan</option>
        <option value="Rusak Berat">Rusak Berat</option>
    </select>

    <label for="tanggal_perolehan">Tanggal Perolehan:</label>
    <input type="date" name="tanggal_perolehan" id="tanggal_perolehan">

    <label for="harga_aset">Harga Aset:</label>
    <input type="number" step="0.01" name="harga_aset" id="harga_aset">

    <label for="masa_manfaat_tahun">Masa Manfaat (tahun):</label>
    <input type="number" name="masa_manfaat_tahun" id="masa_manfaat_tahun" value="5" required>

    <label for="nota_photo">Upload Foto Nota:</label>
    <input type="file" name="nota_photo" id="nota_photo" accept="image/*">

    <button type="submit">Simpan Aset</button>
</form>

<hr>

<!-- ===================== -->
<!-- FORM FILTER DATA ASET -->
<!-- ===================== -->
<h2>Filter Daftar Aset(berdasarkan waktu masuk aset)</h2>
<form method="get">
    <label for="bulan">Bulan:</label>
    <select name="bulan" id="bulan">
        <option value="">-- Semua Bulan --</option>
        <?php for ($i = 1; $i <= 12; $i++):
            $selected = ($filter_bulan == $i) ? 'selected' : '';
        ?>
            <option value="<?= $i ?>" <?= $selected ?>><?= date('F', mktime(0,0,0,$i,1)) ?></option>
        <?php endfor; ?>
    </select>

    <label for="tahun">Tahun:</label>
    <select name="tahun" id="tahun">
        <option value="">-- Semua Tahun --</option>
        <?php for ($y = 2024; $y <= 2040; $y++):
            $selected = ($filter_tahun == $y) ? 'selected' : '';
        ?>
            <option value="<?= $y ?>" <?= $selected ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>

    <button type="submit">Tampilkan</button>
</form>

<!-- ===================== -->
<!-- TABEL DATA ASET -->
<!-- ===================== -->
<h2>Daftar Aset</h2>
<table>
    <thead>
        <tr>
            <th>Kode Aset</th>
            <th>Nama</th>
            <th>Jenis Aset</th>
            <th>Spesifikasi</th>
            <th>Lokasi</th>
            <th>Kondisi</th>
            <th>Tanggal Perolehan</th>
            <th>Harga</th>
            <th>Penyusutan/Tahun</th>
            <th>Akumulasi Penyusutan</th>
            <th>Nilai Buku</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($asetList as $row):
            $tahunPerolehan = date('Y', strtotime($row['tanggal_perolehan']));
            $umurAset = max(0, $tahunSekarang - $tahunPerolehan);
            $masaManfaat = $row['masa_manfaat_tahun'] ?? 5;
            $hargaAset = $row['harga_aset'];
            $penyusutanPerTahun = $masaManfaat > 0 ? ($hargaAset / $masaManfaat) : 0;
            $akumulasiPenyusutan = min($umurAset, $masaManfaat) * $penyusutanPerTahun;
            $nilaiBuku = max(0, $hargaAset - $akumulasiPenyusutan);
        ?>
        <tr>
            <td><?= htmlspecialchars($row['kode_aset']) ?></td>
            <td><?= htmlspecialchars($row['nama_aset']) ?></td>
            <td><?= htmlspecialchars($row['jenis_aset']) ?></td>
            <td><?= htmlspecialchars($row['spesifikasi']) ?></td>
            <td><?= htmlspecialchars($row['lokasi']) ?></td>
            <td><?= htmlspecialchars($row['kondisi']) ?></td>
            <td><?= htmlspecialchars($row['tanggal_perolehan']) ?></td>
            <td>Rp <?= number_format($hargaAset,0,',','.') ?></td>
            <td>Rp <?= number_format($penyusutanPerTahun,0,',','.') ?></td>
            <td>Rp <?= number_format($akumulasiPenyusutan,0,',','.') ?></td>
            <td>Rp <?= number_format($nilaiBuku,0,',','.') ?></td>
            <td>
                <a href="edit_aset.php?id=<?= $row['id'] ?>">Edit</a> |
                <a href="delete_aset.php?id=<?= $row['id'] ?>" onclick="return confirm('Hapus data ini?')">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
