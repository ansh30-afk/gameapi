<?php
header("Content-Type: application/json");
// Allow requests from Unity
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

// Get user ID
$userId = isset($_POST["user_id"]) ? intval(trim($_POST["user_id"])) : 0;

if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "User ID required"]);
    exit;
}

// Validate user exists
$check = $conn->prepare("SELECT id FROM users WHERE id = ?");
$check->bind_param("i", $userId);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "User not found"]);
    exit;
}
$check->close();

// Upload PDF
if (!isset($_FILES["handout_pdf"]) || $_FILES["handout_pdf"]["error"] !== UPLOAD_ERR_OK) {
    $uploadError = isset($_FILES["handout_pdf"]["error"]) ? $_FILES["handout_pdf"]["error"] : -1;
    echo json_encode(["success" => false, "message" => "No PDF file provided or upload error: $uploadError"]);
    exit;
}

$uploadDir = "uploads/handouts/"; // subfolder to keep things organized

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Validate file type
$fileType = mime_content_type($_FILES["handout_pdf"]["tmp_name"]);
$fileName = $_FILES["handout_pdf"]["name"];
$fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if ($fileExt !== "pdf" || $fileType !== "application/pdf") {
    echo json_encode(["success" => false, "message" => "Only PDF files are allowed"]);
    exit;
}

// Check file size (10MB limit)
$maxSize = 10 * 1024 * 1024;
if ($_FILES["handout_pdf"]["size"] > $maxSize) {
    echo json_encode(["success" => false, "message" => "File size exceeds 10MB limit"]);
    exit;
}

// Delete old handout file if it exists
$oldCheck = $conn->prepare("SELECT handout FROM users WHERE id = ?");
$oldCheck->bind_param("i", $userId);
$oldCheck->execute();
$oldCheck->bind_result($oldPath);
$oldCheck->fetch();
$oldCheck->close();

if (!empty($oldPath) && file_exists($oldPath)) {
    unlink($oldPath); // delete old file so uploads folder doesn't pile up
}

// Save with a clean unique filename: userId + timestamp
$newFileName = "user{$userId}_" . time() . ".pdf";
$targetFile  = $uploadDir . $newFileName;

if (!move_uploaded_file($_FILES["handout_pdf"]["tmp_name"], $targetFile)) {
    echo json_encode(["success" => false, "message" => "Failed to save PDF to server"]);
    exit;
}

// Update DB
$stmt = $conn->prepare("UPDATE users SET handout = ? WHERE id = ?");
$stmt->bind_param("si", $targetFile, $userId);

if ($stmt->execute()) {
    echo json_encode([
        "success"      => true,
        "message"      => "Handout uploaded successfully",
        "handout_path" => $targetFile
    ]);
} else {
    // DB failed — clean up the file we just saved
    unlink($targetFile);
    echo json_encode(["success" => false, "message" => "Database update failed"]);
}

$stmt->close();
$conn->close();
?>