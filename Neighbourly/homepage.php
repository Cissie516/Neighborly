<?php
session_start();

require 'db-connection.php';

//user data from database
$current_user = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Guest User';
$is_logged_in = isset($_SESSION['user_id']) ? true : false;

$steps = [
    [
        'icon' => '<span class="material-symbols-outlined">person_add</span>',
        'title' => '1. Sign Up',
        'description' => 'Join your local area community with just your email and neighborhood info.'
    ],
    [
        'icon' => '<span class="material-symbols-outlined">forum</span>',
        'title' => '2. Join Discussions',
        'description' => 'Connect with neighbors and help plan local meetups through our forum.'
    ],
    [
        'icon' => '<span class="material-symbols-outlined">crowdsource</span>',
        'title' => '3. Have your say',
        'description' => 'Vote in community polls to decide on your next meetup'
    ],
    [
        'icon' => '<span class="material-symbols-outlined">groups</span>',
        'title' => '3. Meet Up', 
        'description' => 'Attend local gatherings and build genuine friendships in your community.'
    ]
];

$areas = [];
$query = "SELECT DISTINCT suburb.id, suburb.name
          FROM post
          JOIN suburb ON post.location = suburb.id
          WHERE post.location IS NOT NULL
          ORDER BY suburb.name ASC
          LIMIT 12";

$stmt = $conn->query($query);

if ($stmt) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $areas[] = ['id' => $row['id'], 'name' => $row['name']];
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="resources/css/theme2.css"/>
    <link rel="stylesheet" href="resources/css/style2.css"/>
    <link rel="stylesheet" href="resources/css/homepage-style.css"/>
    <title>Community Connect - Homepage</title>
</head>
<body>

    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php 
        require 'navbar.php'; 
        // Track page view
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Homepage';
        trackPage($currentPage, $pageTitle);    
    ?>

    <main id="main-content" role="main" class="layout-container">
        
        <section class="card card-hero animate-fadeInUp" aria-labelledby="hero-heading">
            <div class="layout-container" style="position: relative; z-index: 2;">
                <div class="layout-grid grid-2" style="align-items: center;">
                    
                    <div class="animate-fadeInLeft">
                        <h1 id="hero-heading" class="text-hero">
                            Connect Locally, Meet Naturally
                        </h1>
                        <p class="text-subtitle">
                            Join your neighborhood community and turn online connections into real friendships through local meetups.
                        </p>
                        
                        <?php if (!$is_logged_in): ?>
                        <div class="btn-group mobile-stack">
                            <a href="login.php" class="btn btn-primary" aria-describedby="login-description">
                                <span class="material-symbols-outlined">key_vertical</span>    
                                Log In
                            </a>
                            <a href="register.php" class="btn btn-secondary" aria-describedby="signup-description">
                                <span class="material-symbols-outlined">person_add</span>
                                Sign Up
                            </a>
                        </div>
                        <div id="login-description" class="sr-only">Access your existing community account</div>
                        <div id="signup-description" class="sr-only">Create a new account to join your local community</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="animate-fadeInRight">
                        <img src="resources/img/CommunityGathering.jpg" 
                             alt="Community members gathering together in a local park, showing people of diverse backgrounds connecting and socializing"
                             style="width: 100%; height: 350px; object-fit: cover; border-radius: var(--radius-xl); box-shadow: var(--shadow-lg);">
                    </div>
                    
                </div>
            </div>
        </section>

        <?php if (!$is_logged_in): ?>
        <section class="card" aria-labelledby="cta-heading">
            <div class="text-center">
                <h2 id="cta-heading" class="text-section">Ready to Build Your Community?</h2>
                <p class="text-body mb-lg">Join hundreds of Melbourne residents creating meaningful connections.</p>
                <a href="#areas" class="btn btn-secondary" onclick="scrollToAreas(); return false;">
                    <span class="material-symbols-outlined">location_on</span>
                    Find My Area
                </a>
            </div>
        </section>
        <?php else: ?>
        <section class="card" aria-labelledby="welcome-heading">
            <div class="text-center">
                <h2 id="welcome-heading" class="text-section">
                    Welcome to Your Community, <?php echo htmlspecialchars($current_user); ?>!
                </h2>
                <p class="text-body">Start exploring and connecting with your neighbors today.</p>
            </div>
        </section>
        <?php endif; ?>

        <section class="layout-section" aria-labelledby="how-it-works-heading">
            <article class="card">
                <header class="card-header text-center">
                    <h2 id="how-it-works-heading" class="text-section">How It Works</h2>
                </header>
                
                <div class="card-content">
                    <div class="layout-grid grid-auto" style="grid-template-columns: repeat(4, 1fr);">
                        <?php foreach ($steps as $index => $step): ?>
                            <div class="card card-feature" role="article">
                                <div class="icon-circle" aria-hidden="true">
                                    <span><?php echo $step['icon']; ?></span>
                                </div>
                                <h3 class="text-body" style="font-weight: 700; margin-bottom: var(--spacing-sm);">
                                    <?php echo htmlspecialchars($step['title']); ?>
                                </h3>
                                <p class="text-body">
                                    <?php echo htmlspecialchars($step['description']); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>
        </section>
            
        <section class="layout-section" id="areas" aria-labelledby="areas-heading">
            <article class="card">
                <header class="card-header text-center">
                    <h2 id="areas-heading" class="text-section">
                        <span class="material-symbols-outlined">globe</span>    
                        Active Areas in Melbourne
                    </h2>
                </header>
                
                <div class="card-content">
                    <div class="layout-grid grid-auto">
                        <?php foreach ($areas as $area): ?>
                            <div class="card card-area" 
                                role="button" 
                                tabindex="0"
                                data-area="<?php echo htmlspecialchars($area['name']); ?>" 
                                data-id="<?php echo htmlspecialchars($area['id']); ?>"
                                aria-label="Join <?php echo htmlspecialchars($area['name']); ?> community"
                                onkeydown="if(event.key==='Enter'||event.key===' '){this.click()}">
                                
                                <h3 class="text-body" style="font-weight: 700; margin-bottom: var(--spacing-sm);">
                                    <?php echo htmlspecialchars($area['name']); ?>
                                </h3>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>
            </article>
        </section>

        <section class="layout-section" aria-labelledby="contact-heading">
            <article class="card">
                <header class="card-header text-center">
                    <h2 id="contact-heading" class="text-section">
                        <span class="material-symbols-outlined">alternate_email</span>
                        Contact Neighbourly Administrators
                    </h2>
                </header>
                
                <div class="card-content text-center">
                    <p class="text-body">
                        To contact the site administrators of Neighbourly feel free to email us at 
                        <a href="mailto:admin@neighbourly.com.au" class="btn btn-ghost btn-sm">
                            admin@neighbourly.com.au
                        </a>
                    </p>
                </div>
            </article>
        </section>

    </main>

    <!-- Screen reader only content -->
    <div class="sr-only" aria-live="polite" id="announcements"></div>

    <script src="javascript/index_logic.js"></script>
</body>
</html>