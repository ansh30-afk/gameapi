<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$host = "localhost"; $db = "gamedb"; $user = "root"; $pass = "";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { echo json_encode(["success" => false, "message" => "DB error"]); exit; }

$senderId = isset($_POST["sender_id"]) ? intval($_POST["sender_id"]) : 0;
$message  = isset($_POST["message"])   ? trim($_POST["message"])     : "";
$lobbyId  = isset($_POST["lobby_id"])  ? trim($_POST["lobby_id"])    : "global";

if ($senderId <= 0 || empty($message)) {
    echo json_encode(["success" => false, "message" => "Invalid data"]);
    exit;
}

// Sanitize message
$message = substr($message, 0, 300); // max 300 chars

$stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, message, lobby_id) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $senderId, $message, $lobbyId);

if ($stmt->execute())
    echo json_encode(["success" => true, "message_id" => $conn->insert_id]);
else
    echo json_encode(["success" => false, "message" => "Failed to send"]);

$stmt->close();
$conn->close();
?>