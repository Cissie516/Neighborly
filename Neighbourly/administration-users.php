<?php
session_start();
require 'db-connection.php';

// Consolidated authentication check
function checkAdminAccess($conn) {
    $loggedInUserID = $_SESSION['user_id'] ?? null;
    
    if (!$loggedInUserID) {
        $_SESSION['error'] = "You do not have permission to access this page.";
        header("Location: homepage.php");
        exit;
    }
    
    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT administrator FROM user WHERE user_id = ?");
    $stmt->execute([$loggedInUserID]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || (int)$user['administrator'] !== 1) {
        $_SESSION['error'] = "You do not have permission to access this page.";
        header("Location: homepage.php");
        exit;
    }
}

checkAdminAccess($conn);

// Fetch users with prepared statement
$stmt = $conn->prepare("SELECT user_id, display_name, email, locked, banned, administrator FROM user ORDER BY display_name");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <link rel="stylesheet" href="resources/css/style2.css" />
    <link rel="stylesheet" href="resources/css/theme.css" />
    <link rel="stylesheet" href="resources/css/administration-users-style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <script src="javascript/administration-user.js" defer></script>
    <script src="javascript/theme_logic.js" defer></script>
    
</head>

<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php 
        require 'navbar.php';
        // Track page view
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Manage Users';
        trackPage($currentPage, $pageTitle);
    ?>

    <main id="main-content" class="layout-container">
        <div class="layout-section">
            <!-- Page Header -->
            <div class="admin-header">
                <div class="admin-welcome">
                    <h1 class="text-hero">
                        <span class="material-symbols-outlined admin-icon">people</span>
                        User Management
                    </h1>
                    <p class="text-subtitle">
                        Manage user accounts, permissions, and moderation settings for your community platform.
                    </p>
                </div>
                <div class="admin-stats-summary">
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">people</span>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo count($users); ?></span>
                            <span class="stat-label">Total Users</span>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">shield</span>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo count(array_filter($users, fn($u) => $u['administrator'] == 1)); ?></span>
                            <span class="stat-label">Administrators</span>
                        </div>
                    </div>
                    <div class="stat-badge">
                        <span class="material-symbols-outlined">block</span>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo count(array_filter($users, fn($u) => $u['banned'] == 1)); ?></span>
                            <span class="stat-label">Banned Users</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Controls Bar -->
            <div class="user-controls-bar">
                <div class="search-section">
                    <div class="search-input-group">
                        <span class="material-symbols-outlined search-icon">search</span>
                        <input type="text" 
                               id="user-search" 
                               class="form-control search-input" 
                               placeholder="Search users by name or email..."
                               aria-label="Search users">
                    </div>
                </div>
                <div class="control-actions">
                    <button class="btn btn-secondary" id="filter-toggle" aria-label="Toggle filters">
                        <span class="material-symbols-outlined">filter_list</span>
                        Filters
                    </button>
                    <button class="btn btn-primary" id="create-user-btn" aria-label="Create new user">
                        <span class="material-symbols-outlined">person_add</span>
                        Add User
                    </button>
                </div>
            </div>

            <!-- Advanced Filter Panel -->
            <div class="filter-panel" id="filter-panel">
                <div class="filter-content">
                    <h3 class="filter-title">Filter Users</h3>
                    <div class="filter-pills">
                        <div class="filter-pill active" data-filter="all">
                            <span class="material-symbols-outlined">people</span>
                            All Users
                        </div>
                        <div class="filter-pill" data-filter="active">
                            <span class="material-symbols-outlined">check_circle</span>
                            Active
                        </div>
                        <div class="filter-pill" data-filter="admin">
                            <span class="material-symbols-outlined">admin_panel_settings</span>
                            Administrators
                        </div>
                        <div class="filter-pill" data-filter="locked">
                            <span class="material-symbols-outlined">lock</span>
                            Locked
                        </div>
                        <div class="filter-pill" data-filter="banned">
                            <span class="material-symbols-outlined">block</span>
                            Banned
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="user-management-layout">
                <!-- User List -->
                <div class="user-list-section">
                    <div class="card user-list-card">
                        <div class="card-header">
                            <h2 class="text-section">
                                <span class="material-symbols-outlined">list</span>
                                User Directory
                            </h2>
                            <div class="list-stats">
                                <span class="users-count"><?php echo count($users); ?> users</span>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="user-list" id="user-list">
                                <?php
                                if (empty($users)) {
                                    echo '<div class="empty-state">
                                            <span class="material-symbols-outlined">people</span>
                                            <h3>No users found</h3>
                                            <p>Start by creating your first user account.</p>
                                          </div>';
                                } else {
                                    foreach ($users as $user) {
                                        $id = htmlspecialchars($user["user_id"]);
                                        $displayName = htmlspecialchars($user["display_name"]);
                                        $email = htmlspecialchars($user["email"]);
                                        $locked = (bool)$user["locked"];
                                        $banned = (bool)$user["banned"];
                                        $admin = (bool)$user["administrator"];
                                        
                                        // Determine status
                                        $statusClass = "active";
                                        $statusIcon = "check_circle";
                                        $statusText = "Active";
                                        
                                        if ($banned) {
                                            $statusClass = "banned";
                                            $statusIcon = "block";
                                            $statusText = "Banned";
                                        } elseif ($locked) {
                                            $statusClass = "locked";
                                            $statusIcon = "lock";
                                            $statusText = "Locked";
                                        } elseif ($admin) {
                                            $statusClass = "admin";
                                            $statusIcon = "admin_panel_settings";
                                            $statusText = "Admin";
                                        }
                                        
                                        echo "<div class=\"user-row\" 
                                                   data-user-id=\"$id\" 
                                                   data-name=\"$displayName\" 
                                                   data-email=\"$email\" 
                                                   data-locked=\"" . ($locked ? '1' : '0') . "\" 
                                                   data-banned=\"" . ($banned ? '1' : '0') . "\" 
                                                   data-admin=\"" . ($admin ? '1' : '0') . "\">
                                                <div class=\"user-avatar\">
                                                    <span class=\"material-symbols-outlined\">account_circle</span>
                                                </div>
                                                <div class=\"user-info\">
                                                    <div class=\"user-name\">$displayName</div>
                                                    <div class=\"user-email\">$email</div>
                                                </div>
                                                <div class=\"user-status\">
                                                    <div class=\"status-badge $statusClass\">
                                                        <span class=\"material-symbols-outlined\">$statusIcon</span>
                                                        <span class=\"status-text\">$statusText</span>
                                                    </div>
                                                </div>
                                                <div class=\"user-actions\">
                                                    <button class=\"btn btn-ghost btn-sm\" aria-label=\"View user details\">
                                                        <span class=\"material-symbols-outlined\">arrow_forward</span>
                                                    </button>
                                                </div>
                                              </div>";
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Detail Panel -->
                <div id="user-panel" class="user-panel">
                    <div class="panel-header">
                        <h2 class="panel-title">User Details</h2>
                        <button class="close-btn" onclick="UserPanel.close()" aria-label="Close panel">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>

                    <div class="panel-content">
                        <!-- User Actions -->
                        <div class="panel-actions" id="panel-ribbon">
                            <button class="btn btn-primary" id="edit-button">
                                <span class="material-symbols-outlined">edit</span>
                                Edit
                            </button>
                            <div class="dropdown">
                                <button class="btn btn-secondary dropdown-toggle" id="actions-dropdown">
                                    <span class="material-symbols-outlined">more_vert</span>
                                    Actions
                                </button>
                                <div class="dropdown-menu">
                                    <button class="dropdown-item" id="lock-button">
                                        <span class="material-symbols-outlined">lock</span>
                                        Lock Account
                                    </button>
                                    <button class="dropdown-item" id="unlock-button" style="display:none">
                                        <span class="material-symbols-outlined">lock_open</span>
                                        Unlock Account
                                    </button>
                                    <button class="dropdown-item" id="ban-button">
                                        <span class="material-symbols-outlined">block</span>
                                        Ban User
                                    </button>
                                    <button class="dropdown-item" id="unban-button" style="display:none">
                                        <span class="material-symbols-outlined">check_circle</span>
                                        Unban User
                                    </button>
                                    <button class="dropdown-item" id="make-admin-button">
                                        <span class="material-symbols-outlined">admin_panel_settings</span>
                                        Make Admin
                                    </button>
                                    <button class="dropdown-item" id="remove-admin-button" style="display:none">
                                        <span class="material-symbols-outlined">person</span>
                                        Remove Admin
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- User Profile -->
                        <div class="user-profile">
                            <div class="profile-avatar">
                                <span class="material-symbols-outlined">account_circle</span>
                            </div>
                            <div class="profile-details">
                                <h3 id="user-name-display" class="profile-name">Select a user to view details</h3>
                                <input type="text" class="form-control" id="user-name-input" style="display:none;" placeholder="Enter user name" />
                                
                                <p id="user-username-display" class="profile-email">Choose from the list to view details</p>
                                <input type="email" class="form-control" id="user-username-input" style="display:none;" placeholder="Enter email address" />
                                
                                <button id="user-save-btn" class="btn btn-primary" style="display:none;" onclick="UserPanel.save()">
                                    <span class="material-symbols-outlined">save</span>
                                    Save Changes
                                </button>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="quick-actions">
                            <button class="btn btn-ghost action-btn" id="view-posts-button">
                                <span class="material-symbols-outlined">forum</span>
                                View Posts
                            </button>
                            <button class="btn btn-ghost action-btn" id="view-activity-button">
                                <span class="material-symbols-outlined">history</span>
                                View Activity
                            </button>
                        </div>

                        <!-- Activity Log -->
                        <div id="activity-log" class="activity-section" style="display:none;">
                            <h3 class="section-title">
                                <span class="material-symbols-outlined">history</span>
                                User Activity Log
                            </h3>
                            
                            <div class="activity-controls">
                                <input type="text" id="activity-search" class="form-control" placeholder="Search activity...">
                                <select id="activity-type-filter" class="form-control">
                                    <option value="">All Activity Types</option>
                                </select>
                                <select id="activity-sort" class="form-control">
                                    <option value="desc">Newest First</option>
                                    <option value="asc">Oldest First</option>
                                </select>
                            </div>
                            
                            <div id="activity-list" class="activity-list">
                                <div class="activity-empty">
                                    <span class="material-symbols-outlined">history</span>
                                    <p>No activity found for this user</p>
                                </div>
                            </div>
                        </div>

                        <!-- Posts Log -->
                        <div id="posts-log" class="posts-section" style="display:none;">
                            <h3 class="section-title">
                                <span class="material-symbols-outlined">forum</span>
                                User Posts
                            </h3>
                            
                            <div class="activity-controls">
                                <input type="text" id="posts-search" class="form-control" placeholder="Search posts...">
                                <select id="posts-status-filter" class="form-control">
                                    <option value="">All Posts</option>
                                    <option value="active">Active</option>
                                    <option value="archived">Archived</option>
                                </select>
                                <select id="posts-sort" class="form-control">
                                    <option value="desc">Newest First</option>
                                    <option value="asc">Oldest First</option>
                                </select>
                            </div>
                            
                            <div id="posts-content" class="posts-content">
                                <div class="posts-empty">
                                    <span class="material-symbols-outlined">forum</span>
                                    <p>No posts found for this user</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modal-title">Confirm Action</h3>
            </div>
            <div class="modal-body">
                <p id="modal-message">Are you sure you want to perform this action?</p>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" id="modal-cancel">Cancel</button>
                <button class="btn btn-primary" id="modal-confirm">Confirm</button>
            </div>
        </div>
    </div>

    <script>
        // Enhanced initialization with improved search and filtering
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize user management
            window.UserPanel = new UserPanel();
            
            // Initialize search functionality
            initializeSearch();
            
            // Initialize filter functionality
            initializeFilters();
            
            // Update layout function for responsive behavior
            function updateLayout() {
                const layout = document.querySelector('.user-management-layout');
                const panel = document.getElementById('user-panel');
                
                if (panel && panel.classList.contains('open')) {
                    layout.classList.add('panel-open');
                } else {
                    layout.classList.remove('panel-open');
                }
            }

            // Enhanced search functionality
            function initializeSearch() {
                const searchInput = document.getElementById('user-search');
                if (!searchInput) return;

                searchInput.addEventListener('input', function() {
                    const query = this.value.toLowerCase().trim();
                    const userRows = document.querySelectorAll('.user-row');
                    let visibleCount = 0;

                    userRows.forEach(row => {
                        const name = row.querySelector('.user-name').textContent.toLowerCase();
                        const email = row.querySelector('.user-email').textContent.toLowerCase();
                        const matches = name.includes(query) || email.includes(query);
                        
                        row.style.display = matches ? 'flex' : 'none';
                        if (matches) visibleCount++;
                    });

                    // Update results count
                    const countElement = document.querySelector('.users-count');
                    if (countElement) {
                        countElement.textContent = query ? 
                            `${visibleCount} of ${userRows.length} users` : 
                            `${userRows.length} users`;
                    }
                });
            }

            // Enhanced filter functionality
            function initializeFilters() {
                const filterToggle = document.getElementById('filter-toggle');
                const filterPanel = document.getElementById('filter-panel');
                const filterPills = document.querySelectorAll('.filter-pill');

                if (filterToggle && filterPanel) {
                    filterToggle.addEventListener('click', function() {
                        filterPanel.classList.toggle('show');
                    });
                }

                filterPills.forEach(pill => {
                    pill.addEventListener('click', function() {
                        // Update active state
                        filterPills.forEach(p => p.classList.remove('active'));
                        this.classList.add('active');

                        // Apply filter
                        const filter = this.dataset.filter;
                        applyUserFilter(filter);
                    });
                });
            }

            function applyUserFilter(filter) {
                const userRows = document.querySelectorAll('.user-row');
                let visibleCount = 0;

                userRows.forEach(row => {
                    let show = true;

                    switch(filter) {
                        case 'active':
                            show = row.dataset.banned === '0' && row.dataset.locked === '0';
                            break;
                        case 'admin':
                            show = row.dataset.admin === '1';
                            break;
                        case 'locked':
                            show = row.dataset.locked === '1';
                            break;
                        case 'banned':
                            show = row.dataset.banned === '1';
                            break;
                        case 'all':
                        default:
                            show = true;
                            break;
                    }

                    row.style.display = show ? 'flex' : 'none';
                    if (show) visibleCount++;
                });

                // Update count
                const countElement = document.querySelector('.users-count');
                if (countElement) {
                    const totalUsers = document.querySelectorAll('.user-row').length;
                    countElement.textContent = filter === 'all' ? 
                        `${totalUsers} users` : 
                        `${visibleCount} of ${totalUsers} users`;
                }
            }

            // Add keyboard navigation enhancement
            updateLayout(); // Initial layout update

            // Enhanced dropdown functionality
            const dropdowns = document.querySelectorAll('.dropdown');
            dropdowns.forEach(dropdown => {
                const toggle = dropdown.querySelector('.dropdown-toggle');
                const menu = dropdown.querySelector('.dropdown-menu');

                if (toggle && menu) {
                    toggle.addEventListener('click', function(e) {
                        e.stopPropagation();

                        // Close other dropdowns
                        dropdowns.forEach(otherDropdown => {
                            if (otherDropdown !== dropdown) {
                                otherDropdown.classList.remove('open');
                            }
                        });

                        // Toggle current dropdown
                        dropdown.classList.toggle('open');
                    });
                }
            });

            // Close dropdowns when clicking outside
            document.addEventListener('click', function() {
                dropdowns.forEach(dropdown => {
                    dropdown.classList.remove('open');
                });
            });

            console.log('User management interface initialized successfully');
        });
    </script>
</body>
</html>