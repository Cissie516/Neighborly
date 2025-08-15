<?php
session_start();
header('Content-Type: application/json');
if(!isset($_SESSION['user_id'],$_POST['post_id'])){
  echo json_encode(['success'=>false,'message'=>'Invalid']); exit;
}
$uid = $_SESSION['user_id'];
$pid = intval($_POST['post_id']);
$host="talsprddb02.int.its.rmit.edu.au";
$db="COSC3046_2502_G11";
$user="COSC3046_2502_G11";
$pass="4YE1GS9QXhIR";
$conn=new PDO("mysql:host=$host;dbname=$db;charset=utf8",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$stmt = $conn->prepare("
    UPDATE post
       SET deletedByAuthor = 1
     WHERE postID       = ?
       AND userID       = ?
");
$res = $stmt->execute([$pid, $uid]);
echo json_encode(['success'=>$res]);
?>