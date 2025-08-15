<?php
session_start();
require 'db-connection.php';

// Check if user is admin
$loggedInUserID = $_SESSION['user_id'] ?? null;
if (!$loggedInUserID) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$stmt = $conn->prepare("SELECT administrator FROM user WHERE user_id = ?");
$stmt->execute([$loggedInUserID]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || (int)$user['administrator'] !== 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized']);
    exit;
}

// Get the user ID from POST data
$userID = $_POST['userID'] ?? null;

if (!$userID) {
    echo json_encode(['error' => 'User ID required']);
    exit;
}

// Fetch posts for the user with location information
$stmt = $conn->prepare("
    SELECT 
        p.postID,
        p.title,
        p.content,
        p.timePosted,
        p.archived
    FROM post p
    WHERE p.userID = ?
    ORDER BY p.timePosted DESC
");

$stmt->execute([$userID]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($posts);
?>