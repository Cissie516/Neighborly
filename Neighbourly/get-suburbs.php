<?php
require 'db-connection.php';
header('Content-Type: application/json');

$search = $conn->query("
    SELECT DISTINCT suburb.postcode
    FROM post
    JOIN suburb ON post.location = suburb.id
    WHERE post.location IS NOT NULL;    
");
$postcodes = $search->fetchAll(PDO::FETCH_COLUMN);

$postcodes = array_filter($postcodes, fn($pc) => is_numeric($pc));

echo json_encode(array_values($postcodes));
?>