<?php
header("Content-Type: application/json");

$host = "localhost"; $db = "gamedb"; $user = "root"; $pass = "";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { echo json_encode(["success" => false, "message" => "DB error"]); exit; }

$requestId = isset($_POST["request_id"]) ? intval($_POST["request_id"]) : 0;
$action    = isset($_POST["action"])     ? trim($_POST["action"])        : ""; // "accept" or "decline"

if ($requestId <= 0 || !in_array($action, ["accept", "decline"])) {
    echo json_encode(["success" => false, "message" => "Invalid parameters"]);
    exit;
}

$newStatus = $action === "accept" ? "accepted" : "declined";

$stmt = $conn->prepare("UPDATE friendships SET status = ? WHERE id = ?");
$stmt->bind_param("si", $newStatus, $requestId);

if ($stmt->execute())
    echo json_encode(["success" => true, "message" => "Request " . $newStatus]);
else
    echo json_encode(["success" => false, "message" => "Failed to update request"]);

$conn->close();
?>