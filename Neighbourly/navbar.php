<?php
require 'db-connection.php';
require_once 'admin-track-activity.php';

$userTracker = initTracker($conn);

$loggedInUserID = $_SESSION['user_id'] ?? null;
$loggedInUserName = $_SESSION['user_name'] ?? null;

echo "
<head>
    <link href=\"https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined\" rel=\"stylesheet\" />
    <link rel=\"stylesheet\" href=\"resources/css/theme2.css\" />
    <link rel=\"stylesheet\" href=\"resources/css/style2.css\" />
    <script src=\"javascript/navbar_logic.js\" defer></script>
    <script src=\"javascript/cookie-consent.js\"></script>
    <script src=\"javascript/theme_logic.js\" defer></script>
</head>
<header>
    <div class=\"top-header\">
        <img src=\"resources/img/logo.png\" alt=\"Logo\" class=\"logo\" />
        <h1 class=\"site-title\">NEIGHBOURLY</h1>
    </div>
    <nav class=\"navbar\">
        <div class=\"nav-left\">
            <a href=\"homepage.php\" class=\"nav-link\">Homepage</a>
            <a href=\"store.php\" class=\"nav-link\">Store</a>
";

if ($loggedInUserID) {
    echo "<a href=\"discussion-home.php\" class=\"nav-link\">Discussion</a>";

    $userSearch = $conn->query("SELECT * FROM user WHERE user_id = $loggedInUserID");
    if ($userSearch && $user = $userSearch->fetch(PDO::FETCH_ASSOC)) {
        $isAdmin = (int)$user['administrator'] === 1;
        $currentPage = basename($_SERVER['PHP_SELF']);

        if ($isAdmin) {
            if (in_array($currentPage, ['administration-users.php', 'administration-posts.php'])) {
                echo "<div class=\"dropdown\">
                        <a href=\"administration-home.php\" class=\"nav-link\">Administration</a>
                        <div class=\"dropdown-menu\">
                            <a href=\"administration-users.php\" class=\"nav-link\">Manage Users</a>
                            <a href=\"administration-posts.php\" class=\"nav-link\">Manage Posts</a>
                        </div>
                    </div>";
            } else {
                echo "<a href=\"administration-home.php\" class=\"nav-link\">Administration</a>";
            }
        }
    }
}

echo "
        </div>
        <div class=\"nav-right\">
            <a href=\"cart.php\" class=\"nav-link\"><span class=\"material-symbols-outlined\">shopping_cart</span></a>
            <div class=\"dropdown\">
                <span class=\"material-symbols-outlined\">account_circle</span>
                <div class=\"dropdown-menu\">
";
if ($loggedInUserID) {
    echo "
    <a href=\"settings.php\" class=\"nav-link\">Settings</a>
    <a href=\"logout.php\" class=\"nav-link\">Logout</a>
    ";
} else {
    echo "<a href=\"login.php\" class=\"nav-link\">Login</a>";
}

echo "
                </div>
            </div>
        </div>
    </nav>
</header>
"
?>


