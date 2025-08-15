<?php
session_start();
header('Content-Type: application/json');

require "db-connection.php";

$pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4",
$user, $password,
 [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

$userID = intval($_SESSION['user_id'] ?? 0);
$pollID = intval($_GET['pollID'] ?? 0);

if (!$userID || !$pollID) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

try {
    // Get locations
    $stmt = $pdo->prepare("SELECT locationOptionID, address, numVotes FROM poll_location_options WHERE pollID = ? ORDER BY numVotes DESC, create_time ASC");
    $stmt->execute([$pollID]);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get current vote
    $voteStmt = $pdo->prepare("SELECT locationOptionID FROM poll_votes WHERE pollID=? AND userID=? AND locationOptionID IS NOT NULL");
    $voteStmt->execute([$pollID, $userID]);
    $currentVote = $voteStmt->fetchColumn();

    $totalVotes = array_sum(array_column($locations, 'numVotes'));

    echo json_encode([
        'success' => true,
        'locations' => $locations,
        'currentVote' => $currentVote,
        'totalVotes' => $totalVotes
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
