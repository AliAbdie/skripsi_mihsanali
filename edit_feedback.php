<?php
session_start();
require 'db.php';

// Cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if (!isset($_GET['feedback_id'])) {
    header("Location: user_dashboard.php");
    exit;
}

$feedback_id = $_GET['feedback_id'];

// Ambil data feedback
$stmt = $conn->prepare("SELECT feedback.*, orders.user_id FROM feedback 
                        JOIN orders ON feedback.order_id = orders.id 
                        WHERE feedback.id = ?");
$stmt->execute([$feedback_id]);
$feedback = $stmt->fetch(PDO::FETCH_ASSOC);

// Pastikan hanya user pemilik feedback yang bisa mengedit
if (!$feedback || $feedback['user_id'] != $user_id) {
    echo "<p style='color:red;'>Data tidak ditemukan atau akses ditolak.</p>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_rating = $_POST['rating'];
    $new_suggestion = $_POST['suggestion'];
    $new_image_path = $feedback['image_path']; // default gambar lama

    // Cek apakah ada gambar baru diupload
    if (isset($_FILES['new_image']) && $_FILES['new_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $file_name = basename($_FILES['new_image']['name']);
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed) && $_FILES['new_image']['size'] <= 5000000) {
            $upload_dir = 'uploads/feedback_images/';
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_file_name = $upload_dir . time() . "_" . $file_name;
            if (move_uploaded_file($_FILES['new_image']['tmp_name'], $new_file_name)) {
                // Optional: hapus file lama
                if (!empty($feedback['image_path']) && file_exists($feedback['image_path'])) {
                    unlink($feedback['image_path']);
                }
                $new_image_path = $new_file_name;
            }
        }
    }

    // Update data
    $stmt_update = $conn->prepare("UPDATE feedback SET rating = ?, suggestion = ?, image_path = ? WHERE id = ?");
    $stmt_update->execute([$new_rating, $new_suggestion, $new_image_path, $feedback_id]);

    header("Location: user_dashboard.php");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Saran</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        label { display: block; margin-top: 10px; }
        textarea { width: 100%; height: 80px; }
        button { margin-top: 10px; }
    </style>
</head>
<body>
    <h2>Edit Penilaian dan Saran</h2>

    <form method="post">
        <label>Rating (1–5):</label>
        <select name="rating" required>
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <option value="<?= $i ?>" <?= $feedback['rating'] == $i ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
        </select>

        <label>Saran:</label>
        <textarea name="suggestion" required><?= htmlspecialchars($feedback['suggestion']) ?></textarea>

        <?php if (!empty($feedback['image_path'])): ?>
    <p>Gambar Saat Ini:</p>
    <img src="<?= htmlspecialchars($feedback['image_path']) ?>" alt="Feedback Image" style="max-width: 200px;"><br>
<?php endif; ?>

<label>Ganti Gambar (Opsional):</label>
<input type="file" name="new_image" accept=".jpg,.jpeg,.png">


        <button type="submit">Simpan Perubahan</button>
        <a href="user_dashboard.php"><button type="button">Batal</button></a>
    </form>
</body>
</html>
