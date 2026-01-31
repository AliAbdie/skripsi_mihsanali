<?php
session_start();
include('db.php');

// Pastikan hanya admin yang bisa mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Ambil semua pemesanan
$sql = "SELECT orders.id, users.username, users.phone_number, users.address, 
               rooms.name AS room_name, orders.order_date, orders.event_type 
        FROM orders 
        JOIN users ON orders.user_id = users.id 
        JOIN rooms ON orders.room_id = rooms.id";


$stmt = $conn->prepare($sql);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil bulan dan tahun dari input GET
$month = isset($_GET['month']) ? $_GET['month'] : '';
$year = isset($_GET['year']) ? $_GET['year'] : '';

// Kueri SQL untuk memfilter pemesanan berdasarkan bulan dan tahun
$sql = "SELECT orders.id, users.username, users.phone_number, users.address, 
               rooms.name AS room_name, orders.order_date, orders.event_type 
        FROM orders 
        JOIN users ON orders.user_id = users.id 
        JOIN rooms ON orders.room_id = rooms.id";


// Jika bulan dan tahun dipilih, tambahkan filter ke kueri SQL
if (!empty($month) && !empty($year)) {
    $sql .= " WHERE MONTH(orders.order_date) = :month AND YEAR(orders.order_date) = :year";
}

$stmt = $conn->prepare($sql);

// Jika filter bulan dan tahun diterapkan, bind parameter
if (!empty($month) && !empty($year)) {
    $stmt->bindParam(':month', $month, PDO::PARAM_STR);
    $stmt->bindParam(':year', $year, PDO::PARAM_STR);
}

$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<form method="GET" action="">
    <label for="month">Pilih Bulan:</label>
    <select name="month" id="month">
        <option value="01">Januari</option>
        <option value="02">Februari</option>
        <option value="03">Maret</option>
        <option value="04">April</option>
        <option value="05">Mei</option>
        <option value="06">Juni</option>
        <option value="07">Juli</option>
        <option value="08">Agustus</option>
        <option value="09">September</option>
        <option value="10">Oktober</option>
        <option value="11">November</option>
        <option value="12">Desember</option>
    </select>

    <label for="year">Pilih Tahun:</label>
    <select name="year" id="year">
        <?php
        // Menampilkan tahun dari 2020 hingga 2030
        for ($year = 2020; $year <= 2030; $year++) {
            echo "<option value='$year'>$year</option>";
        }
        ?>
    </select>

    <button type="submit">Tampilkan Laporan</button>
</form>
<title>RESERVASI | Laporan pemesanan</title>
<style>
    /* Gaya default untuk tampilan layar */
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
    table {
        width: 100%;
        border-collapse: collapse;
    }
    table th, table td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }
    .kop-surat, .footer {
        margin-bottom: 20px;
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
    <table border="1">
    <tr>
        <th>ID Pemesanan</th>
        <th>Username</th>
        <th>No. Telepon</th>
        <th>Alamat</th>
        <th>Aula</th>
        <th>Tanggal Pemesanan</th>
        <th>Jenis Acara</th>
    </tr>
    <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= $order['id'] ?></td>
            <td><?= htmlspecialchars($order['username']) ?></td>
            <td><?= htmlspecialchars($order['phone_number']) ?></td>
            <td><?= htmlspecialchars($order['address']) ?></td>
            <td><?= htmlspecialchars($order['room_name']) ?></td>
            <td><?= htmlspecialchars($order['order_date']) ?></td>
            <td><?= htmlspecialchars($order['event_type']) ?></td>
        </tr>
    <?php endforeach; ?>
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
</div>

<div>
    <button class="print-button" onclick="printTable()">Print</button>
    <a href="laporan.php">
        <button class="button" style="background-color: red;">Kembali</button>
    </a>
</div>
</body>

