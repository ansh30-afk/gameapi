<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

$host = "localhost";
$db   = "gamedb";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

$userId = isset($_POST["user_id"]) ? intval(trim($_POST["user_id"])) : 0;
$topic  = isset($_POST["topic"])   ? trim($_POST["topic"])           : "";

if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "User ID required"]);
    exit;
}

// Only allow valid topic values
$allowed = ["English", "Math", "Handout"];
if (!in_array($topic, $allowed)) {
    echo json_encode(["success" => false, "message" => "Invalid topic. Must be English, Math, or Handout."]);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET topic = ? WHERE id = ?");
$stmt->bind_param("si", $topic, $userId);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Topic saved: $topic"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to save topic"]);
}

$stmt->close();
$conn->close();
?>