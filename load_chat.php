<?php
session_start();
include('db.php');

$user_id = $_SESSION['user_id'];
$admin_id = 1;

$sql = "SELECT * FROM chat_messages 
        WHERE (sender_id = :user_id AND receiver_id = :admin_id) 
           OR (sender_id = :admin_id AND receiver_id = :user_id)
        ORDER BY created_at ASC";
$stmt = $conn->prepare($sql);
$stmt->execute(['user_id' => $user_id, 'admin_id' => $admin_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($messages as $msg) {
    $sender = ($msg['sender_id'] == $user_id) ? 'Saya' : 'Admin';
    echo "<p><strong>$sender:</strong> " . htmlspecialchars($msg['message']) . "</p>";
}
?>
