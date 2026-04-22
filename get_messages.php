<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$host = "localhost"; $db = "gamedb"; $user = "root"; $pass = "";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { echo json_encode(["success" => false, "message" => "DB error"]); exit; }

$lobbyId   = isset($_GET["lobby_id"])   ? trim($_GET["lobby_id"])     : "global";
$afterId   = isset($_GET["after_id"])   ? intval($_GET["after_id"])   : 0; // only fetch new messages
$limit     = isset($_GET["limit"])      ? intval($_GET["limit"])      : 50;

// Join with users to get username and profile image
$stmt = $conn->prepare("
    SELECT 
        cm.id,
        cm.sender_id,
        cm.message,
        cm.sent_at,
        u.username,
        u.profile_image
    FROM chat_messages cm
    JOIN users u ON u.id = cm.sender_id
    WHERE cm.lobby_id = ? AND cm.id > ?
    ORDER BY cm.id ASC
    LIMIT ?
");
$stmt->bind_param("sii", $lobbyId, $afterId, $limit);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        "id"            => (int)$row["id"],
        "sender_id"     => (int)$row["sender_id"],
        "username"      => $row["username"],
        "profile_image" => $row["profile_image"],
        "message"       => $row["message"],
        "sent_at"       => $row["sent_at"]
    ];
}

echo json_encode(["success" => true, "messages" => $messages]);

$stmt->close();
$conn->close();
?>