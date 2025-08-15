<?php
session_start();
require 'db-connection.php';

$loggedInUserID = $_SESSION['user_id'] ?? null;
$loggedInUserName = $_SESSION['user_name'] ?? null;

if ($loggedInUserID) {
    $userSearch = $conn->query("SELECT * FROM user WHERE user_id = $loggedInUserID");
    if ($userSearch && $user = $userSearch->fetch(PDO::FETCH_ASSOC)) {
        $isAdmin = (int)$user['administrator'] === 1;
        if (!$isAdmin) {
            $_SESSION['error'] = "You do not have permission to access this page.";
            header("Location: homepage.php");
            exit;
        }
    }
} else {
    $_SESSION['error'] = "You do not have permission to access this page.";
    header("Location: homepage.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration Dashboard</title>
    <link rel="stylesheet" href="resources/css/style2.css" />
    <link rel="stylesheet" href="resources/css/theme2.css" />
    <link rel="stylesheet" href="resources/css/administration-home-style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="javascript/theme_logic.js" defer></script>
</head>

<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php 
        require 'navbar.php';
        // Track page view
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Administration Home';
        trackPage($currentPage, $pageTitle);
    ?>

    <main id="main-content" class="layout-container">
        <div class="layout-section">
            <!-- Page Header -->
            <div class="admin-header">
                <div class="admin-welcome">
                    <h1 class="text-hero">
                        <span class="material-symbols-outlined admin-icon">admin_panel_settings</span>
                        Administration Dashboard
                    </h1>
                    <p class="text-subtitle">
                        Welcome back, <?php echo htmlspecialchars($loggedInUserName); ?>! 
                        Manage your community platform from this central dashboard.
                    </p>
                </div>

                <?php
                    $totalPosts = $conn->query("SELECT COUNT(*) FROM post WHERE parentID IS NULL")->fetchColumn();
                    $totalUsers = $conn->query("SELECT COUNT(*) FROM user")->fetchColumn();
                    $activeAreas = $conn->query("SELECT COUNT(DISTINCT location) AS distinct_location_count FROM post WHERE location IS NOT NULL;")->fetchColumn();
                ?>
                
                <div class="admin-stats-summary">
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">people</span>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo $totalUsers; ?></span>
                            <span class="stat-label">Total Users</span>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">forum</span>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo $totalPosts; ?></span>
                            <span class="stat-label">Total Posts</span>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">location_city</span>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo $activeAreas; ?></span>
                            <span class="stat-label">Active Areas</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Dashboard Content -->
            <div class="admin-dashboard">
                 <!-- Map Section -->
                <div class="dashboard-section map-section">
                    <div class="card map-card">
                        <div class="card-header">
                            <h2 class="text-section">
                                <span class="material-symbols-outlined">map</span>
                                Community Locations
                            </h2>
                            <div class="card-actions">
                                <button class="btn btn-ghost btn-sm" id="center-map">
                                    <span class="material-symbols-outlined">my_location</span>
                                    Center Map
                                </button>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="map-container">
                                <div id="location-map" class="admin-map">
                                    <div class="map-loading">
                                        <span class="material-symbols-outlined">hourglass_empty</span>
                                        <p>Loading community map...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Section -->
                <div class="dashboard-section actions-section">
                    <div class="card actions-card">
                        <div class="card-header">
                            <h2 class="text-section">
                                <span class="material-symbols-outlined">settings</span>
                                Quick Actions
                            </h2>
                        </div>
                        <div class="card-content">
                            <div class="actions-grid">
                                <a href="administration-users.php" class="action-tile">
                                    <div class="action-icon">
                                        <span class="material-symbols-outlined">people</span>
                                    </div>
                                    <div class="action-content">
                                        <h3>Manage Users</h3>
                                        <p>View, edit, and moderate user accounts</p>
                                    </div>
                                    <div class="action-arrow">
                                        <span class="material-symbols-outlined">arrow_forward</span>
                                    </div>
                                </a>

                                <a href="administration-posts.php" class="action-tile">
                                    <div class="action-icon">
                                        <span class="material-symbols-outlined">forum</span>
                                    </div>
                                    <div class="action-content">
                                        <h3>Manage Posts</h3>
                                        <p>Review, moderate, and archive community posts</p>
                                    </div>
                                    <div class="action-arrow">
                                        <span class="material-symbols-outlined">arrow_forward</span>
                                    </div>
                                </a>

                                <div class="action-tile disabled">
                                    <div class="action-icon">
                                        <span class="material-symbols-outlined">trending_up</span>
                                    </div>
                                    <div class="action-content">
                                        <h3>Analytics Dashboard</h3>
                                        <p>Detailed insights and reporting tools</p>
                                        <div class="action-stats">
                                            <span class="coming-soon">Coming Soon</span>
                                        </div>
                                    </div>
                                    <div class="action-arrow">
                                        <span class="material-symbols-outlined">lock</span>
                                    </div>
                                </div>

                                <div class="action-tile disabled">
                                    <div class="action-icon">
                                        <span class="material-symbols-outlined">settings</span>
                                    </div>
                                    <div class="action-content">
                                        <h3>System Settings</h3>
                                        <p>Configure platform settings and preferences</p>
                                        <div class="action-stats">
                                            <span class="coming-soon">Coming Soon</span>
                                        </div>
                                    </div>
                                    <div class="action-arrow">
                                        <span class="material-symbols-outlined">lock</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


            </div>
        </div>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="javascript/administration-home.js"></script>
</body>
</html>