<?php
session_start();
require 'db-connection.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
$loggedInUserID = $_SESSION['user_id'] ?? null;
if (!$loggedInUserID) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$userQuery = $conn->prepare("SELECT administrator FROM user WHERE user_id = ?");
$userQuery->execute([$loggedInUserID]);
$user = $userQuery->fetch(PDO::FETCH_ASSOC);

if (!$user || (int)$user['administrator'] !== 1) {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

$postId = $_POST['id'] ?? null;
$type = $_POST['type'] ?? 'post'; // 'post' or 'reply;
$action = $_POST['action'] ?? null; // 'archive' or 'recover'

if (!$postId || !in_array($action, ['archive', 'recover'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$archivedValue = ($action === 'archive') ? 1 : 0;

try {
    // Update the main post/reply
    $updateQuery = $conn->prepare("UPDATE post SET archived = ? WHERE postID = ?");
    $result = $updateQuery->execute([$archivedValue, $postId]);
    
    if ($result) {
        // If it's a main post, update its replies too
        if ($type === 'post') {
            $childUpdateQuery = $conn->prepare("UPDATE post SET archived = ? WHERE parentID = ?");
            $childUpdateQuery->execute([$archivedValue, $postId]);
        }

        $statusWord = $action === 'archive' ? 'archived' : 'recovered';
        echo json_encode(['success' => true, 'message' => ucfirst($type) . " $statusWord successfully"]);
    } else {
        echo json_encode(['success' => false, 'message' => "Failed to $action $type"]);
    }
} catch (PDOException $e) {
    error_log("Post $action error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
