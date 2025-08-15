<?php
session_start();

$host = "talsprddb02.int.its.rmit.edu.au";
$db   = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

$dsn = "mysql:host=$host;dbname=$db";
$conn = new PDO($dsn, $user, $password);

header('Content-Type: application/json');

$loggedInUserID = $_SESSION['user_id'] ?? null;
$parentID = $_POST['parentID'] ?? null;
$content = trim($_POST['content'] ?? '');

if ($loggedInUserID && $parentID && $content !== '') {
    $stmt = $conn->prepare("INSERT INTO post (userID, content, timePosted, parentID) VALUES (?, ?, NOW(), ?)");
    $stmt->execute([$loggedInUserID, $content, $parentID]);
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Invalid input or not logged in"]);
}
