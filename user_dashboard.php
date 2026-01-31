<?php
session_start();
include('db.php');

// Pastikan hanya user yang bisa mengakses halaman ini
if ($_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

// Fungsi untuk logout
if (isset($_GET['logout'])) {
    session_unset(); // Menghapus semua data sesi
    session_destroy(); // Menghancurkan sesi
    header("Location: login.php");
    exit;
}
// Ambil daftar aula dari database
$sql = "SELECT * FROM rooms";
$stmt = $conn->prepare($sql);
$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil pemesanan yang sudah dilakukan oleh pengguna
$user_id = $_SESSION['user_id'];
$sql_orders = "SELECT orders.id AS order_id, rooms.name AS room_name, orders.order_date, orders.status, orders.payment_method, orders.rating, orders.event_type
               FROM orders
               JOIN rooms ON orders.room_id = rooms.id
               WHERE orders.user_id = ?";
$stmt_orders = $conn->prepare($sql_orders);
$stmt_orders->execute([$user_id]);
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Proses penilaian

// Proses pemesanan
if (isset($_POST['room_id'], $_POST['order_date'], $_POST['payment_method'], $_POST['event_type'])) {
    $room_id = $_POST['room_id'];
    $order_date = $_POST['order_date'];
    $payment_method = $_POST['payment_method'];
    $event_type = $_POST['event_type'];
    $work_letter_path = null; // Default jika tidak ada file

    // Proses upload surat kerja jika ada
    if (isset($_FILES['work_letter']) && $_FILES['work_letter']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/work_letters/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true); // Buat folder jika belum ada
        }

        $file_name = basename($_FILES['work_letter']['name']);
        $target_file = $target_dir . time() . "_" . $file_name; // Prefix timestamp untuk menghindari nama file sama
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validasi tipe file
        if (in_array($file_type, ['jpg', 'jpeg', 'png', 'pdf'])) {
            // Periksa ukuran file (maksimal 5MB)
            if ($_FILES['work_letter']['size'] <= 5000000) {
                if (move_uploaded_file($_FILES['work_letter']['tmp_name'], $target_file)) {
                    $work_letter_path = $target_file; // Simpan path file
                } else {
                    echo "Terjadi kesalahan saat mengunggah surat kerja.";
                }
            } else {
                echo "Ukuran file terlalu besar. Maksimal 5MB.";
            }
        } else {
            echo "Format file tidak didukung. Hanya JPG, JPEG, PNG, dan PDF yang diperbolehkan.";
        }
    }

    // Periksa apakah tanggal sudah dipesan
    $sql_check_date = "SELECT COUNT(*) FROM orders WHERE room_id = ? AND order_date = ?";
    $stmt_check_date = $conn->prepare($sql_check_date);
    $stmt_check_date->execute([$room_id, $order_date]);
    $date_exists = $stmt_check_date->fetchColumn();

    if ($date_exists > 0) {
    // Redirect ke halaman khusus jika tanggal sudah dipesan
    header("Location: tanggal_dipesan.php");
    exit;

    } else {
        // Simpan pemesanan ke database
        $sql_booking = "INSERT INTO orders (user_id, room_id, order_date, payment_method, status, event_type, work_letter) 
                        VALUES (?, ?, ?, ?, 'pending', ?, ?)";
        $stmt_booking = $conn->prepare($sql_booking);
        $stmt_booking->execute([$user_id, $room_id, $order_date, $payment_method, $event_type, $work_letter_path]);

        header("Location: user_dashboard.php");
        exit;
    }
}

// Proses upload bukti transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['proof_of_payment'], $_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $target_dir = "uploads/"; // Folder untuk menyimpan bukti transfer
    $target_file = $target_dir . basename($_FILES["proof_of_payment"]["name"]);
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Validasi file
    $check = getimagesize($_FILES["proof_of_payment"]["tmp_name"]);
    if ($check === false) {
        echo "File bukan gambar.";
        $uploadOk = 0;
    }

    // Periksa ukuran file
    if ($_FILES["proof_of_payment"]["size"] > 5000000) { // Maks 5MB
        echo "Ukuran file terlalu besar.";
        $uploadOk = 0;
    }

    // Batasi jenis file
    if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg") {
        echo "Hanya format JPG, JPEG, dan PNG yang diizinkan.";
        $uploadOk = 0;
    }

    // Proses upload jika semua validasi lolos
    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["proof_of_payment"]["tmp_name"], $target_file)) {
            // Simpan nama file ke database
            $sql_update = "UPDATE orders SET proof_of_payment = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->execute([$target_file, $order_id]);

            // Berikan pesan sukses
            echo "Bukti transfer berhasil diunggah.";
        } else {
            echo "Terjadi kesalahan saat mengunggah file.";
        }
    }
}
// Ambil informasi pengguna yang sedang login
$user_id = $_SESSION['user_id'];
$sql_user = "SELECT username FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->execute([$user_id]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC);

$sql = "UPDATE orders SET transfer_date = NOW() WHERE id = :order_id";
$stmt = $conn->prepare($sql);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();

// Proses penghapusan pesanan
if (isset($_GET['delete_order_id'])) {
    $order_id = $_GET['delete_order_id'];

    // Pastikan pesanan belum diterima oleh admin (status 'pending')
    $sql_check_status = "SELECT status FROM orders WHERE id = ? AND user_id = ?";
    $stmt_check_status = $conn->prepare($sql_check_status);
    $stmt_check_status->execute([$order_id, $user_id]);
    $order_status = $stmt_check_status->fetchColumn();

    if ($order_status === 'pending') {
        // Hapus pesanan dari database
        $sql_delete_order = "DELETE FROM orders WHERE id = ? AND user_id = ?";
        $stmt_delete_order = $conn->prepare($sql_delete_order);
        $stmt_delete_order->execute([$order_id, $user_id]);

        // Redirect setelah penghapusan berhasil
        header("Location: user_dashboard.php");
        exit;
    } else {
        echo "<p style='color:red;'>Pesanan tidak dapat dihapus karena sudah diproses oleh admin.</p>";
    }
}
// Proses penilaian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['rating'], $_POST['suggestion'])) {
    $order_id = $_POST['order_id'];
    $rating = $_POST['rating'];
    $suggestion = $_POST['suggestion'];

    // Proses unggah gambar
    $image_path = null; // Default jika tidak ada gambar
    if (isset($_FILES['feedback_image']) && $_FILES['feedback_image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/feedback_images/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true); // Buat folder jika belum ada
        }

        $file_name = basename($_FILES['feedback_image']['name']);
        $target_file = $target_dir . time() . "_" . $file_name; // Prefix timestamp untuk menghindari nama file sama
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validasi tipe file
        if (in_array($imageFileType, ['jpg', 'jpeg', 'png'])) {
            // Periksa ukuran file (maksimal 5MB)
            if ($_FILES['feedback_image']['size'] <= 5000000) {
                if (move_uploaded_file($_FILES['feedback_image']['tmp_name'], $target_file)) {
                    $image_path = $target_file; // Simpan lokasi gambar
                } else {
                    echo "Terjadi kesalahan saat mengunggah gambar.";
                }
            } else {
                echo "Ukuran file terlalu besar. Maksimal 5MB.";
            }
        } else {
            echo "Format file tidak didukung. Hanya JPG, JPEG, dan PNG yang diperbolehkan.";
        }
    }

    // Simpan penilaian, saran, dan path gambar ke database
    $sql_feedback = "INSERT INTO feedback (order_id, rating, suggestion, image_path) VALUES (?, ?, ?, ?)";
    $stmt_feedback = $conn->prepare($sql_feedback);
    $stmt_feedback->execute([$order_id, $rating, $suggestion, $image_path]);

    // Redirect untuk mencegah submit ulang
    header("Location: user_dashboard.php");
    exit;
}

if (isset($_POST['send_chat']) && !empty($_POST['chat_message'])) {
    $message = trim($_POST['chat_message']);
    $user_id = $_SESSION['user_id']; // Ambil dari session

    $stmt_send = $conn->prepare("INSERT INTO chat_messages (user_id, sender_id, sender_role, message) VALUES (?, ?, 'user', ?)");
    $stmt_send->execute([$user_id, $user_id, $message]);
    header("Location: user_dashboard.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$stmt_chat = $conn->prepare("SELECT * FROM chat_messages WHERE user_id = ? ORDER BY timestamp ASC");
$stmt_chat->execute([$user_id]);
$chats = $stmt_chat->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback_id'])) {
    $feedback_id = $_POST['delete_feedback_id'];
    // Cek apakah feedback milik user ini
    $stmt_check = $conn->prepare("SELECT feedback.id FROM feedback 
                                  JOIN orders ON feedback.order_id = orders.id 
                                  WHERE feedback.id = ? AND orders.user_id = ?");
    $stmt_check->execute([$feedback_id, $user_id]);
    if ($stmt_check->fetch()) {
        $stmt_delete = $conn->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt_delete->execute([$feedback_id]);
        header("Location: user_dashboard.php");
        exit;
    } else {
        echo "<p style='color:red;'>Anda tidak memiliki izin untuk menghapus saran ini.</p>";
    }
}



?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengguna</title>
    <link rel="stylesheet" href="modern.css"> 
    
    
    <script>
        function updatePaymentInfo() {
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
            const paymentInfo = document.getElementById('payment-info');

            if (paymentMethod === 'transfer') {
                paymentInfo.textContent = "Silakan transfer ke rekening Mandiri: 0310019746679 atas nama Badan Pelatiihan Kesehatan";
            } else {
                paymentInfo.textContent = "Silakan lakukan pembayaran secara tunai (cash) pada hari H acara.";
            }
        }
    </script>
    <style>
.iklan-container {
    overflow: hidden;
    width: 100%;
    background: #f9f9f9;
    border: 1px solid #ccc;
    padding: 5px;
    box-sizing: border-box;
    position: relative;
    height: 220px; /* tinggi area iklan */
}

.iklan-track {
    display: flex;
    animation: slideIklan 100s linear infinite;
    gap: 20px;
}

.iklan-track img {
    height: 200px;
    width: 200px;
    border: 1px solid #aaa;
    border-radius: 8px;
    transition: transform 0.3s;
}

.iklan-track img:hover {
    transform: scale(1.1);
}

@keyframes slideIklan {
    0% {
        transform: translateX(100%);
    }
    100% {
        transform: translateX(-100%);
    }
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
    <!-- Navigation Bar -->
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

<h1>Pemesanan</h1>

<form method="post" enctype="multipart/form-data">
    <label for="room_id">Pilih Aula: untuk pernikahan pilih aula "Aula Resepsi Pernikahan</label>
    <select id="room_id" name="room_id" required onchange="toggleEventType()">
        <?php foreach ($rooms as $room): ?>
            <option value="<?= $room['id'] ?>" data-type="<?= $room['name'] ?>"><?= $room['name'] ?> - Rp <?= number_format($room['price'], 0, ',', '.') ?></option>
        <?php endforeach; ?>
    </select>
    <label for="order_date">Tanggal:</label>
    <input type="date" id="order_date" name="order_date" required>
    <br><br>
    <label>Metode Pembayaran:</label>
    <input type="radio" name="payment_method" value="cash" onclick="updatePaymentInfo()" required> Cash
    <input type="radio" name="payment_method" value="transfer" onclick="updatePaymentInfo()" required> Transfer
    <div id="payment-info" class="payment-instruction"></div>
    <br>
    <div id="event-type-container" style="display: none;">
        <label for="event_type">Jenis Acara: </label>
        <select name="event_type" id="event_type">
            <option value="pernikahan">Pernikahan</option>
            <option value="aqiqah">Aqiqah</option>
            <option value="seminar">Seminar</option>
            <option value="rapat">Rapat</option>
            <option value="lainnya">Lainnya</option>
        </select>
    </div>
    <br><br>
    <label>Surat Kerja Perusahaan (Opsional):</label>
    <input type="file" name="work_letter" accept=".jpg,.jpeg,.png,.pdf">
    <br><br>
    <button type="submit">Pesan</button>
</form>

<h2>Chat dengan Admin</h2>
<div id="chat-box" style="border: 1px solid #ccc; height: 200px; overflow-y: scroll; padding: 10px; background: #f9f9f9;">
    <?php
    $stmt_chat = $conn->prepare("SELECT * FROM chat_messages WHERE user_id = ? ORDER BY timestamp ASC");
    $stmt_chat->execute([$user_id]);
    $chats = $stmt_chat->fetchAll(PDO::FETCH_ASSOC);

    foreach ($chats as $chat) {
        $align = $chat['sender_role'] === 'user' ? 'left' : 'right';
        $color = $chat['sender_role'] === 'user' ? '#e6f7ff' : '#d9f7be';
        echo "<div style='text-align: $align; background: $color; padding: 5px; margin: 5px; border-radius: 5px; max-width: 60%; display: inline-block;'>
                <strong>{$chat['sender_role']}:</strong> {$chat['message']}<br>
                <small>{$chat['timestamp']}</small>
              </div><br>";
    }
    ?>
</div>

<form method="post">
    <input type="hidden" name="chat_sender" value="user">
    <textarea name="chat_message" required rows="2" placeholder="Ketik pesan..." style="width: 100%;"></textarea>
    <button type="submit" name="send_chat">Kirim</button>
</form>

<!-- Kolom Kanan: Iklan -->

    <h3>Iklan & Promo : Anda tidak perlu lagi mencari vendor, kami bisa bantu hubungi </h3>
    <div class="iklan-container">
        <div class="iklan-track">
            <a href="promo1.php" target="_blank"><img src="ads/promo5wo.JPEG" alt="Promo 1"></a>
            <a href="promo2.php" target="_blank"><img src="ads/promo2c.jpeg" alt="Promo 2"></a>
            <a href="promo3.php" target="_blank"><img src="ads/promo3m.JPEG" alt="Promo 3"></a>
            <a href="promo4.php" target="_blank"><img src="ads/promo4f.JPEG" alt="Promo 4"></a>
            <a href="promo5.php" target="_blank"><img src="ads/promo5wo.jpg" alt="Promo 5"></a>
        </div>
    </div>

<script>
    function toggleEventType() {
        // Mendapatkan nilai aula yang dipilih
        var roomSelect = document.getElementById('room_id');
        var selectedRoom = roomSelect.options[roomSelect.selectedIndex];
        
        // Mendapatkan jenis aula
        var roomName = selectedRoom.getAttribute('data-type');
        
        // Menyembunyikan atau menampilkan dropdown jenis acara
        var eventTypeContainer = document.getElementById('event-type-container');
        if (roomName === 'Aula Utama') {
            eventTypeContainer.style.display = 'block'; // Menampilkan dropdown jenis acara
        } else {
            eventTypeContainer.style.display = 'none'; // Menyembunyikan dropdown jenis acara
        }
    }
    // Panggil fungsi saat halaman dimuat untuk memastikan tampilan sesuai
    window.onload = toggleEventType;
</script>



<hr>
<h2>Kasih Kami saran</h2>
<?php if (count($orders) > 0): ?>
    <table>
        <tr>
            <th>ID Pemesanan</th>
            <th>Tanggal Pemesanan</th>
            <th>Penilaian</th>
        </tr>
        <?php foreach ($orders as $order): ?>
            <?php if ($order['status'] === 'accepted'): ?>
                <tr>
                    <td><?= $order['order_id'] ?></td>
                    <td><?= $order['order_date'] ?></td>
                    <td>
                        <?php
                        // Cek apakah penilaian sudah ada
                        $sql_check_feedback = "SELECT * FROM feedback WHERE order_id = ?";
                        $stmt_check_feedback = $conn->prepare($sql_check_feedback);
                        $stmt_check_feedback->execute([$order['order_id']]);
                        $feedback = $stmt_check_feedback->fetch(PDO::FETCH_ASSOC);

                        if ($feedback): ?>
                            <p>Rating: <?= $feedback['rating'] ?>/5 bintang</p>
                            <p>Saran: <?= htmlspecialchars($feedback['suggestion']) ?></p>
                            <form method="get" action="edit_feedback.php" style="display:inline;">
    <input type="hidden" name="feedback_id" value="<?= $feedback['id'] ?>">
    <button type="submit">Edit</button>
</form>
<form method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus saran ini?');">
    <input type="hidden" name="delete_feedback_id" value="<?= $feedback['id'] ?>">
    <button type="submit">Hapus</button>
</form>

                        <?php else: ?>
                            <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
    <label>Rating:</label>
    <select name="rating" required>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
    </select>
    <br>
    <label>Saran:</label>
    <textarea name="suggestion" rows="3" required></textarea>
    <br>
    <label>Unggah Gambar (opsional):</label>
    <input type="file" name="feedback_image" accept=".jpg,.jpeg,.png">
    <br>
    <button type="submit">Kirim Penilaian</button>
</form>


                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p>Anda belum memiliki pemesanan.</p>
<?php endif; ?>

<h2>Pemesanan Anda:</h2>
<?php if (count($orders) > 0): ?>
    <table>
        <tr>
            <th>ID Pemesanan</th>
            <th>Nama Tempat</th>
            <th>Tanggal Pemesanan</th>
            <th>Status</th>
            <th>Metode Pembayaran</th>
            <th>Bukti Transfer</th>
            <th>Cetak Bukti</th>
            <th>Hapus</th>
        </tr>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= $order['order_id'] ?></td>
                <td><?= $order['room_name'] ?></td>
                <td><?= $order['order_date'] ?></td>
                <td>
                    <?php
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
                    <?php if ($order['payment_method'] === 'transfer' && $order['status'] === 'pending'): ?>
                        <?php if ($order['proof_of_payment'] === NULL): ?>
                            <!-- Form Upload -->
                            <form method="post" enctype="multipart/form-data">
                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                <input type="file" name="proof_of_payment" required>
                                <button type="submit">Upload Bukti</button>
                            </form>
                        <?php else: ?>
                            <!-- Link untuk melihat bukti -->
                            <a href="<?= $order['proof_of_payment'] ?>" target="_blank" >Lihat Bukti</a>
                        <?php endif; ?>
                    <?php else: ?>
                        Terkirim
                    <?php endif; ?>
                </td>
                <td>
    <a href="cetak_bukti.php?order_id=<?= $order['order_id'] ?>" target="_blank">Cetak Bukti</a>
</td>

<td>
    <?php if ($order['status'] === 'pending'): ?>
        <a href="edit_pesanan.php?order_id=<?= $order['order_id'] ?>">Edit</a> |
        <a href="?delete_order_id=<?= $order['order_id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus pesanan ini?')">Hapus</a>
    <?php else: ?>
        -
    <?php endif; ?>
</td>



            </tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p>Anda belum memiliki pemesanan.</p>
<?php endif; ?>


<hr>
<a href="?logout=true" class="logout">Logout</a>

</body>
</html>
