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
            $_SESSION['coupon'] = $couponCode;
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="resources/css/style2.css" />
    <link rel="stylesheet" href="resources/css/theme2.css" />
    <link rel="stylesheet" href="resources/css/cart-style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>

<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php
        require 'navbar.php';
        // Track page view
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Shopping Cart';
        trackPage($currentPage, $pageTitle);
    ?>

    <main id="main-content" class="layout-container" style="margin-bottom: var(--spacing-3xl);">
        <!-- Cart Header -->
        <div class="cart-header">
            <h1 class="cart-title">
                <span class="material-symbols-outlined">shopping_cart</span>
                Shopping Cart
            </h1>
            <p class="cart-subtitle">Review your items and complete your purchase</p>
        </div>

        <?php
        // Show coupon success message
        if (isset($_POST['coupon'])) {
            echo "<div class=\"message-card success animate-fadeInUp\">
                    <span class=\"material-symbols-outlined\">check_circle</span>
                    <div>
                        <strong>Coupon Applied!</strong> You saved $$discount 😃
                    </div>
                  </div>";
        }

        if (count($cart) === 0) {
            echo "<div class=\"empty-cart\">
                    <div class=\"material-symbols-outlined\">shopping_cart</div>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any items to your cart yet. Browse our store to find amazing products!</p>
                    <a href=\"store.php\" class=\"btn-primary\">
                        <span class=\"material-symbols-outlined\">storefront</span>
                        Go to Store
                    </a>
                  </div>";
        } else {
            echo "<div class=\"cart-layout\">";
            
            // Cart Items Section
            echo "<div class=\"cart-items\">";
            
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

                        echo "<article class=\"cart-item\">
                                <div class=\"cart-item-header\">
                                    <h2 class=\"cart-item-name\">$name</h2>
                                    <span class=\"cart-item-price\">$price × $quantity = $" . number_format($itemTotal, 2) . "</span>
                                </div>
                                <div class=\"cart-item-actions\">
                                    <form action=\"cart.php\" method=\"POST\" class=\"quantity-section\">
                                        <label class=\"form-label\" for=\"qty-$id\">Quantity:</label>
                                        <div class=\"quantity-controls\">
                                            <input type=\"number\" id=\"qty-$id\" name=\"qty\" value=\"$quantity\" min=\"1\" max=\"$stock\" class=\"qty-input\">
                                            <input type=\"hidden\" name=\"update_id\" value=\"$id\">
                                            <button class=\"btn-action update\" type=\"submit\" name=\"update\" value=\"update\">
                                                <span class=\"material-symbols-outlined\">update</span>
                                                Update
                                            </button>
                                        </div>
                                    </form>
                                    <form action=\"cart.php\" method=\"POST\">
                                        <button class=\"btn-action remove\" type=\"submit\" name=\"remove\" value=\"$id\">
                                            <span class=\"material-symbols-outlined\">delete</span>
                                            Remove
                                        </button>
                                    </form>
                                </div>
                              </article>";
                    }
                }
            }
            echo "</div>";
            
            // Cart Summary Sidebar
            $totalCost -= $discount;
            $_SESSION["totalCost"] = $totalCost;
            $shownCost = sprintf("%0.2f", $totalCost);
            
            echo "<aside class=\"cart-summary\">
                    <div class=\"summary-section\">
                        <h3>
                            <span class=\"material-symbols-outlined\">receipt_long</span>
                            Order Summary
                        </h3>
                        <div class=\"total-cost\">
                            Total: $$shownCost
                        </div>
                    </div>
                    
                    <div class=\"summary-section\">
                        <h3>
                            <span class=\"material-symbols-outlined\">local_offer</span>
                            Coupon Code
                        </h3>
                        <form action=\"cart.php\" method=\"POST\" class=\"coupon-form\">
                            <input type=\"text\" name=\"coupon\" id=\"coupon\" class=\"coupon-input\" required placeholder=\"Enter coupon code\" aria-label=\"Coupon Code\">
                            <button name=\"apply-coupon\" id=\"apply-coupon\" type=\"submit\" class=\"coupon-btn\">
                                <span class=\"material-symbols-outlined\">redeem</span>
                                Apply Coupon
                            </button>
                        </form>
                    </div>
                  </aside>";
            
            echo "</div>";
            
            // Checkout Section
            echo "<section class=\"checkout-section\">
                    <h2 class=\"checkout-title\">
                        <span class=\"material-symbols-outlined\">payment</span>
                        Checkout
                        <small style=\"font-size: var(--font-size-sm); font-weight: normal; color: var(--highlight-text);\">* Required fields</small>
                    </h2>
                    
                    <form action=\"transaction-complete.php\" method=\"POST\">
                        <div class=\"form-row\">
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"first-name\">First Name *</label>
                                <input type=\"text\" name=\"first-name\" id=\"first-name\" class=\"form-input\" required placeholder=\"First Name\" aria-label=\"First Name\">
                            </div>
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"last-name\">Last Name *</label>
                                <input type=\"text\" name=\"last-name\" id=\"last-name\" class=\"form-input\" required placeholder=\"Last Name\" aria-label=\"Last Name\">
                            </div>
                        </div>
                        
                        <div class=\"form-row\">
                            <div class=\"form-group full-width\">
                                <label class=\"form-label\" for=\"email\">Email Address *</label>
                                <input type=\"email\" name=\"email\" id=\"email\" class=\"form-input\" required placeholder=\"your@email.com\" aria-label=\"Email Address\">
                            </div>
                        </div>
                        
                        <div class=\"form-row\">
                            <div class=\"form-group full-width\">
                                <label class=\"form-label\" for=\"address\">Street Address *</label>
                                <input type=\"text\" name=\"address\" id=\"address\" class=\"form-input\" required placeholder=\"123 Main Street\" aria-label=\"Street Address\">
                            </div>
                        </div>
                        
                        <div class=\"form-row\">
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"city\">City *</label>
                                <input type=\"text\" name=\"city\" id=\"city\" class=\"form-input\" required placeholder=\"City\" aria-label=\"City\">
                            </div>
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"postcode\">Postcode *</label>
                                <input type=\"text\" name=\"postcode\" id=\"postcode\" class=\"form-input\" required placeholder=\"1234\" aria-label=\"Postcode\">
                            </div>
                        </div>
                        
                        <div class=\"form-row\">
                            <div class=\"form-group full-width\">
                                <label class=\"form-label\" for=\"cardnum\">Card Number *</label>
                                <input type=\"text\" name=\"cardnum\" id=\"cardnum\" class=\"form-input\" required placeholder=\"1234 5678 9012 3456\" aria-label=\"Card Number\">
                            </div>
                        </div>
                        
                        <div class=\"form-row\">
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"month\">Expiry Month *</label>
                                <select required class=\"form-input\" name=\"month\" id=\"month\" aria-label=\"Expiry Month\">
                                    <option value=\"\" disabled selected>Month</option>
                                    <option value=\"01\">January</option>
                                    <option value=\"02\">February</option>
                                    <option value=\"03\">March</option>
                                    <option value=\"04\">April</option>
                                    <option value=\"05\">May</option>
                                    <option value=\"06\">June</option>
                                    <option value=\"07\">July</option>
                                    <option value=\"08\">August</option>
                                    <option value=\"09\">September</option>
                                    <option value=\"10\">October</option>
                                    <option value=\"11\">November</option>
                                    <option value=\"12\">December</option>
                                </select>
                            </div>
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"year\">Expiry Year *</label>
                                <select required class=\"form-input\" name=\"year\" id=\"year\" aria-label=\"Expiry Year\">
                                    <option value=\"\" disabled selected>Year</option>
                                    <option value=\"2025\">2025</option>
                                    <option value=\"2026\">2026</option>
                                    <option value=\"2027\">2027</option>
                                    <option value=\"2028\">2028</option>
                                    <option value=\"2029\">2029</option>
                                    <option value=\"2030\">2030</option>
                                    <option value=\"2031\">2031</option>
                                    <option value=\"2032\">2032</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class=\"form-row\">
                            <div class=\"form-group\">
                                <label class=\"form-label\" for=\"cardsec\">Security Code *</label>
                                <input type=\"number\" name=\"cardsec\" id=\"cardsec\" maxlength=\"4\" class=\"form-input\" required placeholder=\"123\" aria-label=\"Security Number\">
                            </div>
                        </div>
                        
                        <div class=\"checkout-actions\">
                            <input type=\"reset\" id=\"reset\" name=\"reset\" value=\"Reset Form\" class=\"btn-reset\">
                            <button name=\"submit\" id=\"submit\" class=\"btn-checkout\">
                                <span class=\"material-symbols-outlined\">credit_card</span>
                                Complete Purchase
                            </button>
                        </div>
                    </form>
                  </section>";
        }
        ?>
    </main>

    <script>
        // Enhanced interactivity
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide messages after 5 seconds
            const messageCards = document.querySelectorAll('.message-card');
            messageCards.forEach(card => {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(-20px)';
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 300);
                }, 5000);
            });

            // Add loading state to checkout button only (not cart action buttons)
            // const checkoutButton = document.querySelector('.btn-checkout');
            // if (checkoutButton) {
            //     checkoutButton.addEventListener('click', function(e) {
            //         // Only add loading state, don't prevent submission
            //         const originalHTML = this.innerHTML;
            //         this.innerHTML = `
            //             <span class="material-symbols-outlined">hourglass_empty</span>
            //             Processing...
            //         `;
            //         this.disabled = true;
            //     });
            // }

            // Quantity input validation
            const qtyInputs = document.querySelectorAll('.qty-input');
            qtyInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const min = parseInt(this.getAttribute('min')) || 1;
                    const max = parseInt(this.getAttribute('max')) || 999;
                    const value = parseInt(this.value);
                    
                    if (value < min) this.value = min;
                    if (value > max) this.value = max;
                });
            });

            // Card number formatting
            const cardInput = document.getElementById('cardnum');
            if (cardInput) {
                cardInput.addEventListener('input', function(e) {
                    // Remove all non-digit characters
                    let value = e.target.value.replace(/\D/g, '');
                    
                    // Add spaces every 4 digits
                    value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
                    
                    // Limit to 19 characters (16 digits + 3 spaces)
                    if (value.length > 19) {
                        value = value.substring(0, 19);
                    }
                    
                    e.target.value = value;
                });
            }

            // Security code validation
            const secInput = document.getElementById('cardsec');
            if (secInput) {
                secInput.addEventListener('input', function(e) {
                    // Remove all non-digit characters and limit to 4 digits
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length > 4) {
                        value = value.substring(0, 4);
                    }
                    e.target.value = value;
                });
            }

            // Form validation feedback (non-blocking)
            const requiredInputs = document.querySelectorAll('input[required], select[required]');
            requiredInputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (!this.value.trim()) {
                        this.style.borderColor = '#dc3545';
                        this.style.boxShadow = '0 0 0 3px rgba(220, 53, 69, 0.1)';
                    } else {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                    }
                });
                
                input.addEventListener('input', function() {
                    if (this.value.trim()) {
                        this.style.borderColor = '#28a745';
                        this.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.1)';
                    }
                });
            });

            // Smooth scrolling to checkout section
            const checkoutSection = document.querySelector('.checkout-section');
            if (checkoutSection && window.location.hash === '#checkout') {
                checkoutSection.scrollIntoView({ behavior: 'smooth' });
            }
        });
    </script>
</body>

</html>