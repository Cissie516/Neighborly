<?php
session_start();
header('Content-Type: application/json');

$userID = intval($_SESSION['user_id'] ?? 0);
$host = "talsprddb02.int.its.rmit.edu.au";
$db = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

try {
    $pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4",
        $user, $password,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
    );
    
    if (!$userID) {
        echo json_encode(['success' => false, 'message' => 'User not authenticated']);
        exit;
    }
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        exit;
    }
    
    $pollID = intval($input['pollID'] ?? 0);
    $address = trim($input['address'] ?? '');
    $latitude = floatval($input['latitude'] ?? 0);
    $longitude = floatval($input['longitude'] ?? 0);
    
    if (!$pollID || !$address || !$latitude || !$longitude) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }
    
    // Validate coordinates are reasonable (Australia bounds approximately)
    if ($latitude < -45 || $latitude > -10 || $longitude < 110 || $longitude > 155) {
        echo json_encode(['success' => false, 'message' => 'Coordinates appear to be outside Australia']);
        exit;
    }
    
    // Check if poll exists and is active
    $pollCheckStmt = $pdo->prepare("SELECT pollID FROM polls WHERE pollID=? AND active=1");
    $pollCheckStmt->execute([$pollID]);
    
    if (!$pollCheckStmt->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Poll not found or inactive']);
        exit;
    }
    
    // Check if this exact address already exists for this poll
    $duplicateCheckStmt = $pdo->prepare("SELECT locationOptionID FROM poll_location_options WHERE pollID=? AND address=?");
    $duplicateCheckStmt->execute([$pollID, $address]);
    
    if ($duplicateCheckStmt->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'This location option already exists']);
        exit;
    }
    
    // Insert the new location option
    $insertStmt = $pdo->prepare("
        INSERT INTO poll_location_options (pollID, address, latitude, longitude, created_by, create_time) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $insertStmt->execute([$pollID, $address, $latitude, $longitude, $userID]);
    
    $locationId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Location option added successfully',
        'location_id' => $locationId
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>