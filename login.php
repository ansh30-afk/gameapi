<?php
header("Content-Type: application/json");

$host = "localhost";
$db   = "gamedb";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

$data     = json_decode(file_get_contents("php://input"), true);
$username = isset($data["username"]) ? trim($data["username"]) : "";
$password = isset($data["password"]) ? trim($data["password"]) : "";

if (empty($username) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Username and password required"]);
    exit;
}

// ← add level to SELECT
$stmt = $conn->prepare("SELECT id, password, profile_image, exp, coins, level FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {
    echo json_encode(["success" => false, "message" => "Username not found"]);
    exit;
}

// ← bind level too
$stmt->bind_result($userId, $hashed, $profileImage, $exp, $coins, $level);
$stmt->fetch();

if (password_verify($password, $hashed)) {
    echo json_encode([
        "success"       => true,
        "message"       => "Login successful",
        "username"      => $username,
        "profile_image" => $profileImage,
        "user_id"       => $userId,
        "exp"           => $exp,
        "coins"         => $coins,
        "level"         => $level          // ← new
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Incorrect password"]);
}

$stmt->close();
$conn->close();
?>