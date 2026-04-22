<?php
header("Content-Type: application/json");

$host = "localhost";
$db   = "gamedb";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode([
        "success" => false,
        "message" => "DB connection failed"
    ]);
    exit;
}

$result = $conn->query("SELECT id, username, profile_image FROM users");

$users = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = [
            "id" => (int)$row["id"],
            "username" => $row["username"],
            "profile_image" => $row["profile_image"] // ✅ NEW
        ];
    }

    echo json_encode([
        "success" => true,
        "message" => "Users fetched",
        "users" => $users
    ]);
} else {
    echo json_encode([
        "success" => true,
        "message" => "No users found",
        "users" => []
    ]);
}

$conn->close();
?>