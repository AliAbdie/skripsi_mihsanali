<?php
// edit_aset.php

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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    exit('ID aset tidak valid.');
}

$id = (int)$_GET['id'];

// Proses update data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode     = $_POST['kode_aset'] ?? '';
    $nama     = $_POST['nama_aset'] ?? '';
    $jenis    = $_POST['jenis_aset'] ?? '';
    $spec     = $_POST['spesifikasi'] ?? '';
    $lokasi   = $_POST['lokasi'] ?? '';
    $kondisi  = $_POST['kondisi'] ?? '';
    $tgl      = $_POST['tanggal_perolehan'] ?? '';
    $harga    = $_POST['harga_aset'] ?? 0;

    $sql = "UPDATE assets SET
        kode_aset = :kode,
        nama_aset = :nama,
        jenis_aset = :jenis,
        spesifikasi = :spec,
        lokasi = :lokasi,
        kondisi = :kondisi,
        tanggal_perolehan = :tgl,
        harga_aset = :harga
        WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':kode' => $kode,
        ':nama' => $nama,
        ':jenis' => $jenis,
        ':spec' => $spec,
        ':lokasi' => $lokasi,
        ':kondisi' => $kondisi,
        ':tgl' => $tgl,
        ':harga' => $harga,
        ':id' => $id
    ]);

    header("Location: pengelolaan.php");
    exit;
}

// Ambil data aset
$stmt = $pdo->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $id]);
$aset = $stmt->fetch();

if (!$aset) {
    exit("Data aset tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Data Aset</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2em; }
        form { max-width: 600px; margin: auto; }
        label { display: block; margin-top: 1em; }
        input, textarea, select { width: 100%; padding: 0.5em; }
        button { margin-top: 1.5em; padding: 0.7em 1.5em; }
    </style>
</head>
<body>
    <h1>Edit Data Aset</h1>
    <form method="post">
        <label for="kode_aset">Kode Aset:</label>
        <input type="text" name="kode_aset" id="kode_aset" value="<?= htmlspecialchars($aset['kode_aset']) ?>" required>

        <label for="nama_aset">Nama Aset:</label>
        <input type="text" name="nama_aset" id="nama_aset" value="<?= htmlspecialchars($aset['nama_aset']) ?>" required>

        <label for="jenis_aset">Jenis Aset:</label>
        <select name="jenis_aset" id="jenis_aset" required>
            <?php
            $jenis_options = ['Elektronik', 'Furnitur', 'Peralatan', 'Kendaraan', 'Lainnya'];
            foreach ($jenis_options as $opt):
            ?>
                <option value="<?= $opt ?>" <?= $aset['jenis_aset'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
        </select>

        <label for="spesifikasi">Spesifikasi:</label>
        <textarea name="spesifikasi" id="spesifikasi"><?= htmlspecialchars($aset['spesifikasi']) ?></textarea>

        <label for="lokasi">Lokasi:</label>
        <input type="text" name="lokasi" id="lokasi" value="<?= htmlspecialchars($aset['lokasi']) ?>">

        <label for="kondisi">Kondisi:</label>
        <select name="kondisi" id="kondisi">
            <?php
            $options = ['Baru', 'Baik', 'Rusak Ringan', 'Rusak Berat'];
            foreach ($options as $opt):
            ?>
                <option value="<?= $opt ?>" <?= $aset['kondisi'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
        </select>

        <label for="tanggal_perolehan">Tanggal Perolehan:</label>
        <input type="date" name="tanggal_perolehan" id="tanggal_perolehan" value="<?= htmlspecialchars($aset['tanggal_perolehan']) ?>">

        <label for="harga_aset">Harga Aset:</label>
        <input type="number" step="0.01" name="harga_aset" id="harga_aset" value="<?= htmlspecialchars($aset['harga_aset']) ?>">

        <button type="submit">Update Aset</button>
    </form>

    <a href="pengelolaan.php">
        <button type="button">Batal/Kembali</button>
    </a>
</body>
</html>
