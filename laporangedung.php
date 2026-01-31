<?php
// Koneksi ke database
$host = 'localhost';
$dbname = 'user_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Ambil tahun dari form filter
$selectedYear = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Query daftar tahun yang tersedia
$queryYears = "SELECT DISTINCT YEAR(order_date) AS year FROM orders ORDER BY year DESC";
$yearsStmt = $pdo->query($queryYears);
$years = $yearsStmt->fetchAll(PDO::FETCH_ASSOC);

// Query untuk mendapatkan jumlah pemesanan berdasarkan ruangan, jenis acara, dan bulan
$queryEventTypes = "SELECT rooms.name AS room_name, orders.event_type, 
                           DATE_FORMAT(order_date, '%M') AS month, COUNT(orders.id) AS total_orders 
                    FROM orders 
                    JOIN rooms ON orders.room_id = rooms.id 
                    WHERE YEAR(order_date) = :year
                    GROUP BY rooms.name, orders.event_type, month
                    ORDER BY total_orders DESC";
$stmt = $pdo->prepare($queryEventTypes);
$stmt->execute(['year' => $selectedYear]);
$eventTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query untuk mendapatkan gedung yang paling sering digunakan dalam tahun tertentu
$queryTopRoom = "SELECT rooms.name AS room_name, COUNT(orders.id) AS total_orders 
                 FROM orders 
                 JOIN rooms ON orders.room_id = rooms.id 
                 WHERE YEAR(order_date) = :year
                 GROUP BY rooms.name 
                 ORDER BY total_orders DESC LIMIT 1";
$topRoomStmt = $pdo->prepare($queryTopRoom);
$topRoomStmt->execute(['year' => $selectedYear]);
$topRoom = $topRoomStmt->fetch(PDO::FETCH_ASSOC);

// Query untuk mendapatkan bulan dengan pemesanan terbanyak dalam tahun tertentu
$queryTopMonth = "SELECT DATE_FORMAT(order_date, '%M %Y') AS month, COUNT(id) AS total_orders 
                  FROM orders 
                  WHERE YEAR(order_date) = :year
                  GROUP BY month 
                  ORDER BY total_orders DESC LIMIT 1";
$topMonthStmt = $pdo->prepare($queryTopMonth);
$topMonthStmt->execute(['year' => $selectedYear]);
$topMonth = $topMonthStmt->fetch(PDO::FETCH_ASSOC);

// Ambil data jumlah pemesanan per bulan
$queryPerBulan = "SELECT MONTH(order_date) AS month, COUNT(*) AS total 
                  FROM orders 
                  WHERE YEAR(order_date) = :year 
                  GROUP BY MONTH(order_date)";
$stmtBulan = $pdo->prepare($queryPerBulan);
$stmtBulan->execute(['year' => $selectedYear]);
$dataBulan = $stmtBulan->fetchAll(PDO::FETCH_KEY_PAIR); // bulan => total

// Ambil data jumlah pemesanan per jenis acara
$queryPerEvent = "SELECT event_type, COUNT(*) AS total 
                  FROM orders 
                  WHERE YEAR(order_date) = :year 
                  GROUP BY event_type";
$stmtEvent = $pdo->prepare($queryPerEvent);
$stmtEvent->execute(['year' => $selectedYear]);
$dataEvent = $stmtEvent->fetchAll(PDO::FETCH_KEY_PAIR); // event_type => total

?>


<!DOCTYPE html>
<html>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<head>
    <title>Laporan Penggunaan Gedung</title>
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
</head>
<body>
    <h1>Laporan Penggunaan Gedung</h1>

    <!-- Form Filter Tahun -->
    <form method="GET" class="filter-form">
        <label for="year">Pilih Tahun:</label>
        <select name="year" id="year">
            <?php 
            for ($year = 2024; $year <= 2030; $year++): ?>
                <option value="<?= $year ?>" <?= $selectedYear == $year ? 'selected' : '' ?>>
                    <?= $year ?>
                </option>
            <?php endfor; ?>
        </select>
        <button type="submit">Filter</button>
    </form>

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
                <th>Ruangan</th>
                <th>Jenis Acara</th>
                <th>Bulan</th>
                <th>Jumlah Pemesanan</th>
                <th>Informasi Tambahan</th>
            </tr>
            <?php foreach ($eventTypes as $index => $event): ?>
            <tr>
                <td><?= htmlspecialchars($event['room_name']) ?></td>
                <td><?= htmlspecialchars($event['event_type']) ?></td>
                <td><?= htmlspecialchars($event['month']) ?></td>
                <td><?= htmlspecialchars($event['total_orders']) ?></td>
                <?php if ($index === 0): // Hanya pada baris pertama ?>
                <td rowspan="<?= count($eventTypes) ?>">
                    <strong>Gedung yang Paling Sering Digunakan:</strong><br>
                    <?= htmlspecialchars($topRoom['room_name'] ?? '-') ?> (<?= htmlspecialchars($topRoom['total_orders'] ?? '0') ?> pemesanan)
                    <br><br>
                    <strong>Bulan dengan Pemesanan Terbanyak:</strong><br>
                    <?= htmlspecialchars($topMonth['month'] ?? '-') ?> (<?= htmlspecialchars($topMonth['total_orders'] ?? '0') ?> pemesanan)
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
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

    <button onclick="printTable()">Print</button>
    <a href="laporan.php">
        <button style="background-color: red; color: white;">Kembali</button>
    </a>
<canvas id="chartRuangan" width="400" height="200"></canvas>
<canvas id="chartBulan" width="400" height="200" style="margin-top: 30px;"></canvas>
<canvas id="chartEvent" width="400" height="200" style="margin-top: 30px;"></canvas>

    <script>
    function printTable() {
        // Ambil elemen yang akan dicetak
        const printableContent = 
                                 document.querySelector('#printableTable').outerHTML + 
                                 document.querySelector('.footer').outerHTML;
        
        // Simpan konten asli sebelum pencetakan
        const originalContents = document.body.innerHTML;

        // Tampilkan hanya bagian yang akan dicetak
        document.body.innerHTML = `<html><head><title>Cetak Laporan</title></head><body>${printableContent}</body></html>`;

        // Cetak halaman
        window.print();

        // Kembalikan konten asli setelah pencetakan
        document.body.innerHTML = originalContents;
        window.location.reload();
    }
</script>


<script>
    // Data Bulanan
    const bulanLabels = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    const dataBulan = <?= json_encode(array_replace(array_fill(1, 12, 0), $dataBulan)) ?>;
    const bulanData = Object.values(dataBulan);

    const ctxBulan = document.getElementById('chartBulan').getContext('2d');
    new Chart(ctxBulan, {
        type: 'line',
        data: {
            labels: bulanLabels,
            datasets: [{
                label: 'Pemesanan per Bulan',
                data: bulanData,
                borderColor: 'rgba(255, 99, 132, 1)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        }
    });

    // Data Event Type
    const eventLabels = <?= json_encode(array_keys($dataEvent)) ?>;
    const eventData = <?= json_encode(array_values($dataEvent)) ?>;

    const ctxEvent = document.getElementById('chartEvent').getContext('2d');
    new Chart(ctxEvent, {
        type: 'doughnut',
        data: {
            labels: eventLabels,
            datasets: [{
                label: 'Pemesanan per Jenis Acara',
                data: eventData,
                backgroundColor: [
                    '#FF6384', '#36A2EB', '#FFCE56', '#9CCC65', '#BA68C8'
                ]
            }]
        }
    });
</script>


</body>
</html>
