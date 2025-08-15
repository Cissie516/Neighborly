<?php 
session_start();  

require 'db-connection.php';
require 'admin-track-activity.php';
$userTracker = initTracker($conn);
$userTracker->trackLogout();

session_unset(); 
session_destroy();  
header('Location: login.php'); 
exit();  
?>