<?php
include "dbb.php";

// CREATE
if (isset($_POST['tambah'])) {
    $nama   = $_POST['nama_event'];
    $tanggal = $_POST['tanggal'];
    $penyelenggara = $_POST['penyelenggara'];
    $deskripsi = $_POST['deskripsi'];

    $sql = "INSERT INTO events (nama_event, tanggal, penyelenggara, deskripsi) 
            VALUES ('$nama', '$tanggal', '$penyelenggara', '$deskripsi')";
    $conn->query($sql);
    header("Location: events.php");
    exit;
}

// DELETE
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $sql = "DELETE FROM events WHERE id=$id";
    $conn->query($sql);
    header("Location: events.php");
    exit;
}

// UPDATE
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $nama = $_POST['nama_event'];
    $tanggal = $_POST['tanggal'];
    $penyelenggara = $_POST['penyelenggara'];
    $deskripsi = $_POST['deskripsi'];

    $sql = "UPDATE events SET 
                nama_event='$nama', 
                tanggal='$tanggal', 
                penyelenggara='$penyelenggara', 
                deskripsi='$deskripsi'
            WHERE id=$id";
    $conn->query($sql);
    header("Location: events.php");
    exit;
}

// READ
$result = $conn->query("SELECT * FROM events");
?>

<!DOCTYPE html>
<html>
<head>
    <title>CRUD Events</title>
</head>
<body>
    <h2>Tambah Event</h2>
    <form method="POST">
        <input type="text" name="nama_event" placeholder="Nama Event" required><br>
        <input type="date" name="tanggal" required><br>
        <input type="text" name="penyelenggara" placeholder="Penyelenggara" required><br>
        <textarea name="deskripsi" placeholder="Deskripsi"></textarea><br>
        <button type="submit" name="tambah">Tambah</button>
    </form>

    <h2>Daftar Event</h2>
    <table border="1" cellpadding="5">
        <tr>
            <th>ID</th>
            <th>Nama Event</th>
            <th>Tanggal</th>
            <th>Penyelenggara</th>
            <th>Deskripsi</th>
            <th>Aksi</th>
        </tr>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= $row['nama_event'] ?></td>
            <td><?= $row['tanggal'] ?></td>
            <td><?= $row['penyelenggara'] ?></td>
            <td><?= $row['deskripsi'] ?></td>
            <td>
                <a href="events.php?hapus=<?= $row['id'] ?>" onclick="return confirm('Yakin hapus?')">Hapus</a> |
                <a href="events_edit.php?id=<?= $row['id'] ?>">Edit</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <button onclick="window.print()"> Print</button>

</body>
</html>


