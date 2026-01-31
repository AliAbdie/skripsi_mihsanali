<?php
session_start();

// Pastikan hanya user yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Info Aula</title>
    <link rel="stylesheet" href="user.css">
<style>
    .navbar a {
    text-decoration: none;
    color: white;
    font-size: 16px;
    padding: 10px 12px;
    display: inline-block;
    height: 40px;
    line-height: 40px; /* agar teks sejajar dengan logo */
}

.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
    background-color: #333;
    height: 60px;
}
.image-gallery {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-start; /* rata kiri */
    gap: 60px;
    margin: 20px;
}

.image-item {
    flex: 1 1 30%; /* basis lebar awal 30% */
    max-width: 30%;
    box-sizing: border-box;
    text-align: center;
}

.image-item img {
    width: 100%;
    height: auto;
    border-radius: 8px;
    object-fit: cover;
}
.image-galleryy .image-item img {
    width: 200px; /* Atau 50%, atau sesuaikan ukuran */
    height: 400; /* Menjaga rasio */
}

</style>
</head>

<body>

<!-- Navigasi -->
<div class="navbar">
    <div class="nav-left" style="display: flex; align-items: center; gap: 15px;">
        <img src="logo_b.png" alt="Logo Bapelkes" style="height: 40px;">
        <a href="home.php">Home</a>
        <a href="user_dashboard.php">Pesan</a>
        <a href="info_aula.php">Info Aula</a>
        <a href="info_ruang_rapat.php">Info Ruang Rapat</a>
        <a href="akun.php">Profil</a>
    </div>
    <div class="nav-right" style="font-size: 16px; padding: 0 10px;">
        <?= htmlspecialchars($user['username']) ?>
    </div>
</div>

<h2>Galeri Aula:</h2>
<div class="image-gallery">
    <div class="image-item">
        <img src="aula6.png" alt="Aula Utama">
        <p>Aula Utama - Cocok untuk acara besar seperti seminar atau pertemuan.</p>
    </div>
    <div class="image-item">
        <img src="depan.jpg" alt="Aula Meeting">
        <p>250 orang, 8 AC dinding, Sound System, Kursi (100), kursi jati (2 set),KWH lebih 7000.</p>
    </div>
    <div class="image-item">
        <img src="aula4.png" alt="Aula Serbaguna">
        <p>Kami mehimbau agar bisa menjadikan tempat ini kawasan tanpa rokok, namun jika tidak bisa mengapa.</p>
    </div>
</div>
<div class="image-gallery">
    <div class="image-item">
        <img src="aula5.png" alt="Aula Utama">
        <p>Aula Utama - pintu utama aula</p>
    </div>
    <div class="image-item">
        <img src="aula3.png" alt="Aula Meeting">
        <p> Halaman Parkir, diperkirakan cukup 50 mobil, dan 150 sepeda motor</p>
    </div>
    <div class="image-item">
        <img src="panggung.jpg" alt="Aula Serbaguna">
        <p>panggung aula</p>
    </div>
    
</div>
<div class="image-galleryy">
    <div class="image-item">
        <img src="denah.JPEG" alt="Aula Utama">
        <p>Denah Aula Utama</p>
    </div>
</div>   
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

        <button type="submit">Cari</button>
    </form>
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

</body>
</html>
