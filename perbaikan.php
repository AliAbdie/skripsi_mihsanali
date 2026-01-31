<?php
// pemeliharaan_dan_perbaikan.php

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

$message = '';

// Tambah jadwal pemeliharaan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_maintenance'])) {
    $asset_id = $_POST['asset_id'] ?? 0;
    $tanggal  = $_POST['jadwal'] ?? '';
    $kegiatan = $_POST['kegiatan'] ?? '';

    $sql = "INSERT INTO maintenance_schedule (asset_id, jadwal, kegiatan, status) 
            VALUES (:id, :tgl, :kegiatan, 'Belum Dilakukan')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id' => $asset_id,
        ':tgl' => $tanggal,
        ':kegiatan' => $kegiatan,
    ]);
    $message = 'Jadwal pemeliharaan ditambahkan.';
}

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_maintenance'])) {
    $schedule_id = $_POST['schedule_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE maintenance_schedule SET status = :status WHERE id = :id");
    $stmt->execute([
        ':status' => $status,
        ':id' => $schedule_id
    ]);
    $message = 'Status pemeliharaan diperbarui.';
}

// Tambah riwayat perbaikan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_repair'])) {
    $asset_id = $_POST['asset_id'] ?? 0;
    $tanggal  = $_POST['tanggal_perbaikan'] ?? '';
    $catatan  = $_POST['catatan'] ?? '';
    $biaya    = $_POST['biaya_perbaikan'] ?? 0;

    $sql = "INSERT INTO repair_history (asset_id, tanggal_perbaikan, catatan, biaya_perbaikan) 
            VALUES (:id, :tgl, :catatan, :biaya)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id' => $asset_id,
        ':tgl' => $tanggal,
        ':catatan' => $catatan,
        ':biaya' => $biaya,
    ]);
    $message = 'Riwayat perbaikan disimpan.';
}

$assets = $pdo->query("SELECT id, nama_aset FROM assets ORDER BY nama_aset")->fetchAll();
$jadwalList = $pdo->query("
    SELECT m.*, a.nama_aset, a.jenis_aset 
    FROM maintenance_schedule m 
    JOIN assets a ON m.asset_id = a.id 
    ORDER BY m.jadwal DESC
")->fetchAll();

$repairList = $pdo->query("
    SELECT r.*, a.nama_aset, a.jenis_aset 
    FROM repair_history r 
    JOIN assets a ON r.asset_id = a.id 
    ORDER BY r.tanggal_perbaikan DESC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_schedule_id'])) {
    $delete_id = $_POST['delete_schedule_id'];
    $stmt = $pdo->prepare("DELETE FROM maintenance_schedule WHERE id = ?");
    $stmt->execute([$delete_id]);
    $message = 'Jadwal berhasil dihapus.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_repair_id'])) {
    $delete_id = $_POST['delete_repair_id'];
    $stmt = $pdo->prepare("DELETE FROM repair_history WHERE id = ?");
    $stmt->execute([$delete_id]);
    $message = 'Riwayat perbaikan berhasil dihapus.';
}


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal & Riwayat Pemeliharaan</title>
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
        input, select, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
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
        }
        .message {
            padding: 10px;
            background-color: #dff0d8;
            border: 1px solid #d0e9c6;
            color: #3c763d;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        thead {
            background-color: #007bff;
            color: #fff;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .navbar {
            background-color: #333;
            padding: 10px;
        }
        .navbar a {
            color: white;
            margin-right: 15px;
            text-decoration: none;
        }
        .navbar a:hover {
            text-decoration: underline;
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

<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<h1>Jadwal Pemeliharaan</h1>
<form method="post">
    <input type="hidden" name="submit_maintenance" value="1">

    <label for="jenis_aset">Pilih Jenis Aset:</label>
    <select id="jenis_aset" name="jenis_aset">
        <option value="">-- Semua Jenis --</option>
        <?php
        // Ambil daftar jenis unik dari tabel assets
        $jenisList = $pdo->query("SELECT DISTINCT jenis_aset FROM assets ORDER BY jenis_aset")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($jenisList as $jenis):
        ?>
            <option value="<?= htmlspecialchars($jenis) ?>"><?= htmlspecialchars($jenis) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="asset_id">Pilih Aset:</label>
    <select name="asset_id" id="asset_id" required>
        <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" data-jenis="<?= htmlspecialchars($pdo->query("SELECT jenis_aset FROM assets WHERE id = {$a['id']}")->fetchColumn()) ?>">
                <?= htmlspecialchars($a['nama_aset']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="jadwal">Tanggal Pemeliharaan:</label>
    <input type="date" name="jadwal" id="jadwal" required>

    <label for="kegiatan">Kegiatan:</label>
    <textarea name="kegiatan" id="kegiatan" required></textarea>

    <button type="submit">Simpan Jadwal</button>
</form>

<script>
// ===== Filter daftar aset berdasarkan jenis =====
document.getElementById('jenis_aset').addEventListener('change', function() {
    const selectedJenis = this.value;
    const assetSelect = document.getElementById('asset_id');
    const options = assetSelect.querySelectorAll('option');

    options.forEach(opt => {
        const jenis = opt.getAttribute('data-jenis');
        if (!selectedJenis || jenis === selectedJenis) {
            opt.style.display = 'block';
        } else {
            opt.style.display = 'none';
        }
    });

    // Reset pilihan setiap kali filter berubah
    assetSelect.value = '';
});
</script>

<h2>Data Jadwal Pemeliharaan</h2>
<table>
    <thead>
    <tr>
        <th>Nama Aset</th>
        <th>Jenis Aset</th>
        <th>Tanggal</th>
        <th>Kegiatan</th>
        <th>Status</th>
        <th>Ubah Status</th>
        <th>Aksi</th>
    </tr>
</thead>
<tbody>

        <?php foreach ($jadwalList as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['nama_aset']) ?></td>
<td><?= htmlspecialchars($row['jenis_aset']) ?></td>
<td><?= htmlspecialchars($row['jadwal']) ?></td>
<td><?= htmlspecialchars($row['kegiatan']) ?></td>
<td><?= htmlspecialchars($row['status']) ?></td>

            <td>
    <!-- Ubah Status -->
    <form method="post" style="display:inline;">
        <input type="hidden" name="update_status_maintenance" value="1">
        <input type="hidden" name="schedule_id" value="<?= $row['id'] ?>">
        <select name="status">
            <option value="Belum Dilakukan" <?= $row['status'] === 'Belum Dilakukan' ? 'selected' : '' ?>>Belum Dilakukan</option>
            <option value="Sudah Dilakukan" <?= $row['status'] === 'Sudah Dilakukan' ? 'selected' : '' ?>>Sudah Dilakukan</option>
        </select>
        <button type="submit">Ubah</button>
    </form>

    <!-- Tombol Edit -->
    <form method="get" action="edit_maintenance.php" style="display:inline;">
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <button type="submit">Edit</button>
    </form>

    <!-- Tombol Hapus -->
    <form method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?');">
        <input type="hidden" name="delete_schedule_id" value="<?= $row['id'] ?>">
        <button type="submit">Hapus</button>
    </form>
</td>

        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<hr>

<h1>Riwayat Perbaikan</h1>
<form method="post">
    <input type="hidden" name="submit_repair" value="1">
    <label for="asset_id">Pilih Aset:</label>
    <select name="asset_id" id="asset_id" required>
        <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['nama_aset']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="tanggal_perbaikan">Tanggal Perbaikan:</label>
    <input type="date" name="tanggal_perbaikan" id="tanggal_perbaikan" required>

    <label for="catatan">Catatan Perbaikan:</label>
    <textarea name="catatan" id="catatan" required></textarea>

    <label for="biaya_perbaikan">Biaya Perbaikan:</label>
    <input type="number" step="0.01" name="biaya_perbaikan" id="biaya_perbaikan">

    <button type="submit">Simpan</button>
</form>

<h2>Data Riwayat Perbaikan</h2>
<table>
    <thead>
    <tr>
        <th>Nama Aset</th>
        <th>Jenis Aset</th>
        <th>Tanggal</th>
        <th>Catatan</th>
        <th>Biaya</th>
        <th>Aksi</th>
    </tr>
</thead>

    <tbody>
        <?php foreach ($repairList as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['nama_aset']) ?></td>
<td><?= htmlspecialchars($row['jenis_aset']) ?></td>
<td><?= htmlspecialchars($row['tanggal_perbaikan']) ?></td>
<td><?= htmlspecialchars($row['catatan']) ?></td>
<td>Rp <?= number_format($row['biaya_perbaikan'], 0, ',', '.') ?></td>

            <td>
    <!-- Edit -->
    <form method="get" action="edit_repair.php" style="display:inline;">
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <button type="submit">Edit</button>
    </form>

    <!-- Hapus -->
    <form method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus riwayat ini?');">
        <input type="hidden" name="delete_repair_id" value="<?= $row['id'] ?>">
        <button type="submit">Hapus</button>
    </form>
</td>

        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
