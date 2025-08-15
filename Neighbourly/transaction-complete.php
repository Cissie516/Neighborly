<?php
session_start();
require 'db-connection.php';
require_once 'admin-track-activity.php';
$userTracker = initTracker($conn);

function sanitise($input)
{
    $input = htmlspecialchars($input);
    $input = trim($input);
    $input = stripslashes($input);
    return $input;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Complete!</title>
    <link rel="stylesheet" href="resources/css/style2.css" />
    <link rel="stylesheet" href="resources/css/theme2.css" />
    <link rel="stylesheet" href="resources/css/cart-style.css" />
</head>

<body>
    <?php require "navbar.php" ?>
    <main id="main-content" class="layout-container" style="margin-bottom: var(--spacing-3xl);">
        <?php
        if (isset($_POST['submit'])) {
            // echo "<pre>";
            // echo print_r($_POST);
            // echo "</pre>";

            //Set variables from post for db entry
            $firstName = sanitise($_POST['first-name']);
            $lastName = sanitise($_POST['last-name']);
            $streetAddr = sanitise($_POST['address']);
            $city = sanitise($_POST['city']);
            // $state = sanitise($_POST['state']);
            $postcode = sanitise($_POST['postcode']);
            $email = sanitise($_POST['email']);
            // $phone = sanitise($_POST['phone']);
            // $cardholder = sanitise($_POST['cardholder']);
            $cardnum = sanitise($_POST['cardnum']);
            $month = sanitise($_POST['month']);
            $year = sanitise($_POST['year']);
            $cardsec = sanitise($_POST['cardsec']);
            $couponCode = $_SESSION['coupon'] ?? null;
            $discount = $_SESSION['discount'] ?? 0;
            $total = $_SESSION["totalCost"];

            //Prepare and execute SQL db modification
            $stmt = $conn->prepare("
            INSERT INTO storeCompletedOrders 
            (first_name, last_name, street_addr, suburb, postcode, email, cardnum, expiry_month, expiry_year, cardsec, coupon_code, discount, total)
            VALUES (:firstName, :lastName, :streetAddr, :city, :postcode, :email, :cardnum, :month, :year, :cardsec, :couponCode, :discount, :total)
            ");

            $stmt->execute([
            ':firstName' => $firstName,
            ':lastName' => $lastName,
            ':streetAddr' => $streetAddr,
            ':city' => $city,
            ':postcode' => $postcode,
            ':email' => $email,
            ':cardnum' => $cardnum,
            ':month' => $month,
            ':year' => $year,
            ':cardsec' => $cardsec,
            ':couponCode' => $couponCode,
            ':discount' => $discount,
            ':total' => $total,
            ]);

            //Save the row id (same is the id column) of the added transaction to a variable
            $id = $conn->lastInsertId();

            echo "
                <h2>Transaction Complete!</h2>
                <p>Your transaction ID is $id, please keep this for your records.</p>
            ";

            //Clear transaction related session variables
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon'], $_SESSION['discount'], $_SESSION['totalCost']);

        } else {
            echo "
                <h2>You seem to have gotten here by mistake, sorry about that</h2> 
                <p>Please return to the homepage using the navigation bar above</p>
            ";
        }
        ?>
    </main>
</body>

</html>