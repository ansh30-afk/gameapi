<?php
header("Content-Type: application/json");

$host = "localhost"; $db = "gamedb"; $user = "root"; $pass = "";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { echo json_encode(["success" => false, "message" => "DB error"]); exit; }

$requestId = isset($_POST["request_id"]) ? intval($_POST["request_id"]) : 0;
if ($requestId <= 0) { echo json_encode(["success" => false, "message" => "Invalid request ID"]); exit; }

$stmt = $conn->prepare("DELETE FROM friendships WHERE id = ?");
$stmt->bind_param("i", $requestId);

if ($stmt->execute())
    echo json_encode(["success" => true, "message" => "Removed"]);
else
    echo json_encode(["success" => false, "message" => "Failed to remove"]);

$conn->close();
?>