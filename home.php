<?php
session_start();

// Pastikan hanya user yang dapat mengakses halaman ini
if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Bapelkes</title>
    <link rel="stylesheet" href="home.css">
    <style>
.navbar {
    margin-bottom: 20px; /* Tambahkan jarak bawah */
}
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

<!-- Header -->
<header>
    <div>
        <h1>Selamat Datang di Bapelkes</h1>
        <p>Balai Pelatihan Kesehatan terbaik untuk mendukung kegiatan Anda!</p>
    </div>
</header>

<!-- Tentang Bapelkes -->
<section>
    <div class="about">
        <img src="drone.png" alt="Tentang Bapelkes">
        <div class="about-text">
            <h2>Apa itu Bapelkes?</h2>
            <p>Bapelkes (Balai Pelatihan Kesehatan) adalah lembaga yang menyediakan fasilitas pelatihan dan ruang serbaguna untuk berbagai acara seperti seminar, pelatihan, rapat, dan pertemuan besar lainnya. Dengan fasilitas yang modern, pelayanan yang ramah, dan lokasi yang strategis, Bapelkes berkomitmen untuk menjadi mitra terbaik dalam mendukung kegiatan Anda.</p>
            <p>Kami memiliki berbagai jenis aula dan ruang rapat yang dapat disesuaikan dengan kebutuhan acara Anda, dilengkapi dengan fasilitas seperti AC, sound system, dan area parkir luas.</p>
        </div>
    </div>
</section>

<section style="margin: 0;">
    <h2 style="margin-left: 580px; margin-top: 20px;">Lokasi & Rating Pengguna</h2>

    <!-- Kontainer Tengah ke Kanan Sedikit -->
    <div style="display: flex; justify-content: center;">
        <div style="display: flex; gap: 20px; padding: 20px 20px 20px 50px; max-width: 1000px; width: 100%; margin-left: auto; margin-right: auto;">
            
            <!-- Google Maps -->
            <div style="flex: 1;">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2467.0486356637066!2d114.84871737824454!3d-3.4493012726787855!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2de6811a4a7f0165%3A0xec2e843b9c8c5050!2sBalai%20Pelatihan%20Kesehatan%20(BAPELKES)%20Prov.%20Kalsel!5e0!3m2!1sid!2sid!4v1751956535372!5m2!1sid!2sid"
                    width="100%" 
                    height="300" 
                    style="border:0; border-radius: 10px;" 
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>

            <!-- Rating Terbaik -->
            <div style="flex: 1; background-color: #f9f9f9; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1);">
                <h3 style="text-align:center;">Rating Rata-Rata User</h3>
                <?php
                include('db.php');
                $stmt = $conn->prepare("
                    SELECT u.username, ROUND(AVG(f.rating), 2) AS rata_rata_rating
                    FROM feedback f
                    JOIN orders o ON f.order_id = o.id
                    JOIN users u ON o.user_id = u.id
                    GROUP BY u.id
                    ORDER BY rata_rata_rating DESC
                    LIMIT 6
                ");
                $stmt->execute();
                $topUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($topUsers) > 0) {
                    $top = array_shift($topUsers);
                    echo "<p style='text-align:center;'><strong>🔥 Terbaik:</strong> " . htmlspecialchars($top['username']) . " — " . $top['rata_rata_rating'] . " /5.00 ⭐</p>";
                    echo "<hr><h4 style='margin-bottom: 10px;'>5 User Berikutnya:</h4><ul style='padding-left: 20px;'>";
                    foreach ($topUsers as $user) {
                        echo "<li>" . htmlspecialchars($user['username']) . " — " . $user['rata_rata_rating'] . " /5.00 ⭐</li>";
                    }
                    echo "</ul>";
                } else {
                    echo "<p style='text-align:center;'>Belum ada feedback dari pengguna.</p>";
                }
                ?>
            </div>

        </div>
    </div>
</section>




<!-- Info Scroll -->
<section>
    <h2 style="text-align: center; margin-bottom: 20px;">Layanan dan Fasilitas</h2>
    <div class="info-scroll">
        <div class="info-item">
            <img src="aula11.jpg" alt="Aula Utama">
            <h3>Aula Utama</h3>
            <p>Aula besar dengan kapasitas hingga 500 orang, cocok untuk seminar atau acara resmi lainnya.</p>
        </div>
        <div class="info-item">
            <img src="rapat2.png" alt="Ruang Rapat">
            <h3>Ruang Rapat</h3>
            <p>Ruangan kecil untuk rapat dengan kapasitas hingga 50 orang, dilengkapi fasilitas modern.</p>
        </div>
        <div class="info-item">
            <img src="aula4.png" alt="Kafe">
            <h3>Kawasan sektor kesehatan</h3>
            <p>Diusahakan agar bisa membuat acara agar terbebas dari asap rokok.</p>
        </div>
        <div class="info-item">
            <img src="lapangan.png" alt="Parkir Luas">
            <h3>Parkir Luas</h3>
            <p>Area parkir yang nyaman dan luas, mampu menampung hingga 200 kendaraan.</p>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <p>&copy; 2024 Bapelkes. Semua Hak Dilindungi.</p>
</footer>

</body>
</html>
