<?php
include('db.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password_plain = $_POST['password'];
    $phone_number = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    $nik = trim($_POST['nik']);
    $role = 'user';

    // Validasi sederhana
    if (!preg_match('/^[0-9]{16}$/', $nik)) {
        echo "NIK harus 16 digit angka!";
        exit;
    }

    $password = password_hash($password_plain, PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO users (username, password, role, phone_number, address, nik) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$username, $password, $role, $phone_number, $address, $nik]);

        echo "Registrasi berhasil! <a href='login.php'>Klik di sini untuk login</a>";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="styleregister.css"> 
</head>
<body>
    <div class="register-container">
        <h1>Register</h1>
        <form method="post">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>

            <label for="phone_number">Nomor Telepon:</label>
            <input type="text" id="phone_number" name="phone_number" required>

            <label for="address">Alamat:</label>
            <textarea id="address" name="address" required></textarea>

            <label for="nik">NIK:</label>
            <textarea id="nik" name="nik" required></textarea>

            <input type="submit" value="Register">
        </form>

        <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
    </div>
</body>
</html>

