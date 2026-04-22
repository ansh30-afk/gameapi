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

$userId = isset($_POST["user_id"]) ? intval($_POST["user_id"]) : 0;
$newUsername = isset($_POST["new_username"]) ? trim($_POST["new_username"]) : "";

if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid user ID"]);
    exit;
}

if (empty($newUsername)) {
    echo json_encode(["success" => false, "message" => "Username cannot be empty"]);
    exit;
}

if (strlen($newUsername) < 3) {
    echo json_encode(["success" => false, "message" => "Username must be at least 3 characters"]);
    exit;
}

// Check if new username is already taken by another user
$check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
$check->bind_param("si", $newUsername, $userId);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Username already taken"]);
    exit;
}
$check->close();

$imagePath = "";

// Handle profile image upload if provided
if (isset($_FILES["profile_image"]) && $_FILES["profile_image"]["size"] > 0) {
    $uploadDir = "uploads/";
    if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

    $fileName   = time() . "_" . basename($_FILES["profile_image"]["name"]);
    $targetFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $targetFile)) {
        $imagePath = $targetFile;
    } else {
        echo json_encode(["success" => false, "message" => "Image upload failed"]);
        exit;
    }
}

// Update username only
if (empty($imagePath)) {
    $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
    $stmt->bind_param("si", $newUsername, $userId);
} else {
    // Update both username and profile image
    $stmt = $conn->prepare("UPDATE users SET username = ?, profile_image = ? WHERE id = ?");
    $stmt->bind_param("ssi", $newUsername, $imagePath, $userId);
}

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Profile updated successfully",
        "image_path" => $imagePath
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Update failed"]);
}

$stmt->close();
$conn->close();
?>
