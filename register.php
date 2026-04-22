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

$username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
$password = isset($_POST["password"]) ? trim($_POST["password"]) : "";

if (empty($username) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Username and password required"]);
    exit;
}

$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Username already taken"]);
    exit;
}
$check->close();

// Upload image
$imagePath = "";
if (isset($_FILES["profile_image"])) {
    $uploadDir = "uploads/";
    if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

    $fileName   = time() . "_" . basename($_FILES["profile_image"]["name"]);
    $targetFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $targetFile))
        $imagePath = $targetFile;
}

$hashed     = password_hash($password, PASSWORD_BCRYPT);
$defaultExp   = 1000;
$defaultCoins = 500;

// ← add exp and coins columns
$stmt = $conn->prepare("INSERT INTO users (username, password, profile_image, exp, coins) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssii", $username, $hashed, $imagePath, $defaultExp, $defaultCoins);

if ($stmt->execute())
    echo json_encode(["success" => true, "message" => "Registered successfully"]);
else
    echo json_encode(["success" => false, "message" => "Registration failed"]);

$stmt->close();
$conn->close();
?>