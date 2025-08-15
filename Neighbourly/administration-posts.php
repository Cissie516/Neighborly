<?php
session_start();
require 'db-connection.php';

$loggedInUserID = $_SESSION['user_id'] ?? null;
$loggedInUserName = $_SESSION['user_name'] ?? null;

if ($loggedInUserID) {
    $userSearch = $conn->prepare("SELECT * FROM user WHERE user_id = ?");
    $userSearch->execute([$loggedInUserID]);
    if ($userSearch && $user = $userSearch->fetch(PDO::FETCH_ASSOC)) {
        $isAdmin = (int)$user['administrator'] === 1;
        if (!$isAdmin) {
            $_SESSION['error'] = "You do not have permission to access this page.";
            header("Location: homepage.php");
            exit;
        }
    } else {
        $_SESSION['error'] = "Invalid user session.";
        header("Location: homepage.php");
        exit;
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
    <title>Post Administration</title>
    <link rel="stylesheet" href="resources/css/style2.css" />
    <link rel="stylesheet" href="resources/css/theme2.css" />
    <link rel="stylesheet" href="resources/css/administration-posts-style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>

<body>
    <!-- Archive Confirmation Modal -->
    <div id="archive-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirm Archive</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to archive this post? This action can be undone later.</p>
            </div>
            <div class="modal-actions">
                <button id="confirm-archive" class="btn btn-primary">Archive Post</button>
                <button id="cancel-archive" class="btn btn-ghost">Cancel</button>
            </div>
        </div>
    </div>

    <?php 
        require 'navbar.php'; 
        // Track page view
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Manage Posts';
        trackPage($currentPage, $pageTitle);
    ?>

    <div class="layout-container">
        <main class="admin-posts-layout">
            <!-- Modern Admin Header -->
            <div class="admin-header">
                <div class="admin-welcome">
                    <div class="text-hero">
                        <span class="admin-icon material-symbols-outlined">forum</span>
                        <h1>Post Administration</h1>
                    </div>
                    <p class="text-subtitle">Manage and moderate community posts and discussions</p>
                </div>
                <div class="admin-stats-summary">
                    <?php
                    $totalPosts = $conn->query("SELECT COUNT(*) FROM post WHERE parentID IS NULL")->fetchColumn();
                    $archivedPosts = $conn->query("SELECT COUNT(*) FROM post WHERE parentID IS NULL AND archived = 1")->fetchColumn();
                    $deletedPosts = $conn->query("SELECT COUNT(*) FROM post WHERE parentID IS NULL AND deletedByAuthor = 1")->fetchColumn();
                    $activePosts = $totalPosts - $archivedPosts - $deletedPosts;
                    ?>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">forum</span>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo $activePosts; ?></div>
                            <div class="stat-label">Active Posts</div>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">inventory_2</span>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo $archivedPosts; ?></div>
                            <div class="stat-label">Archived Posts</div>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">delete</span>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo $deletedPosts; ?></div>
                            <div class="stat-label">Deleted Posts</div>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">leaderboard</span>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo $totalPosts; ?></div>
                            <div class="stat-label">Total Posts</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Controls Bar -->
            <div class="admin-controls-bar">
                <div class="search-section">
                    <div class="search-input-group">
                        <input type="text" id="post-search" placeholder="Search posts..." class="form-control search-input">
                    </div>
                </div>
                <div class="control-actions">
                    <button id="filter-toggle" class="btn btn-ghost btn-sm">
                        <span class="material-symbols-outlined">filter_alt</span>
                        Filters
                    </button>
                </div>
            </div>

            <!-- Filter Panel -->
            <div class="filter-panel hidden" id="posts-filter-panel">
                <div class="filter-group">
                    <div class="filter-pills">
                        <button class="filter-pill" data-filter="archived">Include Archived</button>
                        <button class="filter-pill" data-filter="onlyArchived">Only Archived</button>
                        <button class="filter-pill" data-filter="deleted">Include Deleted</button>
                        <button class="filter-pill" data-filter="onlyDeleted">Only Deleted</button>
                        <button class="filter-pill" id="location-pill">
                            Location
                            <span class="material-symbols-outlined">keyboard_arrow_down</span>
                        </button>
                    </div>
                </div>
                <div class="filter-controls">
                    <div class="control-group">
                        <label for="sort-by" class="form-label">Sort By:</label>
                        <select id="sort-by" class="form-control">
                            <option value="time-desc">Time Posted (Newest)</option>
                            <option value="time-asc">Time Posted (Oldest)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Location Multi-select -->
            <div class="posts-location-multiselect hidden" id="posts-location-options">
                <?php
                $locationQuery = $conn->prepare("SELECT DISTINCT s.id, s.name FROM post p
                                                JOIN suburb s ON p.location = s.id
                                                WHERE p.archived = 0");
                $locationQuery->execute();
                $locations = $locationQuery->fetchAll(PDO::FETCH_ASSOC);
                foreach ($locations as $loc) {
                    $locId = htmlspecialchars($loc['id']);
                    $locName = htmlspecialchars($loc['name']);
                    echo "<label class='posts-location-option'><input type='checkbox' class='location-checkbox' value='{$locId}'> {$locName}</label>";
                }
                ?>
            </div>

            <!-- Posts Management Layout -->
            <div class="posts-management-layout">
                <div class="posts-list" id="post-list">
                    <?php
                    // Updated query to include user information and deletedByAuthor
                    $postsQuery = $conn->prepare("
                        SELECT p.*, u.display_name, u.email, s.name as suburb_name 
                        FROM post p 
                        LEFT JOIN user u ON p.userID = u.user_id 
                        LEFT JOIN suburb s ON p.location = s.id
                        WHERE p.parentID IS NULL 
                        ORDER BY p.timePosted DESC
                    ");
                    $postsQuery->execute();
                    $posts = $postsQuery->fetchAll(PDO::FETCH_ASSOC);

                    function hasOverflowOrReplies($post, $conn) {
                        $id = $post['postID'];
                        $hasReplies = $conn->prepare("SELECT COUNT(*) FROM post WHERE parentID = ?");
                        $hasReplies->execute([$id]);
                        $count = $hasReplies->fetchColumn();
                        return strlen($post['content']) > 100 || $count > 0;
                    }

                    function renderPost($post, $conn) {
                        $id = $post['postID'];
                        $content = htmlspecialchars($post['content']);
                        $timePosted = date('M j, Y g:i A', strtotime($post['timePosted']));
                        $hasExtra = hasOverflowOrReplies($post, $conn);
                        $isArchived = $post['archived'] == 1;
                        $isDeleted = $post['deletedByAuthor'] == 1;
                        
                        // Hide archived and deleted posts by default
                        $cardDisplay = ($isArchived || $isDeleted) ? "style='display:none'" : "";
                        
                        // User information
                        $userName = $post['display_name'] ?: ($post['email'] ?: 'Unknown User');
                        $userEmail = $post['email'] ?: '';
                        $suburbName = $post['suburb_name'] ?: 'Unknown Location';
                        
                        echo "<div class='post-card' $cardDisplay id='post-$id' data-archived='{$post['archived']}' data-deleted='{$post['deletedByAuthor']}' data-location='{$post['location']}'>";
                        
                        // Post Header
                        echo "<div class='post-header'>";
                        echo "<div class='post-meta'>";
                        echo "<span class='post-id'>#$id</span>";
                        echo "<div class='post-user-info'>";
                        echo "<span class='post-author'>$userName</span>";
                        if ($userEmail && $userEmail !== $userName) {
                            echo "<span class='post-email'>($userEmail)</span>";
                        }
                        echo "</div>";
                        echo "<span class='post-location'>📍 $suburbName</span>";
                        echo "<span class='post-time'>$timePosted</span>";
                        if ($isArchived) {
                            echo "<span class='status-badge archived'>Archived</span>";
                        }
                        if ($isDeleted) {
                            echo "<span class='status-badge deleted'>Deleted by Author</span>";
                        }
                        echo "</div>";
                        echo "<div class='post-actions'>";
                        if (!$isDeleted) {
                            echo "<button class='btn btn-sm btn-ghost archive-btn' data-id='$id' data-archived='{$post['archived']}' data-type='post'>";
                            echo "<span class='material-symbols-outlined'>" . ($isArchived ? 'unarchive' : 'inventory_2') . "</span>";
                            echo "</button>";
                        }
                        echo "</div>";
                        echo "</div>";
                        
                        // Post Content (with opacity for deleted posts)
                        $contentClass = $isDeleted ? 'post-content deleted-content' : 'post-content';
                        echo "<div class='$contentClass'>";
                        if (strlen($content) > 200) {
                            $truncated = substr($content, 0, 200) . '...';
                            echo "<div class='post-preview'>$truncated</div>";
                            echo "<div class='post-full hidden'>$content</div>";
                            echo "<button class='btn btn-sm btn-ghost content-toggle'>Show more</button>";
                        } else {
                            echo "<div class='post-preview'>$content</div>";
                        }
                        echo "</div>";

                        // Replies Section
                        $repliesQuery = $conn->prepare("
                            SELECT p.*, u.display_name, u.email 
                            FROM post p 
                            LEFT JOIN user u ON p.userID = u.user_id 
                            WHERE p.parentID = ? 
                            ORDER BY p.timePosted ASC
                        ");
                        $repliesQuery->execute([$id]);
                        $replies = $repliesQuery->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (!empty($replies)) {
                            // Count non-archived and non-deleted replies for initial display
                            $activeReplies = array_filter($replies, function($reply) {
                                return $reply['archived'] != 1 && $reply['deletedByAuthor'] != 1;
                            });
                            $activeReplyCount = count($activeReplies);
                            
                            echo "<div class='post-replies'>";
                            echo "<div class='replies-header'" . ($activeReplyCount === 0 ? " style='display:none'" : "") . ">";
                            echo "<span class='material-symbols-outlined'>forum</span>";
                            echo "<span>$activeReplyCount " . ($activeReplyCount === 1 ? 'Reply' : 'Replies') . "</span>";
                            echo "</div>";
                            echo "<div class='replies-list hidden' id='replies-$id'>";
                            
                            foreach ($replies as $reply) {
                                $replyId = $reply['postID'];
                                $replyContent = htmlspecialchars($reply['content']);
                                $replyTime = date('M j, Y g:i A', strtotime($reply['timePosted']));
                                $isReplyArchived = $reply['archived'] == 1;
                                $isReplyDeleted = $reply['deletedByAuthor'] == 1;
                                $replyUserName = $reply['display_name'] ?: ($reply['email'] ?: 'Unknown User');
                                
                                // Hide archived and deleted replies by default
                                $replyDisplay = ($isReplyArchived || $isReplyDeleted) ? " style='display:none'" : "";
                                $replyClass = $isReplyDeleted ? 'reply-card deleted-reply' : 'reply-card';
                                
                                echo "<div class='$replyClass'$replyDisplay id='reply-$replyId' data-archived='{$reply['archived']}' data-deleted='{$reply['deletedByAuthor']}'>";
                                echo "<div class='reply-header'>";
                                echo "<div class='reply-meta'>";
                                echo "<span class='reply-author'>$replyUserName</span>";
                                echo "<span class='reply-time'>$replyTime</span>";
                                if ($isReplyArchived) {
                                    echo "<span class='status-badge archived' style='margin-left: var(--spacing-sm);'>Archived</span>";
                                }
                                if ($isReplyDeleted) {
                                    echo "<span class='status-badge deleted' style='margin-left: var(--spacing-sm);'>Deleted by Author</span>";
                                }
                                echo "</div>";
                                // Only show archive button for non-deleted replies
                                if (!$isReplyDeleted) {
                                    echo "<button class='btn btn-sm btn-ghost archive-btn' data-id='$replyId' data-archived='{$reply['archived']}' data-type='reply'>";
                                    echo "<span class='material-symbols-outlined'>" . ($isReplyArchived ? 'unarchive' : 'inventory_2') . "</span>";
                                    echo "</button>";
                                }
                                echo "</div>";
                                $replyContentClass = $isReplyDeleted ? 'reply-content deleted-content' : 'reply-content';
                                if (strlen($replyContent) > 150) {
                                    $replyTruncated = substr($replyContent, 0, 150) . '...';
                                    echo "<div class='$replyContentClass'>";
                                    echo "<div class='reply-preview'>$replyTruncated</div>";
                                    echo "<div class='reply-full hidden'>$replyContent</div>";
                                    echo "<button class='btn btn-sm btn-ghost reply-toggle'>Show more</button>";
                                    echo "</div>";
                                } else {
                                    echo "<div class='$replyContentClass'>$replyContent</div>";
                                }
                                echo "</div>";
                            }
                            echo "</div>";
                            echo "</div>";
                        }
                        
                        echo "</div>"; // End post-card
                    }

                    if (empty($posts)) {
                        echo "<div class='posts-empty-state'>";
                        echo "<span class='material-symbols-outlined'>forum</span>";
                        echo "<h3>No posts found</h3>";
                        echo "<p>There are currently no posts in the system.</p>";
                        echo "</div>";
                    } else {
                        foreach ($posts as $post) {
                            renderPost($post, $conn);
                        }
                    }
                    ?>
                </div>
            </div>
        </main>
    </div>
    <script src="javascript/administration-posts.js"></script>
</body>
</html>