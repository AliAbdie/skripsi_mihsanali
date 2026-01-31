<?php
session_start();
require 'db.php'; // File koneksi database

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil data user untuk ditampilkan di form
$stmt = $conn->prepare("SELECT username, phone_number, address, nik, password FROM users WHERE id = :user_id");
$stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['new_username']);
    $old_password = trim($_POST['old_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $phone_number = trim($_POST['phone_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $nik = trim($_POST['nik'] ?? '');

    if (empty($new_username) || empty($old_password) || empty($new_password) || empty($confirm_password) || empty($nik)) {
        $error = "Semua kolom harus diisi!";
    } elseif ($new_password !== $confirm_password) {
        $error = "Konfirmasi kata sandi tidak cocok!";
    } else {
        if ($user) {
            if (password_verify($old_password, $user['password'])) {
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $update_stmt = $conn->prepare("UPDATE users 
                    SET username = :new_username, 
                        password = :new_password, 
                        phone_number = :phone_number, 
                        address = :address,
                        nik = :nik
                    WHERE id = :user_id");
                $update_stmt->bindParam(":new_username", $new_username, PDO::PARAM_STR);
                $update_stmt->bindParam(":new_password", $new_hashed_password, PDO::PARAM_STR);
                $update_stmt->bindParam(":phone_number", $phone_number, PDO::PARAM_STR);
                $update_stmt->bindParam(":address", $address, PDO::PARAM_STR);
                $update_stmt->bindParam(":nik", $nik, PDO::PARAM_STR);
                $update_stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);

                if ($update_stmt->execute()) {
                    $_SESSION['username'] = $new_username;
                    $success = "Profil berhasil diperbarui!";
                } else {
                    $error = "Terjadi kesalahan saat memperbarui data.";
                }
            } else {
                $error = "Kata sandi lama salah!";
            }
        } else {
            $error = "Pengguna tidak ditemukan!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profil</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .container { background: white; padding: 20px; border-radius: 10px; box-shadow: 0px 0px 10px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        h2 { margin-bottom: 20px; color: #333; }
        .message { margin-bottom: 15px; padding: 10px; border-radius: 5px; }
        .error { background-color: #ffdddd; color: #d9534f; border: 1px solid #d9534f; }
        .success { background-color: #d4edda; color: #28a745; border: 1px solid #28a745; }
        label { display: block; text-align: left; margin: 10px 0 5px; font-weight: bold; }
        input { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 5px; font-size: 16px; }
        button { width: 100%; padding: 10px; background-color: #007BFF; border: none; color: white; font-size: 16px; border-radius: 5px; cursor: pointer; transition: 0.3s; }
        button:hover { background-color: #0056b3; }
        .btn-secondary { background-color: #6c757d; margin-top: 10px; }
        .btn-secondary:hover { background-color: #5a6268; }
    </style>
</head>
<body>

<div class="container">
    <h2>Update Profil</h2>
    
    <?php if (isset($error)) echo "<p class='message error'>$error</p>"; ?>
    <?php if (isset($success)) echo "<p class='message success'>$success</p>"; ?>

    <form method="POST">
        <label>Nama Baru:</label>
        <input type="text" name="new_username" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required>
        
        <label>Password Lama:</label>
        <input type="password" name="old_password" required>
        
        <label>Password Baru:</label>
        <input type="password" name="new_password" required>
        
        <label>Konfirmasi Password Baru:</label>
        <input type="password" name="confirm_password" required>

        <label>No Telepon:</label>
        <input type="text" name="phone_number" value="<?= htmlspecialchars($user['phone_number'] ?? '') ?>">

        <label>Alamat:</label>
        <input type="text" name="address" value="<?= htmlspecialchars($user['address'] ?? '') ?>">

        <label>NIK:</label>
        <input type="text" name="nik" value="<?= htmlspecialchars($user['nik'] ?? '') ?>" maxlength="16" required>

        <button type="submit">Update</button>
    </form>

    <!-- Tombol Navigasi -->
    <button class="btn-secondary" onclick="window.history.back()">Kembali</button>
    <button class="btn-secondary" onclick="window.location.href='login.php'">Pergi ke Login</button>
</div>

</body>
</html>
