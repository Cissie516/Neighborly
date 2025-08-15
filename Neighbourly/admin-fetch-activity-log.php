<?php
session_start();
require 'db-connection.php';

$userID = $_POST['userID'] ?? null;
$format = $_POST['format'] ?? 'json'; // 'json', 'timeline', or 'get_activity_types'
$action = $_POST['action'] ?? null;

if (!isset($_SESSION['user_id']) || !$userID) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Check if user is admin
$loggedInUserID = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT administrator FROM user WHERE user_id = ?");
$stmt->execute([$loggedInUserID]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || (int)$user['administrator'] !== 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized']);
    exit;
}

// Handle filter options request
if ($action === 'get_activity_types') {
    $stmt = $conn->prepare("SELECT DISTINCT activity_type FROM user_activity_log WHERE user_id = ? ORDER BY activity_type");
    $stmt->execute([$userID]);
    $types = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo '<option value="">All Activity Types</option>';
    foreach ($types as $type) {
        $safeType = htmlspecialchars($type);
        echo "<option value=\"{$safeType}\">{$safeType}</option>";
    }
    exit;
}

// Build query with filters
$searchTerm = $_POST['search'] ?? '';
$typeFilter = $_POST['type_filter'] ?? '';
$sortOrder = $_POST['sort'] ?? 'desc';

$whereConditions = ['user_id = ?'];
$params = [$userID];

if (!empty($searchTerm)) {
    $whereConditions[] = '(activity_type LIKE ? OR details LIKE ? OR created_at LIKE ?)';
    $searchParam = '%' . $searchTerm . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if (!empty($typeFilter)) {
    $whereConditions[] = 'activity_type = ?';
    $params[] = $typeFilter;
}

$orderDirection = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
$whereClause = implode(' AND ', $whereConditions);

$stmt = $conn->prepare("
    SELECT activity_type, details, created_at 
    FROM user_activity_log 
    WHERE {$whereClause} 
    ORDER BY created_at {$orderDirection}
");
$stmt->execute($params);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON for legacy compatibility
if ($format === 'json') {
    foreach ($activities as &$activity) {
        $details = json_decode($activity['details'], true);
        $activity['formatted_details'] = json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
    echo json_encode($activities);
    exit;
}

// Return formatted HTML timeline
if ($format === 'timeline') {
    if (empty($activities)) {
        echo '<div class="activity-empty-state">
                <span class="material-symbols-outlined">history</span>
                <h3>No activity found</h3>
                <p>No activities match your current filters.</p>
              </div>';
        exit;
    }
    
    // Group activities by date
    $groupedActivities = [];
    foreach ($activities as $activity) {
        $date = date('Y-m-d', strtotime($activity['created_at']));
        $groupedActivities[$date][] = $activity;
    }
    
    echo '<div class="activity-timeline">';
    
    foreach ($groupedActivities as $date => $dayActivities) {
        $dateObj = new DateTime($date);
        $today = new DateTime();
        $yesterday = new DateTime('-1 day');
        
        if ($dateObj->format('Y-m-d') === $today->format('Y-m-d')) {
            $dateHeader = 'Today';
        } elseif ($dateObj->format('Y-m-d') === $yesterday->format('Y-m-d')) {
            $dateHeader = 'Yesterday';
        } else {
            $dateHeader = $dateObj->format('l, F j, Y');
        }
        
        echo '<div class="timeline-date-group">
                <div class="timeline-date-header">
                    <span class="material-symbols-outlined">calendar_today</span>
                    <h4>' . htmlspecialchars($dateHeader) . '</h4>
                    <span class="activity-count">' . count($dayActivities) . ' activities</span>
                </div>
                <div class="timeline-activities">';
        
        foreach ($dayActivities as $index => $activity) {
            $time = date('H:i', strtotime($activity['created_at']));
            $activityType = $activity['activity_type'];
            $icon = getActivityIcon($activityType);
            $color = getActivityColor($activityType);
            $isLast = ($index === count($dayActivities) - 1);
            
            $details = formatActivityDetails($activity['details'], $activityType);
            
            echo '<div class="activity-card" style="--activity-color: ' . $color . '">
                    <div class="activity-timeline-connector ' . ($isLast ? 'last' : '') . '"></div>
                    <div class="activity-icon" style="background-color: ' . $color . '">
                        <span class="material-symbols-outlined">' . $icon . '</span>
                    </div>
                    <div class="activity-content">
                        <div class="activity-header">
                            <div class="activity-type-badge" style="background-color: ' . $color . '">
                                ' . htmlspecialchars($activityType) . '
                            </div>
                            <div class="activity-time">
                                <span class="material-symbols-outlined">schedule</span>
                                ' . $time . '
                            </div>
                        </div>
                        <div class="activity-details">
                            ' . $details . '
                        </div>
                    </div>
                  </div>';
        }
        
        echo '</div></div>';
    }
    
    echo '</div>';
    exit;
}

// Helper functions
function getActivityIcon($activityType) {
    $iconMap = [
        'login' => 'login',
        'logout' => 'logout',
        'page_view' => 'visibility',
        'post_action' => 'forum',
        'cart_action' => 'shopping_cart',
        'discussion_action' => 'chat',
        'profile_update' => 'person',
        'settings_change' => 'settings',
        'password_change' => 'lock',
        'email_change' => 'email',
        'account_creation' => 'person_add',
        'file_upload' => 'upload',
        'search' => 'search',
        'filter' => 'filter_alt',
        'export' => 'download',
        'admin_action' => 'shield'
    ];
    return $iconMap[$activityType] ?? 'info';
}

function getActivityColor($activityType) {
    $colorMap = [
        'login' => '#28a745',
        'logout' => '#6c757d',
        'page_view' => '#17a2b8',
        'post_action' => '#007bff',
        'cart_action' => '#ffc107',
        'discussion_action' => '#6f42c1',
        'profile_update' => '#fd7e14',
        'settings_change' => '#20c997',
        'password_change' => '#dc3545',
        'email_change' => '#e83e8c',
        'account_creation' => '#28a745',
        'file_upload' => '#6610f2',
        'search' => '#6c757d',
        'filter' => '#6c757d',
        'export' => '#28a745',
        'admin_action' => '#dc3545'
    ];
    return $colorMap[$activityType] ?? '#6c757d';
}

function formatActivityDetails($detailsJson, $activityType) {
    $details = json_decode($detailsJson, true);
    
    if (!$details || !is_array($details)) {
        return '<span class="no-details">No additional details</span>';
    }
    
    $formatted = '<div class="activity-details-list">';
    
    foreach ($details as $key => $value) {
        $formattedKey = ucwords(str_replace('_', ' ', $key));
        $formattedValue = htmlspecialchars($value);
        
        // Special formatting based on key type
        if (strpos($key, 'url') !== false || strpos($key, 'page') !== false) {
            $formattedValue = '<span class="url-value">' . $formattedValue . '</span>';
        } elseif (strpos($key, 'time') !== false || strpos($key, 'date') !== false) {
            $formattedValue = '<span class="time-value">' . date('Y-m-d H:i:s', strtotime($value)) . '</span>';
        } elseif (strpos($key, 'id') !== false) {
            $formattedValue = '<span class="id-value">#' . $formattedValue . '</span>';
        } else {
            $formattedValue = '<span class="text-value">' . $formattedValue . '</span>';
        }
        
        $formatted .= '<div class="detail-item">
                        <span class="detail-key">' . htmlspecialchars($formattedKey) . ':</span>
                        <span class="detail-value">' . $formattedValue . '</span>
                      </div>';
    }
    
    $formatted .= '</div>';
    return $formatted;
}
?>