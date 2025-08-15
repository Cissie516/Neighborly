<?php
/**
 * Unified Poll Helper
 * Handles all poll-related operations in one file
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$userID = intval($_SESSION['user_id'] ?? 0);
if (!$userID) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

// Use your existing db-connection.php
require "db-connection.php";

$pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'location_vote':
            handleLocationVote($pdo, $userID);
            break;
        case 'location_add':
            handleLocationAdd($pdo, $userID);
            break;
        case 'location_data':
            handleLocationData($pdo, $userID);
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function handleLocationVote($pdo, $userID) {
    $pollID = intval($_POST['pollID'] ?? 0);
    $locationId = intval($_POST['location_id'] ?? 0);
    
    if (!$pollID || !$locationId) {
        throw new Exception('Missing required parameters');
    }
    
    // Check which column structure is being used and verify location exists
    $verifyStmt = $pdo->prepare("SELECT locationOptionID FROM poll_location_options WHERE locationOptionID=? AND pollID=?");
    $verifyStmt->execute([$locationId, $pollID]);
    $useLocationOptionID = $verifyStmt->fetchColumn();
    
    if (!$useLocationOptionID) {
        // Try with 'id' column instead
        $verifyStmt = $pdo->prepare("SELECT id FROM poll_location_options WHERE id=? AND pollID=?");
        $verifyStmt->execute([$locationId, $pollID]);
        if (!$verifyStmt->fetchColumn()) {
            throw new Exception('Location not found');
        }
        $useLocationOptionID = false;
    } else {
        $useLocationOptionID = true;
    }
    
    // Check existing vote
    $checkStmt = $pdo->prepare("SELECT locationOptionID FROM poll_votes WHERE pollID=? AND userID=? AND locationOptionID IS NOT NULL");
    $checkStmt->execute([$pollID, $userID]);
    $previousLocationId = $checkStmt->fetchColumn();
    
    $pdo->beginTransaction();
    
    $idColumn = $useLocationOptionID ? 'locationOptionID' : 'id';
    
    if ($previousLocationId) {
        // Update existing vote
        $updateStmt = $pdo->prepare("UPDATE poll_votes SET locationOptionID=?, vote_time=NOW() WHERE pollID=? AND userID=?");
        $updateStmt->execute([$locationId, $pollID, $userID]);
        
        if ($previousLocationId != $locationId) {
            // Update vote counts
            $pdo->prepare("UPDATE poll_location_options SET numVotes = numVotes - 1 WHERE {$idColumn} = ?")->execute([$previousLocationId]);
            $pdo->prepare("UPDATE poll_location_options SET numVotes = numVotes + 1 WHERE {$idColumn} = ?")->execute([$locationId]);
        }
    } else {
        // Insert new vote
        $insertStmt = $pdo->prepare("INSERT INTO poll_votes (pollID, userID, locationOptionID, vote_time) VALUES (?, ?, ?, NOW())");
        $insertStmt->execute([$pollID, $userID, $locationId]);
        
        $pdo->prepare("UPDATE poll_location_options SET numVotes = numVotes + 1 WHERE {$idColumn} = ?")->execute([$locationId]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true]);
}

function handleLocationAdd($pdo, $userID) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    $pollID = intval($input['pollID'] ?? 0);
    $address = trim($input['address'] ?? '');
    $latitude = floatval($input['latitude'] ?? 0);
    $longitude = floatval($input['longitude'] ?? 0);
    
    if (!$pollID || !$address || !$latitude || !$longitude) {
        throw new Exception('Missing required parameters');
    }
    
    // Validate coordinates (Australia bounds)
    if ($latitude < -45 || $latitude > -10 || $longitude < 110 || $longitude > 155) {
        throw new Exception('Coordinates appear to be outside Australia');
    }
    
    // Check for duplicates
    $duplicateStmt = $pdo->prepare("SELECT locationOptionID FROM poll_location_options WHERE pollID=? AND address=?");
    $duplicateStmt->execute([$pollID, $address]);
    if ($duplicateStmt->fetchColumn()) {
        throw new Exception('This location option already exists');
    }
    
    // Insert new location (using correct column names)
    $insertStmt = $pdo->prepare("INSERT INTO poll_location_options (pollID, address, latitude, longitude, created_by, create_time, numVotes) VALUES (?, ?, ?, ?, ?, NOW(), 0)");
    $insertStmt->execute([$pollID, $address, $latitude, $longitude, $userID]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Location added successfully',
        'location_id' => $pdo->lastInsertId()
    ]);
}

function handleLocationData($pdo, $userID) {
    $pollID = intval($_GET['pollID'] ?? 0);
    if (!$pollID) {
        throw new Exception('Missing poll ID');
    }
    
    // Try both possible column structures
    try {
        // Try locationOptionID first
        $locStmt = $pdo->prepare("SELECT locationOptionID as id, address, numVotes FROM poll_location_options WHERE pollID = ? ORDER BY numVotes DESC, create_time ASC");
        $locStmt->execute([$pollID]);
        $locations = $locStmt->fetchAll();
    } catch (Exception $e) {
        // If that fails, try id column
        $locStmt = $pdo->prepare("SELECT id, address, numVotes FROM poll_location_options WHERE pollID = ? ORDER BY numVotes DESC, create_time ASC");
        $locStmt->execute([$pollID]);
        $locations = $locStmt->fetchAll();
    }
    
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
}
?>