<?php
session_start();
require 'db-connection.php';

// Authentication check
function checkAdminAccess($conn) {
    $loggedInUserID = $_SESSION['user_id'] ?? null;

    if (!$loggedInUserID) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
        exit;
    }

    $stmt = $conn->prepare("SELECT administrator FROM user WHERE user_id = ?");
    $stmt->execute([$loggedInUserID]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || (int)$user['administrator'] !== 1) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Admin access required"]);
        exit;
    }
}

checkAdminAccess($conn);

// Input validation
$userId = $_POST['id'] ?? null;
$action = $_POST['action'] ?? null;

if (!$userId || !$action) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Missing user ID or action"]);
    exit;
}

$allowedActions = ['lock', 'unlock', 'ban', 'make-admin', 'remove-admin'];
if (!in_array($action, $allowedActions)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid action"]);
    exit;
}

// Action mapping to SQL
switch ($action) {
    case 'lock':
        $stmt = $conn->prepare("UPDATE user SET locked = 1 WHERE user_id = ?");
        break;
    case 'unlock':
        $stmt = $conn->prepare("UPDATE user SET locked = 0 WHERE user_id = ?");
        break;
    case 'ban':
        $stmt = $conn->prepare("UPDATE user SET banned = 1, locked = 1 WHERE user_id = ?");
        break;
    case 'make-admin':
        $stmt = $conn->prepare("UPDATE user SET administrator = 1 WHERE user_id = ?");
        break;
    case 'remove-admin':
        $stmt = $conn->prepare("UPDATE user SET administrator = 0 WHERE user_id = ?");
        break;
}

try {
    $stmt->execute([$userId]);
    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
