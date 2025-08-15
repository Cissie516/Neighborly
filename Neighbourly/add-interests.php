<?php
header('Content-Type: application/json');

$host = "talsprddb02.int.its.rmit.edu.au";
$db   = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

try {
    $dsn = "mysql:host=$host;dbname=$db";
    $conn = new PDO($dsn, $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["interest"])) {
        $hobby = trim($_POST["interest"]);

        if ($hobby === "") {
            echo json_encode(["success" => false, "message" => "Empty interest."]);
            exit;
        }

        $stmt = $conn->prepare("SELECT id FROM interest WHERE hobby = ?");
        $stmt->execute([$hobby]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            echo json_encode(["success" => true, "id" => $existing["id"], "hobby" => $hobby]);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO interest (hobby) VALUES (?)");
        $stmt->execute([$hobby]);
        $id = $conn->lastInsertId();

        echo json_encode(["success" => true, "id" => $id, "hobby" => $hobby]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid request."]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Server error: " . $e->getMessage()]);
}
?>
