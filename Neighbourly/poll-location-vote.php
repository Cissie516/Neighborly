<?php
session_start();
header('Content-Type: application/json');

$userID = intval($_SESSION['user_id'] ?? 0);

require "db-connection.php";

try {
    $pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4",
        $user, $password,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
    );
    
    if (!$userID) {
        echo json_encode(['success' => false, 'message' => 'User not authenticated']);
        exit;
    }
    
    $pollID = intval($_POST['pollID'] ?? 0);
    $locationId = intval($_POST['location_id'] ?? 0);
        
    if (!$locationId) {
        echo json_encode(['success' => false, 'message' => 'Invalid location ID']);
        exit;
    }
    
    // Verify the location exists for this poll
    $verifyStmt = $pdo->prepare("SELECT locationOptionID FROM poll_location_options WHERE locationOptionID=? AND pollID=?");
    $verifyStmt->execute([$locationId, $pollID]);
    
    if (!$verifyStmt->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Location not found']);
        exit;
    }
    
   // Check if user has already voted for a location
    $checkStmt = $pdo->prepare("SELECT locationOptionID FROM poll_votes WHERE pollID=? AND userID=? AND locationOptionID IS NOT NULL");
    $checkStmt->execute([$pollID, $userID]);
    $previousLocationId = $checkStmt->fetchColumn();

    if ($previousLocationId) {
        // Update existing vote
        $updateStmt = $pdo->prepare("UPDATE poll_votes SET locationOptionID=?, vote_time=NOW() WHERE pollID=? AND userID=?");
        $updateStmt->execute([$locationId, $pollID, $userID]);

        if ($previousLocationId != $locationId) {
            // Decrement old location's vote count
            $decrementStmt = $pdo->prepare("UPDATE poll_location_options SET numVotes = numVotes - 1 WHERE locationOptionID = ?");
            $decrementStmt->execute([$previousLocationId]);

            // Increment new location's vote count
            $incrementStmt = $pdo->prepare("UPDATE poll_location_options SET numVotes = numVotes + 1 WHERE locationOptionID = ?");
            $incrementStmt->execute([$locationId]);
        }
        // else do nothing if the vote hasn't changed
    } else {
        // Insert new vote
        $insertStmt = $pdo->prepare("INSERT INTO poll_votes (pollID, userID, locationOptionID, vote_time) VALUES (?, ?, ?, NOW())");
        $insertStmt->execute([$pollID, $userID, $locationId]);

        // Increment new location's vote count
        $incrementStmt = $pdo->prepare("UPDATE poll_location_options SET numVotes = numVotes + 1 WHERE locationOptionID = ?");
        $incrementStmt->execute([$locationId]);
    }

    
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>