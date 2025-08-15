<?php
session_start();
$notLoggedIn = !isset($_SESSION['user_id']);
$loggedInUserID = $_SESSION['user_id'] ?? null;

require 'db-connection.php';

// Get suburbs that have posts with post counts
$suburbQuery = $conn->prepare("
    SELECT s.id, s.name, s.postcode, COUNT(p.postID) as post_count,
           MAX(p.timePosted) as latest_post
    FROM suburb s
    INNER JOIN post p ON s.id = p.location
    WHERE p.deletedByAuthor = 0 AND p.parentID IS NULL
    GROUP BY s.id, s.name, s.postcode
    HAVING post_count > 0
    ORDER BY latest_post DESC
");
$suburbQuery->execute();
$suburbsWithPosts = $suburbQuery->fetchAll(PDO::FETCH_ASSOC);

// Get all suburbs for the modal
$allSuburbsQuery = $conn->prepare("SELECT id, name, postcode FROM suburb ORDER BY name");
$allSuburbsQuery->execute();
$allSuburbs = $allSuburbsQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="resources/css/theme.css"/>
    <link rel="stylesheet" href="resources/css/style2.css"/>
    <link rel="stylesheet" href="resources/css/discussion-style.css"/>
    <title>Discussion Communities</title>
</head>
<body>
<?php 
    require 'navbar.php'; 
    // Track page view
    $currentPage = $_SERVER['REQUEST_URI'];
    $pageTitle = 'Discussion Communities';
    trackPage($currentPage, $pageTitle);  
?>

<div class="discussion-home">
    <?php if ($notLoggedIn): ?>
        <div class="blur-overlay"></div>
        <div class="login-prompt card">
            <h2 class="text-section">You must be logged in to access this page.</h2>
            <a class="btn btn-primary" href="login.php">Log In</a>
        </div>
    </div>
    </body>
    </html>
    <?php exit(); endif; ?>
    
    <div class="home-content">
        <div class="home-header">
            <h1 class="home-title">Discussion Communities</h1>
            <p class="home-subtitle">Join conversations happening in neighborhoods across your area</p>
        </div>
        <div class="home-actions">
            <div class="search-container">
                <input 
                    type="text" 
                    id="suburb-search" 
                    class="search-input" 
                    placeholder="Search suburbs..."
                    autocomplete="off"
                >
            </div>
            <button class="new-conversation-btn" id="new-conversation-btn">
                Don't see what you're looking for? Start your own conversation
            </button>
        </div>
        
        <div class="suburbs-grid" id="suburbs-grid">
            <?php if (empty($suburbsWithPosts)): ?>
                <div class="no-results">
                    <h3>No discussions yet</h3>
                    <p>Be the first to start a conversation in your suburb!</p>
                </div>
            <?php else: ?>
                <?php foreach ($suburbsWithPosts as $suburb): ?>
                    <div class="suburb-card" data-suburb-id="<?= $suburb['id'] ?>" data-suburb-name="<?= htmlspecialchars($suburb['name'] . ' ' . $suburb['postcode']) ?>">
                        <div class="suburb-name"><?= htmlspecialchars($suburb['name']) ?></div>
                        <div class="suburb-postcode"><?= htmlspecialchars($suburb['postcode']) ?></div>
                        <div class="suburb-stats">
                            <div class="post-count">
                                <?= $suburb['post_count'] ?> post<?= $suburb['post_count'] != 1 ? 's' : '' ?>
                            </div>
                            <div class="latest-post">
                                Latest: <?= date('M j', strtotime($suburb['latest_post'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal for selecting suburb -->
<div class="modal-overlay" id="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2 class="modal-title">Select a Suburb</h2>
            <button class="close-btn" id="close-modal">&times;</button>
        </div>
        <div class="modal-search">
            <input 
                type="text" 
                id="modal-search" 
                class="search-input" 
                placeholder="Search suburbs..."
                autocomplete="off"
            >
        </div>
        <div class="modal-suburbs" id="modal-suburbs">
            <?php foreach ($allSuburbs as $suburb): ?>
                <div class="modal-suburb-item" data-suburb-id="<?= $suburb['id'] ?>">
                    <div class="modal-suburb-name"><?= htmlspecialchars($suburb['name']) ?></div>
                    <div class="modal-suburb-postcode"><?= htmlspecialchars($suburb['postcode']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const suburbSearch = document.getElementById('suburb-search');
    const suburbsGrid = document.getElementById('suburbs-grid');
    const newConversationBtn = document.getElementById('new-conversation-btn');
    const modalOverlay = document.getElementById('modal-overlay');
    const closeModal = document.getElementById('close-modal');
    const modalSearch = document.getElementById('modal-search');
    const modalSuburbs = document.getElementById('modal-suburbs');
    
    // Store original suburb cards
    const originalSuburbCards = Array.from(suburbsGrid.children);
    
    // Search functionality for main page
    suburbSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        
        if (searchTerm === '') {
            // Show all original cards
            suburbsGrid.innerHTML = '';
            originalSuburbCards.forEach(card => {
                suburbsGrid.appendChild(card.cloneNode(true));
            });
            attachCardClickListeners();
        } else {
            // Filter cards
            const filteredCards = originalSuburbCards.filter(card => {
                const suburbName = card.dataset.suburbName.toLowerCase();
                return suburbName.includes(searchTerm);
            });
            
            suburbsGrid.innerHTML = '';
            
            if (filteredCards.length === 0) {
                suburbsGrid.innerHTML = `
                    <div class="no-results">
                        <h3>No suburbs found</h3>
                        <p>Try adjusting your search or start a new conversation.</p>
                    </div>
                `;
            } else {
                filteredCards.forEach(card => {
                    suburbsGrid.appendChild(card.cloneNode(true));
                });
                attachCardClickListeners();
            }
        }
    });
    
    // Modal functionality
    newConversationBtn.addEventListener('click', function() {
        modalOverlay.classList.add('active');
        modalSearch.focus();
    });
    
    closeModal.addEventListener('click', function() {
        modalOverlay.classList.remove('active');
        modalSearch.value = '';
        filterModalSuburbs('');
    });
    
    modalOverlay.addEventListener('click', function(e) {
        if (e.target === modalOverlay) {
            modalOverlay.classList.remove('active');
            modalSearch.value = '';
            filterModalSuburbs('');
        }
    });
    
    // Modal search functionality
    modalSearch.addEventListener('input', function() {
        filterModalSuburbs(this.value.toLowerCase().trim());
    });
    
    function filterModalSuburbs(searchTerm) {
        const suburbItems = modalSuburbs.querySelectorAll('.modal-suburb-item');
        
        suburbItems.forEach(item => {
            const suburbName = item.querySelector('.modal-suburb-name').textContent.toLowerCase();
            const suburbPostcode = item.querySelector('.modal-suburb-postcode').textContent.toLowerCase();
            
            if (searchTerm === '' || suburbName.includes(searchTerm) || suburbPostcode.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
    
    // Modal suburb selection
    modalSuburbs.addEventListener('click', function(e) {
        const suburbItem = e.target.closest('.modal-suburb-item');
        if (suburbItem) {
            const suburbId = suburbItem.dataset.suburbId;
            window.location.href = `discussion.php?suburb=${suburbId}`;
        }
    });
    
    // Suburb card click functionality
    function attachCardClickListeners() {
        const suburbCards = document.querySelectorAll('.suburb-card');
        suburbCards.forEach(card => {
            card.addEventListener('click', function() {
                const suburbId = this.dataset.suburbId;
                window.location.href = `discussion.php?suburb=${suburbId}`;
            });
        });
    }
    
    // Initial attachment of click listeners
    attachCardClickListeners();
    
    // Escape key to close modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modalOverlay.classList.contains('active')) {
            modalOverlay.classList.remove('active');
            modalSearch.value = '';
            filterModalSuburbs('');
        }
    });
});
</script>

</body>
</html>