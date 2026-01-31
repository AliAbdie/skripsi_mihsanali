<?php
include('db.php');

// ====== MODE AJAX UNTUK FILTER ASET BERDASARKAN JENIS ======
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_assets_by_jenis') {
    $jenis = $_GET['jenis'] ?? '';
    if ($jenis === '') {
        echo json_encode([]);
        exit;
    }
    $stmt = $conn->prepare("SELECT id, nama_aset FROM assets WHERE jenis_aset = ? ORDER BY nama_aset");
    $stmt->execute([$jenis]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}
// ===========================================================


// ====== MODE UTAMA: EDIT DATA PEMELIHARAAN ======
$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location:perbaikan.php");
    exit;
}

// Ambil data jadwal berdasarkan ID
$stmt = $conn->prepare("
    SELECT m.*, a.nama_aset, a.jenis_aset, a.id AS asset_real_id
    FROM maintenance_schedule m
    JOIN assets a ON m.asset_id = a.id
    WHERE m.id = ?
");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    echo "Data tidak ditemukan.";
    exit;
}

// Ambil daftar aset sesuai jenis awal
$assets = $conn->prepare("SELECT id, nama_aset FROM assets WHERE jenis_aset = ? ORDER BY nama_aset");
$assets->execute([$data['jenis_aset']]);
$assets = $assets->fetchAll();

// Proses update data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset_id = $_POST['asset_id'];
    $jadwal = $_POST['jadwal'];
    $kegiatan = $_POST['kegiatan'];
    $status = $_POST['status'];
    $jenis_aset = $_POST['jenis_aset'];

    // Update tabel maintenance_schedule
    $stmt = $conn->prepare("UPDATE maintenance_schedule SET asset_id=?, jadwal=?, kegiatan=?, status=? WHERE id=?");
    $stmt->execute([$asset_id, $jadwal, $kegiatan, $status, $id]);

    // Update jenis aset di tabel assets
    $updateAsset = $conn->prepare("UPDATE assets SET jenis_aset=? WHERE id=?");
    $updateAsset->execute([$jenis_aset, $asset_id]);

    header("Location:perbaikan.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Edit Jadwal Pemeliharaan</title>
<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f8f9fa;
        color: #333;
        margin: 0;
        padding: 20px;
    }
    h1, h2 { color: #2c3e50; }
    form {
        background-color: #fff;
        border: 1px solid #ddd;
        padding: 20px;
        margin-bottom: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    label { display: block; margin-top: 10px; font-weight: 500; }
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
    button:hover { background-color: #0056b3; }
</style>

</head>
<body>

<h2>Edit Jadwal Pemeliharaan</h2>

<form method="post">
    <label for="jenis_aset">Jenis Aset:</label>
    <select name="jenis_aset" id="jenis_aset" required>
        <?php
        $jenisList = ['Elektronik', 'Furnitur', 'Kendaraan', 'Peralatan', 'Lainnya'];
        foreach ($jenisList as $jenis):
        ?>
            <option value="<?= $jenis ?>" <?= $data['jenis_aset'] === $jenis ? 'selected' : '' ?>>
                <?= $jenis ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    <label for="asset_id">Pilih Aset:</label>
    <select name="asset_id" id="asset_id" required>
        <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" <?= $a['id'] == $data['asset_real_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($a['nama_aset']) ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    <label for="jadwal">Tanggal:</label>
    <input type="date" name="jadwal" value="<?= htmlspecialchars($data['jadwal']) ?>" required><br><br>

    <label for="kegiatan">Kegiatan:</label>
    <textarea name="kegiatan" required><?= htmlspecialchars($data['kegiatan']) ?></textarea><br><br>

    <label for="status">Status:</label>
    <select name="status">
        <option value="Belum Dilakukan" <?= $data['status'] == 'Belum Dilakukan' ? 'selected' : '' ?>>Belum Dilakukan</option>
        <option value="Sudah Dilakukan" <?= $data['status'] == 'Sudah Dilakukan' ? 'selected' : '' ?>>Sudah Dilakukan</option>
    </select><br><br>

    <button type="submit">Simpan Perubahan</button>
    <a href="perbaikan.php" style="margin-left: 10px;">
        <button type="button">Batal</button>
    </a>
</form>

<script>
// Saat jenis aset berubah → ambil aset dari server (halaman ini sendiri)
document.getElementById('jenis_aset').addEventListener('change', function() {
    const jenis = this.value;
    const assetSelect = document.getElementById('asset_id');

    fetch('?ajax=get_assets_by_jenis&jenis=' + encodeURIComponent(jenis))
        .then(response => response.json())
        .then(data => {
            assetSelect.innerHTML = '';
            if (data.length === 0) {
                const opt = document.createElement('option');
                opt.textContent = 'Tidak ada aset untuk jenis ini';
                assetSelect.appendChild(opt);
                return;
            }
            data.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.nama_aset;
                assetSelect.appendChild(opt);
            });
        });
});
</script>

</body>
</html>
