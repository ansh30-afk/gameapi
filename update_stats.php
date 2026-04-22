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

$userId = isset($_POST["user_id"]) ? intval($_POST["user_id"]) : 0;
if ($userId <= 0) {
    echo json_encode(["success" => false, "message" => "User ID required"]);
    exit;
}

// These are optional — only update what's provided
$addExp   = isset($_POST["add_exp"])   ? intval($_POST["add_exp"])   : 0;
$addCoins = isset($_POST["add_coins"]) ? intval($_POST["add_coins"]) : 0;
$setExp   = isset($_POST["set_exp"])   ? intval($_POST["set_exp"])   : -1;
$setCoins = isset($_POST["set_coins"]) ? intval($_POST["set_coins"]) : -1;
$setLevel = isset($_POST["set_level"]) ? intval($_POST["set_level"]) : -1;

// Build query dynamically based on what was sent
$setParts = [];

if ($setExp >= 0)
    $setParts[] = "exp = $setExp";          // set to exact value
else if ($addExp != 0)
    $setParts[] = "exp = exp + $addExp";    // add/subtract

if ($setCoins >= 0)
    $setParts[] = "coins = $setCoins";
else if ($addCoins != 0)
    $setParts[] = "coins = coins + $addCoins";

if ($setLevel >= 0)
    $setParts[] = "level = $setLevel";

if (empty($setParts)) {
    echo json_encode(["success" => false, "message" => "Nothing to update"]);
    exit;
}

$setClause = implode(", ", $setParts);
$stmt = $conn->prepare("UPDATE users SET $setClause WHERE id = ?");
$stmt->bind_param("i", $userId);

if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => "Update failed"]);
    exit;
}
$stmt->close();

// Return updated values
$fetch = $conn->prepare("SELECT exp, coins, level FROM users WHERE id = ?");
$fetch->bind_param("i", $userId);
$fetch->execute();
$fetch->bind_result($newExp, $newCoins, $newLevel);
$fetch->fetch();
$fetch->close();
$conn->close();

echo json_encode([
    "success" => true,
    "message" => "Stats updated",
    "exp"     => $newExp,
    "coins"   => $newCoins,
    "level"   => $newLevel
]);
?>
