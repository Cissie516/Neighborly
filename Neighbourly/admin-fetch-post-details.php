<?php
session_start();
require 'db-connection.php';

$attachmentId = $_GET['id'] ?? null;

// Check if user is logged in
$loggedInUserID = $_SESSION['user_id'] ?? null;
if (!$loggedInUserID) {
    http_response_code(403);
    echo 'Not authenticated';
    exit;
}

if (!$attachmentId) {
    http_response_code(400);
    echo 'Attachment ID required';
    exit;
}

// Fetch attachment
$stmt = $conn->prepare("SELECT data, mime FROM attachment WHERE id = ?");
$stmt->execute([$attachmentId]);
$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attachment) {
    http_response_code(404);
    echo 'Attachment not found';
    exit;
}

// Set appropriate headers
header('Content-Type: ' . $attachment['mime']);
header('Cache-Control: public, max-age=3600'); // Cache for 1 hour

// Output the file data
echo $attachment['data'];
?>