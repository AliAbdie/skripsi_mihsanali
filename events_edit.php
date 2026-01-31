<?php
include "dbb.php";

$id = $_GET['id'];
$result = $conn->query("SELECT * FROM events WHERE id=$id");
$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Event</title>
</head>
<body>
    <h2>Edit Event</h2>
    <form method="POST" action="events.php">
        <input type="hidden" name="id" value="<?= $data['id'] ?>">
        <input type="text" name="nama_event" value="<?= $data['nama_event'] ?>" required><br>
        <input type="date" name="tanggal" value="<?= $data['tanggal'] ?>" required><br>
        <input type="text" name="penyelenggara" value="<?= $data['penyelenggara'] ?>" required><br>
        <textarea name="deskripsi"><?= $data['deskripsi'] ?></textarea><br>
        <button type="submit" name="update">Update</button>
    </form>
</body>
</html>
