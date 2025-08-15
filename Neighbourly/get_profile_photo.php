<?php
session_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$host = "talsprddb02.int.its.rmit.edu.au";
$db   = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

$dsn = "mysql:host=$host;dbname=$db";

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

error_log("=== Photo Request Details ===");
error_log("HTTP_HOST: " . ($_SERVER['HTTP_HOST'] ?? 'not set'));
error_log("REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'not set'));
error_log("QUERY_STRING: " . ($_SERVER['QUERY_STRING'] ?? 'not set'));
error_log("HTTP_REFERER: " . ($_SERVER['HTTP_REFERER'] ?? 'not set'));
error_log("REMOTE_ADDR: " . ($_SERVER['REMOTE_ADDR'] ?? 'not set'));

try {
    error_log("\n\n=== Starting photo retrieval process ===");
    
    $conn = new PDO($dsn, $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    error_log("Database connection established");

    $path = $_GET['path'] ?? '';
    error_log("Received photo request with path: " . $path);
    
    if (preg_match('/^photo_(\d+)$/', $path, $matches)) {
        $photoId = $matches[1];
        error_log("Extracted photo ID: " . $photoId);
        
        $stmt = $conn->prepare("SELECT data, mime FROM user_profile_photo WHERE id = ?");
        $stmt->execute([$photoId]);
        error_log("Photo query executed");
        
        $photo = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Photo data retrieved: " . ($photo ? "yes" : "no"));
        
        if ($photo && $photo['data']) {
            error_log("MIME type: " . $photo['mime']);
            
            header('Content-Type: ' . $photo['mime']);
            
            $b64 = base64_encode($photo['data']);
            echo "data:" . $photo['mime'] . ";base64," . $b64;
            exit;
        } else {
            error_log("Photo not found in database");
            http_response_code(404);
            echo json_encode([
                'error' => 'Photo not found',
                'photo_id' => $photoId
            ]);
        }
    } else {
        error_log("Invalid path format: " . $path);
        http_response_code(400);
        echo json_encode([
            'error' => 'Invalid path format',
            'path' => $path
        ]);
    }
} catch(PDOException $e) {
    $error = $e->getMessage();
    error_log("Database error: " . $error);
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error',
        'message' => $error
    ]);
} catch(Exception $e) {
    $error = $e->getMessage();
    error_log("General error: " . $error);
    http_response_code(500);
    echo json_encode([
        'error' => 'General error',
        'message' => $error
    ]);
} 