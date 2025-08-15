<?php
session_start();

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

$host = "talsprddb02.int.its.rmit.edu.au";
$db   = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

$dsn = "mysql:host=$host;dbname=$db";
$conn = new PDO($dsn, $user, $password);

$loggedInUserID = $_SESSION['user_id'] ?? null;
if (!$loggedInUserID) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

$postID = $_POST['post_id'] ?? null;
$content = trim($_POST['edit_content'] ?? '');
$location = $_POST['edit_suburb'] ?? '';
$selectedInterests = $_POST['edit_interests'] ?? [];

if (!$postID || !$content || !$location || empty($selectedInterests)) {
    echo json_encode(["success" => false, "message" => "Missing data"]);
    exit;
}

$stmt = $conn->prepare("SELECT userID FROM post WHERE postID = ?");
$stmt->execute([$postID]);
$owner = $stmt->fetchColumn();

if ($owner != $loggedInUserID) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$stmt = $conn->prepare("UPDATE post SET content = ?, location = ? WHERE postID = ?");
$stmt->execute([$content, $location, $postID]);

$stmt = $conn->prepare("DELETE FROM post_interest WHERE postID = ?");
$stmt->execute([$postID]);

$stmt = $conn->prepare("INSERT INTO post_interest (postID, interestID) VALUES (?, ?)");
foreach ($selectedInterests as $interestID) {
    $stmt->execute([$postID, $interestID]);
}

echo json_encode(["success" => true, "content" => $content]);
