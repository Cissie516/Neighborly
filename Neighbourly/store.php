<?php
session_start();
require 'db-connection.php';
require_once 'admin-track-activity.php';
$userTracker = initTracker($conn);

$search = $conn->query("SELECT * FROM storeItems ORDER BY id");
$items = $search->fetchAll(PDO::FETCH_ASSOC);
$search = $conn->query("SELECT DISTINCT tag FROM storeTags ORDER BY tag ASC");
$categories = $search->fetchAll(PDO::FETCH_ASSOC);

$cart = [];
$isInStock = true;
$alreadyInCart = false;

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

if (isset($_POST['filter'])) {
    require 'db-connection.php';

    if (isset($_POST['min-price']) && is_numeric($_POST['min-price'])) {
        $min = floatval(sanitise($_POST['min-price']));
        if ($min < 0) {
            $min = 0;
        }
    } else {
        $min = 0;
    }

    if (isset($_POST['max-price']) && is_numeric($_POST['max-price'])) {
        $max = floatval(sanitise($_POST['max-price']));
        if ($max < 0) {
            $max = 1000000;
        }
    } else {
        $max = 1000000;
    }

    if (isset($_POST['in-stock'])) {
        $inStockInput = sanitise($_POST['in-stock']);
        if ($inStockInput === 'on') {
            $inStock = 0;
        } else {
            $inStock = -1;
        }
    } else {
        $inStock = -1;
    }

    $sortBy = 'name';
    $sortOrder = 'ASC';
    $allowedSortBy = ['name', 'price'];
    $allowedSortOrder = ['ASC', 'DESC'];

    if (isset($_POST['sort-by']) && in_array($_POST['sort-by'], $allowedSortBy)) {
        $sortBy = sanitise($_POST['sort-by']);
    }

    if (isset($_POST['sort-order']) && in_array(strtoupper($_POST['sort-order']), $allowedSortOrder)) {
        $sortOrder = strtoupper(sanitise($_POST['sort-order']));
    }

    $tagClause = '';
    $tagPlaceholders = [];
    $tagValues = [];

    if (isset($_POST['tags'])) {
        if (is_array($_POST['tags'])) {
            foreach ($_POST['tags'] as $i => $tag) {
                $sanitisedTag = sanitise($tag);
                $placeholder = ":tag$i";
                $tagPlaceholders[] = $placeholder;
                $tagValues[$placeholder] = $sanitisedTag;
            }

            if (count($tagPlaceholders) > 0) {
                $tagClause = "AND storeTags.tag IN (" . implode(', ', $tagPlaceholders) . ")";
            }
        }
    }

    $sql = "
        SELECT 
            storeItems.id,
            storeItems.name,
            storeItems.description,
            storeItems.price,
            storeItems.inStock,
            storeItems.imageLocation,
            storeItems.imageAlt,
            storeTags.tag
        FROM 
            storeItems
        LEFT JOIN 
            storeTags ON storeItems.id = storeTags.itemID
        WHERE 
            storeItems.price BETWEEN :min AND :max
            AND storeItems.inStock > :inStock
            $tagClause
        ORDER BY storeItems.$sortBy $sortOrder
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':min', $min, PDO::PARAM_STR);
    $stmt->bindValue(':max', $max, PDO::PARAM_STR);
    $stmt->bindValue(':inStock', $inStock, PDO::PARAM_INT);

    foreach ($tagValues as $placeholder => $tag) {
        $stmt->bindValue($placeholder, $tag);
    }

    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Remove duplicates from items with multiple tags
    $items = [];
    foreach ($results as $result) {
        $id = $result['id'];
        if (!isset($items[$id])) {
            $items[$id] = $result;
            $items[$id]['tags'] = [];
        }
        if (!empty($result['tag'])) {
            $items[$id]['tags'][] = $result['tag'];
        }
    }
    $items = array_values($items);
}

if (isset($_POST['item'])) {
    $cartItemId = (int)$_POST['item'];
    $cartItemQty = (int)$_POST['qty'];

    $storeItem = null;
    foreach ($items as $item) {
        if ($item['id'] == $cartItemId) {
            $storeItem = $item;
            break;
        }
    }

    if ($storeItem && $storeItem['inStock'] > 0) {
        if (isset($cart[$cartItemId])) {
            $cart[$cartItemId] += $cartItemQty;
            trackCart('add_item', $cart[$cartItemId], $cartItemQty);
        } else {
            $cart[$cartItemId] = $cartItemQty;
        }

        $_SESSION['cart'] = $cart;
    }
}

function itemAddMessage($isInStock, $alreadyInCart)
{
    if (isset($_POST['item']) && $isInStock === true) {
        echo "<div class=\"message-card success animate-fadeInUp\">
                <span class=\"material-symbols-outlined\">check_circle</span>
                <div>
                    <strong>Success!</strong> Item added to your cart.
                </div>
              </div>";
    } else if (isset($_POST['item']) && $isInStock === false) {
        echo "<div class=\"message-card error animate-fadeInUp\">
                <span class=\"material-symbols-outlined\">error</span>
                <div>
                    <strong>Sorry!</strong> The item you tried to add is out of stock.
                </div>
              </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Organisation Store</title>
    <link rel="stylesheet" href="resources/css/style2.css" />
    <link rel="stylesheet" href="resources/css/theme2.css" />
    <link rel="stylesheet" href="resources/css/store-style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>

<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php require 'navbar.php'; ?>

    <main id="main-content" class="layout-container" style="margin-bottom: var(--spacing-3xl);">
        <div class="store-layout">
            <!-- Sidebar -->
            <aside class="store-sidebar">
                <h2 class="text-section">
                    <span class="material-symbols-outlined">tune</span>
                    Filter Products
                </h2>
                
                <form id="filter-form" action="store.php" method="POST">
                    <!-- Sort Section -->
                    <div class="filter-section">
                        <h3>
                            <span class="material-symbols-outlined">sort</span>
                            Sort By
                        </h3>
                        <select class='store-filter-select' name='sort-by' id='sort-by'>
                            <option value='alpha'>Alphabetical</option>
                            <option value='price'>Price</option>
                        </select>
                        <select class='store-filter-select' name='sort-order' id='sort-order'>
                            <option value='ASC'>Ascending</option>
                            <option value='DESC'>Descending</option>
                        </select>
                    </div>

                    <!-- Category Section -->
                    <div class="filter-section">
                        <h3>
                            <span class="material-symbols-outlined">category</span>
                            Category
                        </h3>
                        <div class="scroll-box">
                            <?php
                            foreach ($categories as $cat) {
                                $tag = $cat['tag'];
                                echo "<label for='$tag'>
                                        <input class='store-chk' id='$tag' type='checkbox' name='tags[]' value='$tag' />
                                        $tag
                                      </label>";
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Price Section -->
                    <div class="filter-section">
                        <h3>
                            <span class="material-symbols-outlined">attach_money</span>
                            Price
                        </h3>
                        <label for="min-price">Minimum</label>
                        <input type="number" class="price-input" name="min-price" id="min-price" placeholder="$0.00">
                        <label for="max-price">Maximum</label>
                        <input type="number" class="price-input" name="max-price" id="max-price" placeholder="$9999.00">
                    </div>

                    <!-- Stock Section -->
                    <div class="filter-section">
                        <label for="in-stock" class="stock-filter">
                            <input type="checkbox" name="in-stock" id="in-stock">
                            <span class="material-symbols-outlined">inventory</span>
                            In stock only
                        </label>
                    </div>

                    <!-- Filter Button -->
                    <input type="submit" name="filter" id="filter" value="Filter Items" class="filter-btn">
                </form>
            </aside>

            <!-- Main Content -->
            <div class="store-content">
                <!-- Store Header -->
                <div class="store-header">
                    <h1 class="store-title">Community Organisation Store</h1>
                    <p class="store-subtitle">Discover amazing products from our community organization</p>
                </div>

                <!-- Messages -->
                <?php
                itemAddMessage($isInStock, $alreadyInCart);
                ?>

                <!-- Products Grid -->
                <div class="store-area">
                    <?php
                    if (empty($items)) {
                        echo '<div class="empty-state">
                                <div class="material-symbols-outlined">inventory_2</div>
                                <h2>No products found</h2>
                                <p>Try adjusting your filters or check back later for new items.</p>
                              </div>';
                    } else {
                        foreach ($items as $item) {
                            $id = $item["id"];
                            $name = $item["name"];
                            $desc = $item["description"];
                            $price = $item["price"];
                            $stock = $item["inStock"];
                            $loc = $item["imageLocation"];
                            $alt = $item["imageAlt"];

                            $outOfStockClass = ($stock == 0) ? 'out-of-stock' : '';
                            
                            echo "<article class=\"store-item $outOfStockClass\" id='$name'>
                                    <h2>
                                        $name
                                        <span class=\"price-tag\">$$price</span>
                                    </h2>
                                    <img src='resources/img/$loc' alt='$alt' class='store-image'>
                                    <p>$desc</p>
                                    <form action='store.php' method='POST' class='product-actions'>";
                            
                            if ($stock > 0) {
                                echo "<label for='qty-$id'>Quantity:</label>
                                      <input type='number' name='qty' id='qty-$id' class='qty-input' value='1' required min='1' max='$stock'>
                                      <button class='button' type='submit' name='item' value='$id'>
                                          <span class='material-symbols-outlined'>shopping_cart</span>
                                          Add to Cart
                                      </button>";
                            } else {
                                echo "<button class='button' type='submit' name='item' disabled value='$id'>
                                          <span class='material-symbols-outlined'>block</span>
                                          Out of Stock
                                      </button>";
                            }
                            
                            echo "</form></article>";
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add to cart animation
            const addToCartButtons = document.querySelectorAll('.button:not(:disabled)');
            addToCartButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    // Visual feedback for better UX
                    const originalHTML = this.innerHTML;
                    this.innerHTML = `
                        <span class="material-symbols-outlined">check</span>
                        Adding...
                    `;
                    this.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
                    
                    // Reset after a short delay (form will submit)
                    setTimeout(() => {
                        this.innerHTML = originalHTML;
                        this.style.background = '';
                    }, 1500);
                });
            });

            // Category checkbox interactions
            const categoryLabels = document.querySelectorAll('.scroll-box label');
            categoryLabels.forEach(label => {
                label.addEventListener('click', function(e) {
                    if (e.target === this) {
                        const checkbox = this.querySelector('input[type="checkbox"]');
                        checkbox.checked = !checkbox.checked;
                    }
                });
            });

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
        });
    </script>
</body>

</html>