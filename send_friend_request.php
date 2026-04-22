<?php
header("Content-Type: application/json");

$host = "localhost"; $db = "gamedb"; $user = "root"; $pass = "";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { echo json_encode(["success" => false, "message" => "DB error"]); exit; }

$senderId   = isset($_POST["sender_id"])   ? intval($_POST["sender_id"])   : 0;
$receiverId = isset($_POST["receiver_id"]) ? intval($_POST["receiver_id"]) : 0;

if ($senderId <= 0 || $receiverId <= 0 || $senderId === $receiverId) {
    echo json_encode(["success" => false, "message" => "Invalid user IDs"]);
    exit;
}

// Check if any request already exists in either direction
$check = $conn->prepare("
    SELECT id, status FROM friendships 
    WHERE (sender_id = ? AND receiver_id = ?) 
       OR (sender_id = ? AND receiver_id = ?)
");
$check->bind_param("iiii", $senderId, $receiverId, $receiverId, $senderId);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Friend request already exists"]);
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO friendships (sender_id, receiver_id, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("ii", $senderId, $receiverId);

if ($stmt->execute())
    echo json_encode(["success" => true, "message" => "Friend request sent"]);
else
    echo json_encode(["success" => false, "message" => "Failed to send request"]);

$conn->close();
?>