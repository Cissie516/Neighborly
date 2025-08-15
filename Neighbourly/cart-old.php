<?php
session_start();
require 'db-connection.php';
require_once 'admin-track-activity.php';
$userTracker = initTracker($conn);

$search = $conn->query("SELECT * FROM storeItems ORDER BY id");
$items = $search->fetchAll(PDO::FETCH_ASSOC);
$search = $conn->query("SELECT * FROM storeCouponCodes");
$coupons = $search->fetchAll(PDO::FETCH_ASSOC);

$cart = [];
if (isset($_SESSION['cart'])) {
    $cart = $_SESSION['cart'];
}

function sanitise($input)
{
    $input = htmlspecialchars($input);
    $input = trim($input);
    $input = stripslashes($input);
    return $input;
}

$couponCode = "";
$discount = 0;

print_r($coupons);

if (isset($_SESSION['discount']))
{
    $discount = $_SESSION['discount'];
}

if (isset($_POST['apply-coupon']) && isset($_POST['coupon'])) {
    $couponCode = sanitise($_POST['coupon']);
    foreach ($coupons as $index)
    {
        if ($index['code'] === $couponCode)
        {
            $discount = $index['discount'];
            $_SESSION['discount'] = $discount;
        }
    }
}


if (isset($_POST['remove'])) {
    foreach ($cart as $index => $cartItem) {
        if (isset($_POST['remove'])) {
            $removeId = (int)$_POST['remove'];
            unset($cart[$removeId]);
            trackCart('remove_item', $cartItem);
            $_SESSION['cart'] = $cart;
        }
    }
}

if (isset($_POST['update']) && isset($_POST['update_id']) && isset($_POST['qty'])) {
    $updateId = (int)$_POST['update_id'];
    $newQty = max(1, (int)$_POST['qty']);

    if (isset($cart[$updateId])) {
        $cart[$updateId] = $newQty;
        $_SESSION['cart'] = $cart;
    }
}


if (isset($_POST['empty'])) {
    $cart = [];
    $_SESSION['cart'] = $cart;
    echo "Cart emptied";
}

echo '<pre>';
print_r($_POST);
echo '</pre>';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart</title>
    <link rel="stylesheet" href="resources/css/styles.css" />
</head>

<body>
    <?php
        require 'navbar.php';
        // Track page view
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Shopping Cart';
        trackPage($currentPage, $pageTitle);
    ?>
    <div class="posts-area">
        <h1>Shopping Cart</h1>

        <?php
        //empty cart functionality - used for debugging
        // echo "
        // <form action=\"cart.php\" method=\"POST\">
        //     <button name='empty' id=\"empty\" value=\"empty\">Empty Cart</button>
        // </form>
        // ";
        if (count($cart) === 0) {
            echo "<p>Your cart is empty, go to the store page and add some items.<p>";
            echo "<button onclick=\"location.href='store.php'\" name='store' id='store'>Go to store</button>";
        }
        ?>

        <?php

        if (isset($_POST['coupon']))
        {
            echo "<h2>Coupon applied! You saved $$discount 😃</h2>";
        }
        $totalCost = 0.0;
        foreach ($cart as $cartItemId => $quantity) {
            foreach ($items as $storeItem) {
                if ($storeItem["id"] == $cartItemId) {
                    $id = $storeItem["id"];
                    $name = $storeItem["name"];
                    $desc = $storeItem["description"];
                    $price = $storeItem["price"];
                    $stock = $storeItem["inStock"];
                    $loc = $storeItem["imageLocation"];
                    $alt = $storeItem["imageAlt"];

                    $itemTotal = $price * $quantity;
                    $totalCost += $itemTotal;

                    echo "
            <div class='post' id='$name'>
                <h2 class='cart-item-text'>$name - $$price x $quantity = $" . number_format($itemTotal, 2) . "
                    <form action='cart.php' method='POST'>
                        <button class='button' type='submit' name='remove' id='remove' value='$id'>Remove from Cart</button>
                    </form>
                    <form action='cart.php' method='POST'>
                        <label for='qty'>Quantity:</label>
                        <input type='number' id='qty' name='qty' value='$quantity' min='1'>
                        <input type='hidden' name='update_id' value='$id'>
                        <button class='button' type='submit' name='update' value='update'>Update</button>
                    </form>
                </h2>
            </div>";
                }
            }
        }
        $totalCost -= $discount;
        $_SESSION["totalCost"] = $totalCost;

        if (sizeOf($cart) != 0) {
            $shownCost = sprintf("%0.2f", $totalCost);
            echo "<p style='font-weight: bold'>Total Cost: $$shownCost</p>";
            
            echo "
            <form action='cart.php' method='POST'>
                <p>Coupon Code
                <input type='text' name='coupon' id='coupon' required placeholder='Coupon Code' aria-label='Coupon Code'>
                </p>
                <input name='apply-coupon' id='apply-coupon' type='submit' value='Apply Coupon'>
            </form>
            ";

            echo "<h2>Checkout - Items marked with * are required</h2>";
            echo "<form action='transaction-complete.php' method='POST'>
            <p>Name
            <input type='text' name='first-name' id='first-name' required placeholder='First Name*' aria-label='First Name'>
            <input type='text' name='last-name' id='last-name' required placeholder='Last Name*' aria-label='Last Name'></p>
            
            <p>Shipping Address
            <input type='text' name='street-addr' id='street-addr' required placeholder='Street Address*' aria-label='Street Address'>
            <input type='text' name='suburb' id='suburb' required placeholder='City/Suburb*' aria-label='City/Suburb'>
            <select required class='cart-state' name='state' id='state' aria-label='State'>
                <option value='' disabled selected>State*</option>
                <option value='VIC'>Victoria</option>
                <option value='NSW'>New South Wales</option>
                <option value='QLD'>Queensland</option>
                <option value='NT'>Northern Teritory</option>
                <option value='TAS'>Tasmania</option>
                <option value='ACT'>Australian Capital Teritory</option>
                <option value='WA'>Western Australia</option>
            <input type='text' name='postcode' id='postcode' required placeholder='Postcode*' aria-label='Postcode'></p>
            
            <p>Contact Information
            <input type='email' name='email' id='email' required placeholder='Email*' aria-label='Email'>
            <input type='tel' name='phone' id='phone' required placeholder='Phone Number*' aria-label='Phone Number'></p>
            
            <p>Payment Information
            <input type='text' name='cardholder' id='cardholder' placeholder='Cardholder name (leave blank if same as above)' aria-label='Cardholder name (leave blank if same as above)'>
            <input type='number' name='cardnum' id='cardnum' maxlength='16' required placeholder='Card Number*' aria-label='Card Number'>
            <select required class='cart-card' name='month' id='month' aria-label='Expiry Month'>
                <option value='' disabled selected>Expiry Month</option>
                <option value='01'>January</option>
                <option value='02'>February</option>
                <option value='03'>March</option>
                <option value='04'>April</option>
                <option value='05'>May</option>
                <option value='06'>June</option>
                <option value='07'>July</option>
                <option value='08'>August</option>
                <option value='09'>September</option>
                <option value='10'>October</option>
                <option value='11'>November</option>
                <option value='12'>December</option>
            </select> /
            <select required class='cart-card' name='year' id='year' aria-label='Expiry Year'>
                <option value='' disabled selected>Expiry Year</option>
                <option value='2025'>2025</option>
                <option value='2026'>2026</option>
                <option value='2027'>2027</option>
                <option value='2028'>2028</option>
                <option value='2029'>2029</option>
                <option value='2030'>2030</option>
                <option value='2031'>2031</option>
                <option value='2032'>2032</option>
            </select>
            <input type='number' name='cardsec' id='cardsec' maxlength='3' required placeholder='Security Number*' aria-label='Security Number'>
            </p>
            <input name='submit' id='submit' type='submit' value='Complete Purchase'>
            <input type='reset' id='reset' name='reset' value='Reset Checkout'>
            </form>";
        }

        ?>

    </div>

</body>

</html>