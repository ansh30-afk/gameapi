<?php
header("Content-Type: application/json");

$host = "localhost"; $db = "gamedb"; $user = "root"; $pass = "";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { echo json_encode(["success" => false, "message" => "DB error"]); exit; }

$userId = isset($_POST["user_id"]) ? intval($_POST["user_id"]) : 0;
if ($userId <= 0) { echo json_encode(["success" => false, "message" => "User ID required"]); exit; }

// ── 1. Confirmed friends (accepted in either direction) ────────────
$friendsStmt = $conn->prepare("
    SELECT 
        f.id AS request_id,
        CASE WHEN f.sender_id = ? THEN f.receiver_id ELSE f.sender_id END AS friend_id,
        u.username,
        u.profile_image
    FROM friendships f
    JOIN users u ON u.id = CASE WHEN f.sender_id = ? THEN f.receiver_id ELSE f.sender_id END
    WHERE (f.sender_id = ? OR f.receiver_id = ?) AND f.status = 'accepted'
");
$friendsStmt->bind_param("iiii", $userId, $userId, $userId, $userId);
$friendsStmt->execute();
$friendsResult = $friendsStmt->get_result();
$friends = [];
while ($row = $friendsResult->fetch_assoc()) $friends[] = $row;
$friendsStmt->close();

// ── 2. Incoming requests (others sent to me, still pending) ────────
$incomingStmt = $conn->prepare("
    SELECT f.id AS request_id, u.id AS sender_id, u.username, u.profile_image
    FROM friendships f
    JOIN users u ON u.id = f.sender_id
    WHERE f.receiver_id = ? AND f.status = 'pending'
");
$incomingStmt->bind_param("i", $userId);
$incomingStmt->execute();
$incomingResult = $incomingStmt->get_result();
$incoming = [];
while ($row = $incomingResult->fetch_assoc()) $incoming[] = $row;
$incomingStmt->close();

// ── 3. Outgoing requests (I sent, still pending) ───────────────────
$outgoingStmt = $conn->prepare("
    SELECT f.id AS request_id, u.id AS receiver_id, u.username, u.profile_image
    FROM friendships f
    JOIN users u ON u.id = f.receiver_id
    WHERE f.sender_id = ? AND f.status = 'pending'
");
$outgoingStmt->bind_param("i", $userId);
$outgoingStmt->execute();
$outgoingResult = $outgoingStmt->get_result();
$outgoing = [];
while ($row = $outgoingResult->fetch_assoc()) $outgoing[] = $row;
$outgoingStmt->close();

$conn->close();

echo json_encode([
    "success"  => true,
    "friends"  => $friends,   // accepted both ways
    "incoming" => $incoming,  // they sent to me
    "outgoing" => $outgoing   // i sent to them
]);
?>