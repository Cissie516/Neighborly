<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = "talsprddb02.int.its.rmit.edu.au";
$db   = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";

$dsn = "mysql:host=$host;dbname=$db";
$conn = new PDO($dsn, $user, $password);

$parentID = $_GET['parentID'] ?? null;

if (!$parentID) {
    http_response_code(400);
    echo "Missing parent ID";
    exit;
}

$query = "SELECT post.postID, user.display_name, suburb.name AS suburbName,
               post.content, post.timePosted
        FROM post
        JOIN user ON post.userID = user.user_id
        LEFT JOIN suburb ON post.location = suburb.id
        WHERE post.parentID = ? and post.deletedByAuthor = 0
        ORDER BY post.timePosted";

$result = $conn->prepare($query);
$result->execute([$parentID]);
$replies = $result->fetchAll(PDO::FETCH_ASSOC);

foreach ($replies as &$reply) {
    if (is_null($reply['suburbName'])) {
        unset($reply['suburbName']);
    }
}

header("Content-Type: application/json");
echo json_encode($replies);
?>