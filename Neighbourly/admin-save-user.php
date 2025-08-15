<?php
require 'db-connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

//Validation
if (empty($name) || empty($email)) {
    http_response_code(400);
    echo json_encode(["error" => "Name and email are required."]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid email format."]);
    exit;
}

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if email is already in use
    if ($id) {
        // Updating: exclude self
        $stmt = $conn->prepare("SELECT user_id FROM user WHERE email = :email AND user_id != :id");
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    } else {
        // Creating: check all
        $stmt = $conn->prepare("SELECT user_id FROM user WHERE email = :email");
        $stmt->bindParam(':email', $email);
    }

    $stmt->execute();
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(["error" => "Email already in use."]);
        exit;
    }

    if ($id) {
        // UPDATE
        $modifiedTime = date('Y-m-d H:i:s');
        $stmt = $conn->prepare(
            "UPDATE user 
             SET display_name = :name, email = :email, modified_time = :modified_time 
             WHERE user_id = :id"
        );
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':modified_time', $modifiedTime);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->rowCount();
        echo json_encode([
            "success" => $rows > 0,
            "message" => $rows > 0 ? "User updated." : "No changes made or user not found.",
            "id" => $id
        ]);

    } else {
        // CREATE
        $createTime = date('Y-m-d H:i:s');
        $stmt = $conn->prepare(
            "INSERT INTO user (display_name, email, create_time) 
             VALUES (:name, :email, :create_time)"
        );
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':create_time', $createTime);
        $stmt->execute();

        $newId = $conn->lastInsertId();
        echo json_encode([
            "success" => true,
            "message" => "User created.",
            "id" => $newId
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    error_log("User save error: " . $e->getMessage(), 3, __DIR__ . "/error_log.txt");
    echo json_encode(["error" => "A database error occurred."]);
}
