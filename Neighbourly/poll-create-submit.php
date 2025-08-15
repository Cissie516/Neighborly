<?php
session_start();

// Add JSON header at the very beginning
header('Content-Type: application/json');

$userID = intval($_SESSION['user_id'] ?? 0);
$suburbID = intval($_POST['suburbID'] ?? 0);

if (!$userID || !$suburbID) {
    echo json_encode(['success' => false, 'message' => 'Missing data.']);
    exit;
}

$host = "talsprddb02.int.its.rmit.edu.au";
$db = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

try {
    $pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4",
        $user, $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // Optionally close any previous active polls for the suburb
    $pdo->prepare("UPDATE polls SET active = 0 WHERE suburbID = ?")->execute([$suburbID]);

    // Insert new poll
    $insert = $pdo->prepare("INSERT INTO polls (suburbID, created_by, create_time, active) VALUES (?, ?, NOW(), 1)");
    $insert->execute([$suburbID, $userID]);

    $newPollID = $pdo->lastInsertId();

    // Return JSON response instead of redirect
    echo json_encode([
        'success' => true, 
        'message' => 'Poll created successfully!',
        'pollID' => $newPollID
    ]);

} catch (PDOException $e) {
    error_log("Poll creation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>