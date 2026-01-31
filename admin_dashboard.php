<?php
session_start();
include('db.php');

// Query jumlah pemesanan per ruangan
$sql_room = "SELECT rooms.name AS label, COUNT(orders.id) AS total 
             FROM orders 
             JOIN rooms ON orders.room_id = rooms.id 
             GROUP BY rooms.name";
$roomStmt = $conn->prepare($sql_room);
$roomStmt->execute();
$dataRoom = $roomStmt->fetchAll(PDO::FETCH_ASSOC);

// Query jumlah pemesanan per bulan (tahun ini)
$sql_month = "SELECT MONTH(order_date) AS bulan, COUNT(*) AS total 
              FROM orders 
              WHERE YEAR(order_date) = YEAR(CURDATE())
              GROUP BY bulan";
$monthStmt = $conn->prepare($sql_month);
$monthStmt->execute();
$dataMonth = $monthStmt->fetchAll(PDO::FETCH_ASSOC);
$bulanIndo = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$dataBulanFormatted = [];
foreach ($dataMonth as $dm) {
    $dataBulanFormatted[] = [
        'label' => $bulanIndo[$dm['bulan'] - 1],
        'total' => $dm['total']
    ];
}

// Query jumlah pemesanan per jenis acara
$sql_event = "SELECT event_type AS label, COUNT(*) AS total 
              FROM orders 
              GROUP BY event_type";
$eventStmt = $conn->prepare($sql_event);
$eventStmt->execute();
$dataEvent = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

// Pastikan hanya admin yang bisa mengakses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Fungsi untuk logout
if (isset($_GET['logout'])) {
    session_unset(); // Menghapus semua data sesi
    session_destroy(); // Menghancurkan sesi
    header("Location: login.php"); // Arahkan ke halaman login
    exit;
}

// Ambil daftar semua pemesanan dari database (termasuk bukti transfer)
$sql = "SELECT orders.id AS order_id, users.username, rooms.name AS room_name, 
        orders.order_date, orders.status, orders.payment_method, orders.proof_of_payment 
        FROM orders
        JOIN users ON orders.user_id = users.id
        JOIN rooms ON orders.room_id = rooms.id";
$stmt = $conn->prepare($sql);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses penerimaan atau penolakan pesanan
if (isset($_POST['action']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $action = $_POST['action'];

    // Tentukan status berdasarkan tindakan admin
    $status = ($action == 'accept') ? 'accepted' : 'rejected';

    // Update status pesanan
    $sql_update = "UPDATE orders SET status = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->execute([$status, $order_id]);

    // Redirect ke halaman admin_dashboard.php untuk melihat perubahan
    header("Location: admin_dashboard.php");
    exit;
}

// Ambil bulan dan tahun dari input GET
$month = isset($_GET['month']) ? $_GET['month'] : '';
$year = isset($_GET['year']) ? $_GET['year'] : '';

// Kueri SQL untuk mengambil daftar pemesanan dengan filter bulan dan tahun
$sql = "SELECT orders.id AS order_id, users.username, rooms.name AS room_name, 
        orders.order_date, orders.status, orders.payment_method, orders.proof_of_payment, 
        orders.work_letter 
        FROM orders
        JOIN users ON orders.user_id = users.id
        JOIN rooms ON orders.room_id = rooms.id";

// Jika bulan dan tahun dipilih, tambahkan filter ke query
if (!empty($month) && !empty($year)) {
    $sql .= " WHERE MONTH(orders.order_date) = :month AND YEAR(orders.order_date) = :year";
}

$stmt = $conn->prepare($sql);

// Jika bulan dan tahun dipilih, bind parameter
if (!empty($month) && !empty($year)) {
    $stmt->bindParam(':month', $month, PDO::PARAM_STR);
    $stmt->bindParam(':year', $year, PDO::PARAM_STR);
}

$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query untuk grafik jumlah pemesanan per ruangan
$sql_chart = "SELECT rooms.name AS room_name, COUNT(orders.id) AS total_orders 
              FROM orders 
              JOIN rooms ON orders.room_id = rooms.id 
              GROUP BY rooms.name 
              ORDER BY total_orders DESC";
$stmt_chart = $conn->prepare($sql_chart);
$stmt_chart->execute();
$chartData = $stmt_chart->fetchAll(PDO::FETCH_ASSOC);

// Query jumlah pemesanan per bulan (untuk tahun berjalan)
$sql_bulan = "SELECT MONTH(order_date) AS bulan, COUNT(id) AS total 
              FROM orders 
              WHERE YEAR(order_date) = YEAR(CURDATE())
              GROUP BY bulan ORDER BY bulan";
$stmt_bulan = $conn->prepare($sql_bulan);
$stmt_bulan->execute();
$dataBulan = $stmt_bulan->fetchAll(PDO::FETCH_ASSOC);

// Ubah angka bulan jadi nama bulan Indonesia
$namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$labelsBulan = [];
$dataJumlahBulan = [];

foreach ($dataBulan as $row) {
    $labelsBulan[] = $namaBulan[$row['bulan'] - 1];
    $dataJumlahBulan[] = $row['total'];
}

if (isset($_POST['send_chat']) && !empty($_POST['chat_message']) && !empty($_POST['user_id'])) {
    $message = trim($_POST['chat_message']);
    $user_id = $_POST['user_id']; // user tujuan

    $admin_id = $_SESSION['admin_id'] ?? 0;
    $stmt_send = $conn->prepare("INSERT INTO chat_messages (user_id, sender_id, sender_role, message) VALUES (?, ?, 'admin', ?)");
    $stmt_send->execute([$user_id, $admin_id, $message]);
    header("Location: admin_dashboard.php");
    exit;
}
if (isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];

    $stmt_chat = $conn->prepare("SELECT * FROM chat_messages WHERE user_id = ? ORDER BY timestamp ASC");
    $stmt_chat->execute([$user_id]);
    $chats = $stmt_chat->fetchAll(PDO::FETCH_ASSOC);
}
if (isset($_POST['send_chat']) && !empty($_POST['chat_message']) && isset($_POST['user_id'])) {
    $message = trim($_POST['chat_message']);
    $user_id = $_POST['user_id'];

    // Gunakan ID admin jika ada, jika tidak, pakai 0
    $admin_id = $_SESSION['admin_id'] ?? 0;

    $stmt_send = $conn->prepare("INSERT INTO chat_messages (user_id, sender_id, sender_role, message) VALUES (?, ?, 'admin', ?)");
    $stmt_send->execute([$user_id, $admin_id, $message]);

    header("Location: admin_dashboard.php?user_id=$user_id");
    exit;
}

// Ambil pesan baru yang belum dibaca oleh admin
$sql_unread = "SELECT cm.id, cm.message, cm.user_id, u.username, cm.timestamp 
               FROM chat_messages cm 
               JOIN users u ON cm.user_id = u.id
               WHERE cm.sender_role = 'user' AND cm.is_read = 0
               ORDER BY cm.timestamp DESC";
$stmt_unread = $conn->prepare($sql_unread);
$stmt_unread->execute();
$unreadChats = $stmt_unread->fetchAll(PDO::FETCH_ASSOC);

// Tandai semua pesan dari user ini sebagai telah dibaca
$stmt_read = $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE user_id = ? AND sender_role = 'user'");
$stmt_read->execute([$user_id]);


?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link rel="stylesheet" href="user.css">
<style>
ul {
    margin: 0;
    padding-left: 20px;
}
ul li {
    margin-bottom: 5px;
}
</style>


<!-- Navigation -->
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

<h1>Admin Dashboard</h1>

<div>
    <!-- Filter Form -->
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
            // Menampilkan tahun dari 2020 hingga 2050
            for ($year = 2020; $year <= 2050; $year++) {
                echo "<option value='$year'>$year</option>";
            }
            ?>
        </select>
        <button type="submit">Tampilkan Laporan</button>
    </form>
</div>

<?php if (count($unreadChats) > 0): ?>
    <div style="background-color: #fffae6; border: 1px solid #f5c518; padding: 10px; margin-top: 15px; border-radius: 5px;">
        <h4>🔔 Pesan Baru dari User:</h4>
        <ul>
            <?php foreach ($unreadChats as $chat): ?>
                <li>
                    <strong><?= htmlspecialchars($chat['username']) ?>:</strong> 
                    <?= htmlspecialchars($chat['message']) ?> 
                    <small><em>(<?= $chat['timestamp'] ?>)</em></small> - 
                    <a href="admin_dashboard.php?user_id=<?= $chat['user_id'] ?>">Buka Chat</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>


<form method="get" action="">
    <label for="user_id">Pilih Pengguna:</label>
    <select name="user_id" id="user_id">
        <?php
        $stmt_users = $conn->query("SELECT id, username FROM users");
        while ($user = $stmt_users->fetch(PDO::FETCH_ASSOC)) {
            echo "<option value='{$user['id']}'>{$user['username']}</option>";
        }
        ?>
    </select>
    <button type="submit">Lihat Chat</button>
</form>
<?php
if (isset($_GET['user_id'])) {
    $selected_user_id = $_GET['user_id'];

    // Ambil riwayat chat berdasarkan user_id
    $stmt_chat = $conn->prepare("SELECT * FROM chat_messages WHERE user_id = ? ORDER BY timestamp ASC");
    $stmt_chat->execute([$selected_user_id]);
    $chat_messages = $stmt_chat->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <div style="border:1px solid #ccc; padding:10px; margin-top:15px;">
        <h3>Riwayat Chat dengan User ID: <?= htmlspecialchars($selected_user_id) ?></h3>
        
        <div style="max-height: 300px; overflow-y: auto; background: #f9f9f9; padding: 10px;">
            <?php foreach ($chat_messages as $chat): ?>
                <p><strong><?= ucfirst($chat['sender_role']) ?>:</strong> <?= htmlspecialchars($chat['message']) ?> <br>
                <small><i><?= $chat['timestamp'] ?></i></small></p>
            <?php endforeach; ?>
        </div>

        <!-- Form balas pesan -->
        <form method="post" style="margin-top: 10px;">
            <input type="hidden" name="user_id" value="<?= $selected_user_id ?>">
            <textarea name="chat_message" rows="3" cols="50" placeholder="Ketik balasan..." required></textarea><br>
            <button type="submit" name="send_chat">Kirim</button>
        </form>
    </div>
<?php } ?>


<!-- Tabel Utama -->
<table border="1">
    <tr>
        <th>ID Pemesanan</th>
        <th>Username</th>
        <th>Aula</th>
        <th>Tanggal Pemesanan</th>
        <th>Status</th>
        <th>Metode Pembayaran</th>
        <th>Bukti Transfer</th>
        <th>Surat Kerja</th>
        <th>Terima</th>
    </tr>
    <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= $order['order_id'] ?></td>
            <td><?= $order['username'] ?></td>
            <td><?= $order['room_name'] ?></td>
            <td><?= $order['order_date'] ?></td>
            <td>
                <?php
                // Menampilkan status pemesanan
                if ($order['status'] == 'pending') {
                    echo '<span style="color: orange;">Pending</span>';
                } elseif ($order['status'] == 'accepted') {
                    echo '<span style="color: green;">Diterima</span>';
                } else {
                    echo '<span style="color: red;">Ditolak</span>';
                }
                ?>
            </td>
            <td><?= ucfirst($order['payment_method']) ?></td>
            <td>
                <?php if ($order['proof_of_payment']): ?>
                    <a href="<?= $order['proof_of_payment'] ?>" target="_blank" style="color: blue; text-decoration: underline;">Lihat Bukti</a>
                <?php else: ?>
                    Tidak Ada Bukti
                <?php endif; ?>
            </td>
            <td>
                <?php if ($order['work_letter']): ?>
                    <a href="<?= $order['work_letter'] ?>" target="_blank" style="color: blue; text-decoration: underline;">Lihat Surat</a>
                <?php else: ?>
                    Tidak Ada Surat
                <?php endif; ?>
            </td>
            <td>
                <!-- Tombol untuk menerima atau menolak pesanan -->
                <?php if ($order['status'] == 'pending'): ?>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                        <input type="submit" name="action" value="accept">
                    </form>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                        <input type="submit" name="action" value="reject">
                    </form>
                <?php else: ?>
                    <span>-</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<h2 style="margin-top: 50px;">Grafik Jumlah Pemesanan (Ruangan, Bulan, Jenis Acara)</h2>
<canvas id="combinedChart" width="900" height="400"></canvas>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const combinedLabels = [
        ...<?= json_encode(array_column($dataRoom, 'label')) ?>.map(v => "Ruangan: " + v),
        ...<?= json_encode(array_column($dataBulanFormatted, 'label')) ?>.map(v => "Bulan: " + v),
        ...<?= json_encode(array_column($dataEvent, 'label')) ?>.map(v => "Acara: " + v)
    ];

    const combinedData = [
        ...<?= json_encode(array_column($dataRoom, 'total')) ?>,
        ...<?= json_encode(array_column($dataBulanFormatted, 'total')) ?>,
        ...<?= json_encode(array_column($dataEvent, 'total')) ?>
    ];

    const ctx = document.getElementById('combinedChart').getContext('2d');
    const combinedChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: combinedLabels,
            datasets: [{
                label: 'Jumlah Pemesanan',
                data: combinedData,
                backgroundColor: 'rgba(75, 192, 192, 0.7)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Jumlah Pemesanan' }
                },
                x: {
                    title: { display: true, text: 'Kategori' },
                    ticks: {
                        autoSkip: false,
                        maxRotation: 90,
                        minRotation: 45
                    }
                }
            }
        }
    });
</script>
